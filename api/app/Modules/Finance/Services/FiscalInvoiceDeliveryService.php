<?php

namespace App\Modules\Finance\Services;

use App\Modules\Chat\Models\MessagingConnection;
use App\Modules\Chat\Support\MessagingGatewayResolver;
use App\Modules\Client\Models\Client;
use App\Modules\Finance\Enums\FiscalInvoiceChannel;
use App\Modules\Finance\Models\FinanceFiscalInvoice;
use App\Modules\Notification\DTOs\NotificationMessage;
use App\Modules\Notification\Enums\NotificationSource;
use App\Modules\Notification\Services\NotificationEngine;
use App\Modules\Notification\Services\NotificationRecipientResolver;
use App\Modules\Tenant\Support\Facades\TenantContext;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

/**
 * Envia a nota fiscal pelos canais escolhidos no pedido do cliente e registra
 * o resultado de cada um.
 */
class FiscalInvoiceDeliveryService
{
    public function __construct(
        private readonly NotificationEngine $engine,
        private readonly NotificationRecipientResolver $recipients,
        private readonly MessagingGatewayResolver $messaging,
    ) {}

    public function deliver(FinanceFiscalInvoice $invoice): void
    {
        $client = $invoice->client;

        if ($client === null) {
            return;
        }

        // Marca antes de enviar: melhor faltar um aviso (há reenvio manual)
        // do que o cliente receber a mesma nota a cada sincronização.
        $invoice->forceFill(['sent_at' => now()])->save();

        $subject = $invoice->number ? "Nota fiscal nº {$invoice->number}" : 'Nota fiscal';
        $body = $this->body($invoice, $client);
        $deliveries = [];

        foreach ($invoice->channels ?? [] as $value) {
            $channel = FiscalInvoiceChannel::tryFrom((string) $value);

            if ($channel === null) {
                continue;
            }

            try {
                match ($channel) {
                    FiscalInvoiceChannel::EMAIL => $this->email($client, $subject, $body),
                    FiscalInvoiceChannel::WHATSAPP => $this->whatsapp($client, $body),
                    FiscalInvoiceChannel::APP => $this->app($invoice, $client, $subject),
                };

                $deliveries[$channel->value] = ['sent' => true, 'error' => null];
            } catch (Throwable $exception) {
                $deliveries[$channel->value] = [
                    'sent' => false,
                    'error' => $exception instanceof RuntimeException && $exception::class === RuntimeException::class
                        ? $exception->getMessage()
                        : 'Falha no envio.',
                ];

                Log::warning('finance.fiscal_invoice.delivery_failed', [
                    'fiscal_invoice_id' => $invoice->getKey(),
                    'channel' => $channel->value,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $invoice->forceFill(['deliveries' => $deliveries])->save();
    }

    private function email(Client $client, string $subject, string $body): void
    {
        $to = $client->financial_email ?: $client->email;

        if (blank($to)) {
            throw new RuntimeException('Cliente sem e-mail cadastrado.');
        }

        // Nesse modo o e-mail só vai para o log: não dá para dizer que foi enviado.
        if (config('mail.default') === 'log') {
            throw new RuntimeException('O envio de e-mail não está configurado na plataforma.');
        }

        Mail::raw($body, fn ($mail) => $mail->to($to)->subject($subject));
    }

    private function whatsapp(Client $client, string $body): void
    {
        $phone = preg_replace('/\D+/', '', (string) $client->phone) ?: '';

        if ($phone === '') {
            throw new RuntimeException('Cliente sem telefone cadastrado.');
        }

        $connection = MessagingConnection::query()
            ->where('is_active', true)
            ->where('connection_status', 'connected')
            ->first();

        if ($connection === null) {
            throw new RuntimeException('WhatsApp da empresa não conectado.');
        }

        // Cadastro guarda DDD + número; o WhatsApp exige o código do país.
        $phone = in_array(strlen($phone), [10, 11], true) ? '55'.$phone : $phone;
        $result = $this->messaging->resolve($connection->provider)->sendText($connection, $phone, $body);

        if (! $result->success) {
            throw new RuntimeException('O WhatsApp recusou a mensagem.');
        }
    }

    private function app(FinanceFiscalInvoice $invoice, Client $client, string $subject): void
    {
        $recipients = $this->recipients->forClient($client);

        if ($recipients->isEmpty()) {
            throw new RuntimeException('Cliente sem usuário no portal.');
        }

        $this->engine->send($recipients, new NotificationMessage(
            type: 'finance_fiscal_invoice',
            title: $subject,
            body: sprintf('Sua nota fiscal de R$ %s está disponível.', $this->amount($invoice)),
            data: ['billing_id' => $invoice->billing?->uuid, 'pdf_url' => $invoice->pdf_url],
            source: NotificationSource::FINANCE,
        ));
    }

    private function body(FinanceFiscalInvoice $invoice, Client $client): string
    {
        return implode("\n", array_filter([
            "Olá, {$client->name}!",
            '',
            sprintf(
                'A nota fiscal%s de %s, no valor de R$ %s, está disponível:',
                $invoice->number ? " nº {$invoice->number}" : '',
                TenantContext::tenant()?->name ?? 'nossa empresa',
                $this->amount($invoice),
            ),
            '',
            "PDF: {$invoice->pdf_url}",
            $invoice->xml_url ? "XML: {$invoice->xml_url}" : null,
        ], static fn (?string $line): bool => $line !== null));
    }

    private function amount(FinanceFiscalInvoice $invoice): string
    {
        return number_format($invoice->amount_cents / 100, 2, ',', '.');
    }
}
