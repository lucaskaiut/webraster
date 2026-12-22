<?php

namespace App\Modules\Finance\Services;

use App\Modules\Client\Models\ClientOrder;
use App\Modules\Finance\Contracts\FiscalInvoiceGatewayInterface;
use App\Modules\Finance\Contracts\PaymentGatewayInterface;
use App\Modules\Finance\DTOs\GatewayFiscalInvoiceDTO;
use App\Modules\Finance\Enums\FiscalInvoiceStatus;
use App\Modules\Finance\Exceptions\GatewayException;
use App\Modules\Finance\Models\FinanceBilling;
use App\Modules\Finance\Models\FinanceFiscalInvoice;
use App\Modules\Finance\Models\FinanceFiscalSetting;
use App\Modules\Finance\Support\PaymentGatewayResolver;
use App\Modules\Shared\Subscription\Enums\BillingStatus;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Emite a nota fiscal de serviço das cobranças pagas dos pedidos que
 * escolheram essa opção e a envia ao cliente quando a prefeitura autoriza.
 *
 * A nota é um documento fiscal: há no máximo uma por cobrança e, quando não se
 * sabe se o gateway recebeu o pedido, ela é procurada antes de ser recriada.
 */
class FiscalInvoiceService
{
    private const SYNC_DAYS = 30;

    public function __construct(
        private readonly FinanceFiscalSettingService $settings,
        private readonly FiscalInvoiceDeliveryService $delivery,
        private readonly PaymentGatewayResolver $gateways,
    ) {}

    /**
     * Pedido que pede nota para esta cobrança; null quando ela não gera nota.
     */
    public function orderFor(FinanceBilling $billing): ?ClientOrder
    {
        if ($billing->status !== BillingStatus::PAID || $billing->subscription_id === null) {
            return null;
        }

        return ClientOrder::query()
            ->where('client_id', $billing->client_id)
            ->where('finance_subscription_id', $billing->subscription_id)
            ->where('nfse_enabled', true)
            ->first();
    }

    public function issueForBilling(FinanceBilling $billing): ?FinanceFiscalInvoice
    {
        $order = $this->orderFor($billing);
        // Multa e juros são encargos financeiros, não serviço prestado.
        $amount = max(0, $billing->amount_cents - $billing->discount_cents);

        if ($order === null || $amount === 0) {
            return null;
        }

        $invoice = FinanceFiscalInvoice::query()->firstOrCreate(
            ['billing_id' => $billing->getKey()],
            [
                'client_id' => $billing->client_id,
                'gateway' => (string) ($this->settings->gateway()?->key() ?? $this->gateways->defaultKey()),
                'status' => FiscalInvoiceStatus::ISSUING,
                'amount_cents' => $amount,
                'channels' => $order->nfse_channels ?? [],
            ],
        );

        if ($invoice->wasRecentlyCreated) {
            $this->submit($invoice, isRetry: false);
        }

        return $invoice->refresh();
    }

    /**
     * Nova tentativa pedida pelo usuário depois de um erro.
     */
    public function retry(FinanceFiscalInvoice $invoice): FinanceFiscalInvoice
    {
        // Troca atômica: dois cliques não disparam duas emissões.
        $claimed = FinanceFiscalInvoice::query()
            ->whereKey($invoice->getKey())
            ->where('status', FiscalInvoiceStatus::ERROR->value)
            ->update(['status' => FiscalInvoiceStatus::ISSUING->value, 'error' => null, 'updated_at' => now()]);

        if ($claimed === 0) {
            throw ValidationException::withMessages([
                'status' => ['Só é possível tentar de novo quando a emissão deu erro.'],
            ]);
        }

        $this->submit($invoice->refresh(), isRetry: true);

        return $invoice->refresh();
    }

    public function resend(FinanceFiscalInvoice $invoice): FinanceFiscalInvoice
    {
        if ($invoice->status !== FiscalInvoiceStatus::AUTHORIZED || blank($invoice->pdf_url)) {
            throw ValidationException::withMessages([
                'status' => ['A nota fiscal ainda não foi emitida.'],
            ]);
        }

        // O reenvio usa os canais atuais do pedido, que podem ter mudado.
        $order = $invoice->billing !== null ? $this->orderFor($invoice->billing) : null;

        if ($order !== null) {
            $invoice->channels = $order->nfse_channels ?? [];
        }

        $this->delivery->deliver($invoice);

        return $invoice->refresh();
    }

    /**
     * Acompanha as notas em andamento da empresa atual. Retorna quantas conferiu.
     */
    public function syncPending(): int
    {
        $count = 0;

        FinanceFiscalInvoice::query()
            ->where('created_at', '>=', now()->subDays(self::SYNC_DAYS))
            ->where(function ($query): void {
                $query->where('status', FiscalInvoiceStatus::PROCESSING->value)
                    // Emissão interrompida (ex.: servidor reiniciado no meio).
                    ->orWhere(fn ($stuck) => $stuck
                        ->where('status', FiscalInvoiceStatus::ISSUING->value)
                        ->where('updated_at', '<', now()->subMinutes(10)))
                    ->orWhere(fn ($unsent) => $unsent
                        ->where('status', FiscalInvoiceStatus::AUTHORIZED->value)
                        ->whereNull('sent_at'));
            })
            ->orderBy('id')
            ->chunkById(50, function ($invoices) use (&$count): void {
                foreach ($invoices as $invoice) {
                    try {
                        $this->sync($invoice);
                        $count++;
                    } catch (Throwable $exception) {
                        Log::warning('finance.fiscal_invoice.sync_failed', [
                            'fiscal_invoice_id' => $invoice->getKey(),
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        return $count;
    }

    private function sync(FinanceFiscalInvoice $invoice): void
    {
        $gateway = $this->gatewayOf($invoice);

        if (blank($invoice->external_id)) {
            $remote = $gateway->findFiscalInvoice($invoice->uuid);

            if ($remote === null) {
                $this->fail($invoice, 'A emissão foi interrompida antes de chegar ao gateway. Tente novamente.');

                return;
            }
        } else {
            $remote = $gateway->getFiscalInvoice($invoice->external_id);
        }

        if ($remote->scheduled) {
            $remote = $gateway->authorizeFiscalInvoice($remote->externalId);
        }

        $this->apply($invoice, $remote);
    }

    private function submit(FinanceFiscalInvoice $invoice, bool $isRetry): void
    {
        try {
            $gateway = $this->gatewayOf($invoice);
            $setting = $this->settings->current();

            if ($setting === null) {
                $this->fail($invoice, 'Preencha os dados da nota fiscal em Financeiro → Gateway.');

                return;
            }

            $billing = $invoice->billing;
            $description = $this->describe($setting, $billing);
            $remote = null;

            if ($isRetry) {
                $remote = filled($invoice->external_id)
                    ? $gateway->getFiscalInvoice($invoice->external_id)
                    : $gateway->findFiscalInvoice($invoice->uuid);

                if ($remote?->status === FiscalInvoiceStatus::ERROR || $remote?->scheduled) {
                    $remote = $gateway->updateFiscalInvoice(
                        $remote->externalId,
                        $invoice->uuid,
                        $invoice->amount_cents,
                        $description,
                        $setting,
                    );
                    $remote = $gateway->authorizeFiscalInvoice($remote->externalId);
                }
            }

            $remote ??= $gateway->createFiscalInvoice(
                $gateway->ensureCustomer($billing->client)->externalId,
                $invoice->uuid,
                $invoice->amount_cents,
                $description,
                $setting,
            );

            $this->apply($invoice, $remote);
        } catch (GatewayException|ValidationException $exception) {
            // Sem resposta do gateway a nota pode ter sido criada: a nova
            // tentativa a procura pela referência antes de emitir outra.
            $this->fail($invoice, $exception->getMessage());
        } catch (Throwable $exception) {
            $this->fail($invoice, 'Não foi possível falar com o gateway. Tente novamente em alguns minutos.');

            Log::warning('finance.fiscal_invoice.submit_failed', [
                'fiscal_invoice_id' => $invoice->getKey(),
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function apply(FinanceFiscalInvoice $invoice, GatewayFiscalInvoiceDTO $remote): void
    {
        $invoice->fill([
            'external_id' => $remote->externalId,
            'status' => $remote->status,
            'number' => $remote->number ?? $invoice->number,
            'pdf_url' => $remote->pdfUrl ?? $invoice->pdf_url,
            'xml_url' => $remote->xmlUrl ?? $invoice->xml_url,
            'error' => $remote->error,
        ]);

        if ($remote->status === FiscalInvoiceStatus::AUTHORIZED) {
            $invoice->issued_at ??= now();
        }

        $invoice->save();

        if ($invoice->status === FiscalInvoiceStatus::AUTHORIZED
            && $invoice->sent_at === null
            && filled($invoice->pdf_url)) {
            $this->delivery->deliver($invoice);
        }
    }

    private function fail(FinanceFiscalInvoice $invoice, string $message): void
    {
        $invoice->fill(['status' => FiscalInvoiceStatus::ERROR, 'error' => $message])->save();
    }

    private function gatewayOf(FinanceFiscalInvoice $invoice): FiscalInvoiceGatewayInterface&PaymentGatewayInterface
    {
        $gateway = $this->gateways->resolve($invoice->gateway);

        if (! $gateway instanceof FiscalInvoiceGatewayInterface || ! $gateway->isReady()) {
            throw new GatewayException('Ative o Asaas em Financeiro → Gateway para emitir notas fiscais.');
        }

        return $gateway;
    }

    private function describe(FinanceFiscalSetting $setting, FinanceBilling $billing): string
    {
        return strtr($setting->service_description, [
            '{cliente}' => (string) ($billing->client?->name ?? ''),
            '{codigo}' => $billing->code,
            '{vencimento}' => $billing->due_at?->format('d/m/Y') ?? '',
            '{descricao}' => (string) ($billing->description ?? ''),
        ]);
    }
}
