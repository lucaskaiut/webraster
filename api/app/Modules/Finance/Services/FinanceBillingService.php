<?php

namespace App\Modules\Finance\Services;

use App\Modules\Client\Models\Client;
use App\Modules\Finance\Events\InvoiceCanceled;
use App\Modules\Finance\Events\InvoiceCreated;
use App\Modules\Finance\Events\InvoiceOverdue;
use App\Modules\Finance\Events\InvoicePaid;
use App\Modules\Finance\Exceptions\GatewayException;
use App\Modules\Finance\Models\FinanceBilling;
use App\Modules\Finance\Models\FinanceBillingEvent;
use App\Modules\Finance\Models\FinanceSubscription;
use App\Modules\Finance\Support\PaymentGatewayResolver;
use App\Modules\ServiceOrder\Models\ServiceOrder;
use App\Modules\Shared\Subscription\Enums\BillingPeriodicity;
use App\Modules\Shared\Subscription\Enums\BillingStatus;
use App\Modules\Shared\Subscription\Support\NextBillingDate;
use App\Modules\Shared\Support\PerPage;
use App\Modules\Tenant\Support\Facades\TenantContext;
use App\Modules\User\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FinanceBillingService
{
    public function __construct(
        private readonly DelinquencyService $delinquency,
        private readonly LateFeeService $lateFees,
        private readonly PaymentGatewayResolver $gateways,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(int|string $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)
            ->with(['client', 'subscription.plan', 'serviceOrder'])
            ->orderByDesc('due_at')
            ->orderByDesc('id')
            ->paginate(PerPage::size($perPage));
    }

    public function generateForSubscription(
        FinanceSubscription $subscription,
        ?Carbon $dueDate = null,
    ): FinanceBilling {
        $due = $dueDate
            ? CarbonImmutable::parse($dueDate)->startOfDay()
            : $this->defaultDueDate($subscription);

        $billing = DB::transaction(function () use ($subscription, $due) {
            $amount = (int) ($subscription->plan_price_cents ?? $subscription->plan?->amount_cents ?? 0);

            $billing = FinanceBilling::query()->create([
                'number' => $this->nextNumber((int) ($subscription->tenant_id ?: TenantContext::tenantId())),
                'subscription_id' => $subscription->getKey(),
                'client_id' => $subscription->client_id,
                'status' => BillingStatus::PENDING,
                'amount_cents' => $amount,
                'discount_cents' => 0,
                'fine_cents' => 0,
                'interest_cents' => 0,
                'due_at' => $due->toDateString(),
                'description' => sprintf(
                    'Cobrança %s — %s',
                    $subscription->plan_name ?: 'Assinatura',
                    $due->format('m/Y'),
                ),
            ]);

            $this->recordEvent($billing, 'created', null, BillingStatus::PENDING);

            return $billing;
        });

        event(new InvoiceCreated($billing));

        return $billing->load(['client', 'subscription.plan']);
    }

    /**
     * Gera uma cobrança avulsa para o cliente, sem assinatura nem OS
     * (ex.: taxa de instalação, reposição de equipamento).
     */
    public function generateStandalone(
        Client $client,
        int $amountCents,
        CarbonInterface|string $dueDate,
        string $description,
        int $discountCents = 0,
        ?User $actor = null,
    ): FinanceBilling {
        $due = CarbonImmutable::parse($dueDate)->startOfDay();

        if ($discountCents > $amountCents) {
            throw ValidationException::withMessages([
                'discount_cents' => ['O desconto não pode ser maior que o valor da cobrança.'],
            ]);
        }

        $billing = DB::transaction(function () use ($client, $amountCents, $due, $description, $discountCents, $actor) {
            $status = $due->lessThan(CarbonImmutable::today()) ? BillingStatus::OVERDUE : BillingStatus::PENDING;

            $billing = FinanceBilling::query()->create([
                'number' => $this->nextNumber((int) ($client->tenant_id ?: TenantContext::tenantId())),
                'subscription_id' => null,
                'service_order_id' => null,
                'client_id' => $client->getKey(),
                'status' => $status,
                'amount_cents' => $amountCents,
                'discount_cents' => $discountCents,
                'fine_cents' => 0,
                'interest_cents' => 0,
                'due_at' => $due->toDateString(),
                'description' => Str::limit($description, 255, ''),
            ]);

            $this->recordEvent($billing, 'created', null, $status, ['standalone' => true], $actor);

            return $billing;
        });

        event(new InvoiceCreated($billing));

        return $billing->load(['client']);
    }

    /**
     * Gera uma cobrança avulsa a partir dos serviços realizados em uma OS.
     */
    public function generateForServiceOrder(ServiceOrder $order, ?CarbonInterface $dueDate = null): FinanceBilling
    {
        $order->loadMissing(['items', 'client']);

        $amount = $order->itemsTotalCents();
        $due = $dueDate
            ? CarbonImmutable::parse($dueDate)->startOfDay()
            : CarbonImmutable::parse(now()->toDateString());

        $summary = $order->items
            ->map(fn ($item) => $item->quantity > 1 ? "{$item->name} x{$item->quantity}" : $item->name)
            ->implode(', ');

        $billing = DB::transaction(function () use ($order, $amount, $due, $summary) {
            $billing = FinanceBilling::query()->create([
                'number' => $this->nextNumber((int) ($order->tenant_id ?: TenantContext::tenantId())),
                'subscription_id' => null,
                'service_order_id' => $order->getKey(),
                'client_id' => $order->client_id,
                'status' => BillingStatus::PENDING,
                'amount_cents' => $amount,
                'discount_cents' => 0,
                'fine_cents' => 0,
                'interest_cents' => 0,
                'due_at' => $due->toDateString(),
                'description' => sprintf(
                    '%s — %s',
                    $order->code,
                    $summary !== '' ? Str::limit($summary, 180) : 'Serviços realizados',
                ),
            ]);

            $this->recordEvent($billing, 'created', null, BillingStatus::PENDING);

            return $billing;
        });

        event(new InvoiceCreated($billing));

        return $billing->load(['client', 'serviceOrder']);
    }

    /**
     * Gera as primeiras cobranças de uma assinatura recém-criada,
     * antecipando os ciclos a partir de next_billing_at.
     *
     * @return Collection<int, FinanceBilling>
     */
    public function generateInitialForSubscription(FinanceSubscription $subscription, int $count = 2): Collection
    {
        $periodicity = $subscription->plan_periodicity
            ?? $subscription->plan?->periodicity
            ?? BillingPeriodicity::MONTHLY;

        $due = $subscription->next_billing_at
            ? CarbonImmutable::parse($subscription->next_billing_at)->startOfDay()
            : $this->defaultDueDate($subscription);

        $billings = new Collection;

        for ($cycle = 0; $cycle < max(1, $count); $cycle++) {
            $billings->push($this->generateForSubscription($subscription, Carbon::parse($due)));
            $due = NextBillingDate::advance($due, $periodicity);
        }

        return $billings;
    }

    /**
     * Gera a próxima cobrança a partir da última fatura emitida para a
     * assinatura, caindo para next_billing_at quando ainda não há faturas.
     * Um next_billing_at posterior (ajuste manual) é respeitado.
     */
    public function generateNextForSubscription(FinanceSubscription $subscription): FinanceBilling
    {
        $periodicity = $subscription->plan_periodicity
            ?? $subscription->plan?->periodicity
            ?? BillingPeriodicity::MONTHLY;

        $lastBilling = $subscription->billings()
            ->orderByDesc('due_at')
            ->orderByDesc('id')
            ->first();

        $due = $lastBilling?->due_at
            ? NextBillingDate::advance(CarbonImmutable::parse($lastBilling->due_at)->startOfDay(), $periodicity)
            : $this->defaultDueDate($subscription);

        if ($subscription->next_billing_at !== null) {
            $scheduled = CarbonImmutable::parse($subscription->next_billing_at)->startOfDay();

            if ($scheduled->greaterThan($due)) {
                $due = $scheduled;
            }
        }

        return $this->generateForSubscription($subscription, Carbon::parse($due));
    }

    /**
     * Edita uma cobrança em aberto (valor, desconto, vencimento e descrição).
     * A cobrança já emitida no gateway é cancelada lá, para que o próximo
     * pagamento seja gerado com os dados novos; a situação acompanha o novo
     * vencimento (pendente ou vencida).
     *
     * @param  array{amount_cents?: int, discount_cents?: int, due_at?: string|CarbonInterface, description?: string|null}  $data
     */
    public function update(FinanceBilling $billing, array $data, ?User $actor = null): FinanceBilling
    {
        if (! $billing->status->isOpen()) {
            throw ValidationException::withMessages([
                'status' => ['Somente cobranças em aberto podem ser editadas.'],
            ]);
        }

        return DB::transaction(function () use ($billing, $data, $actor) {
            $before = [
                'amount_cents' => (int) $billing->amount_cents,
                'discount_cents' => (int) $billing->discount_cents,
                'due_at' => $billing->due_at?->toDateString(),
                'description' => $billing->description,
            ];

            $after = $before;

            if (array_key_exists('amount_cents', $data)) {
                $after['amount_cents'] = max(0, (int) $data['amount_cents']);
            }

            if (array_key_exists('discount_cents', $data)) {
                $after['discount_cents'] = max(0, (int) $data['discount_cents']);
            }

            if (array_key_exists('due_at', $data) && $data['due_at'] !== null) {
                $after['due_at'] = CarbonImmutable::parse($data['due_at'])->toDateString();
            }

            if (array_key_exists('description', $data)) {
                $after['description'] = filled($data['description']) ? (string) $data['description'] : $before['description'];
            }

            if ($after['discount_cents'] > $after['amount_cents']) {
                throw ValidationException::withMessages([
                    'discount' => ['O desconto não pode ser maior que o valor da cobrança.'],
                ]);
            }

            $changes = array_filter(
                $after,
                fn ($value, $key) => $value !== $before[$key],
                ARRAY_FILTER_USE_BOTH,
            );

            if ($changes === []) {
                return $billing->load(['client', 'subscription.plan', 'serviceOrder']);
            }

            // Valor ou vencimento novos invalidam a cobrança emitida no gateway.
            $this->releaseGatewayPayment($billing, $actor);

            $from = $billing->status;
            $to = CarbonImmutable::parse($after['due_at'])->lessThan(CarbonImmutable::today())
                ? BillingStatus::OVERDUE
                : BillingStatus::PENDING;

            $billing->forceFill([
                'amount_cents' => $after['amount_cents'],
                'discount_cents' => $after['discount_cents'],
                'due_at' => $after['due_at'],
                'description' => $after['description'],
                'fine_cents' => 0,
                'interest_cents' => 0,
                'status' => $to,
                'payment_method' => null,
            ])->save();

            $this->lateFees->sync($billing, force: true);

            $this->recordEvent($billing, 'updated', $from, $to, [
                'before' => array_intersect_key($before, $changes),
                'after' => $changes,
            ], $actor);

            if ($from === BillingStatus::OVERDUE && $to !== BillingStatus::OVERDUE) {
                $this->delinquency->unsuspendClient((int) $billing->client_id);
            }

            return $billing->refresh()->load(['client', 'subscription.plan', 'serviceOrder']);
        });
    }

    /**
     * Aplica o valor atual da assinatura às cobranças dela que ainda vão
     * vencer (pendentes ou aguardando pagamento). Cobranças vencidas, pagas
     * ou canceladas mantêm o valor do período a que se referem.
     *
     * @return int quantidade de cobranças atualizadas
     */
    public function syncUpcomingWithSubscription(FinanceSubscription $subscription, ?User $actor = null): int
    {
        $amount = (int) ($subscription->plan_price_cents ?? $subscription->plan?->amount_cents ?? 0);
        $count = 0;

        $subscription->billings()
            ->whereNull('service_order_id')
            ->whereIn('status', [BillingStatus::PENDING->value, BillingStatus::AWAITING_PAYMENT->value])
            ->whereDate('due_at', '>=', now()->toDateString())
            ->where('amount_cents', '!=', $amount)
            ->orderBy('due_at')
            ->get()
            ->each(function (FinanceBilling $billing) use ($amount, $actor, &$count): void {
                $this->update($billing, [
                    'amount_cents' => $amount,
                    'discount_cents' => min((int) $billing->discount_cents, $amount),
                ], $actor);
                $count++;
            });

        return $count;
    }

    public function markOverdue(): int
    {
        $today = now()->toDateString();
        $count = 0;

        FinanceBilling::query()
            ->whereIn('status', [
                BillingStatus::PENDING->value,
                BillingStatus::AWAITING_PAYMENT->value,
            ])
            ->whereDate('due_at', '<', $today)
            ->orderBy('id')
            ->chunkById(100, function ($billings) use (&$count): void {
                foreach ($billings as $billing) {
                    /** @var FinanceBilling $billing */
                    $from = $billing->status;
                    $billing->status = BillingStatus::OVERDUE;
                    $billing->save();
                    $this->recordEvent($billing, 'marked_overdue', $from, BillingStatus::OVERDUE);
                    event(new InvoiceOverdue($billing));
                    $count++;
                }
            });

        return $count;
    }

    public function markPaid(FinanceBilling $billing, ?int $paidAmount = null): FinanceBilling
    {
        if ($billing->status === BillingStatus::PAID) {
            return $billing;
        }

        if (in_array($billing->status, [BillingStatus::CANCELLED, BillingStatus::REFUNDED], true)) {
            throw ValidationException::withMessages([
                'status' => ['Não é possível liquidar uma cobrança cancelada ou estornada.'],
            ]);
        }

        // Garante multa/juros atualizados antes de registrar a liquidação.
        $this->lateFees->sync($billing);

        $from = $billing->status;
        $billing->status = BillingStatus::PAID;
        $billing->paid_at = now();
        $billing->paid_amount_cents = $paidAmount ?? $billing->totalCents();
        $billing->save();

        $this->recordEvent($billing, 'paid', $from, BillingStatus::PAID, [
            'paid_amount_cents' => $billing->paid_amount_cents,
        ]);

        event(new InvoicePaid($billing));

        $this->delinquency->unsuspendClient((int) $billing->client_id);

        return $billing->refresh()->load(['client', 'subscription.plan']);
    }

    /**
     * @param  bool  $cancelOnGateway  false quando o cancelamento já partiu do
     *                                 gateway (webhook de cobrança removida).
     */
    public function cancel(
        FinanceBilling $billing,
        ?User $actor = null,
        bool $cancelOnGateway = true,
    ): FinanceBilling {
        if (! $billing->status->isOpen()) {
            throw ValidationException::withMessages([
                'status' => ['Esta cobrança não pode ser cancelada.'],
            ]);
        }

        if ($cancelOnGateway) {
            $this->releaseGatewayPayment($billing, $actor);
        }

        $from = $billing->status;
        $billing->status = BillingStatus::CANCELLED;
        $billing->cancelled_at = now();
        $billing->save();

        $this->recordEvent($billing, 'cancelled', $from, BillingStatus::CANCELLED, null, $actor);
        event(new InvoiceCanceled($billing));

        return $billing->refresh()->load(['client', 'subscription.plan']);
    }

    /**
     * Cancela no gateway a cobrança emitida para a fatura (se houver) e limpa
     * os dados dela, evitando duas cobranças abertas para a mesma fatura.
     *
     * @throws ValidationException quando o gateway recusa o cancelamento
     *                             (ex.: a cobrança já foi paga).
     */
    public function releaseGatewayPayment(FinanceBilling $billing, ?User $actor = null): void
    {
        $paymentId = (string) $billing->gateway_payment_id;
        if ($paymentId === '') {
            return;
        }

        $key = $billing->payment_gateway ?: $this->gateways->defaultKey();

        try {
            if ($key === null) {
                throw new GatewayException('Nenhum gateway de pagamento ativo.');
            }

            $this->gateways->resolve($key)->cancelPayment($paymentId);
        } catch (GatewayException|ValidationException $exception) {
            throw ValidationException::withMessages([
                'payment_gateway' => [
                    'Não foi possível cancelar a cobrança anterior no gateway: '.$exception->getMessage(),
                ],
            ]);
        }

        $billing->forceFill([
            'gateway_payment_id' => null,
            'gateway_expires_at' => null,
            'invoice_url' => null,
            'bank_slip_url' => null,
            'pix_qr_code' => null,
            'pix_copy_paste' => null,
        ])->save();

        $this->recordEvent(
            $billing,
            'gateway_payment_cancelled',
            $billing->status,
            $billing->status,
            ['payment_gateway' => $key, 'gateway_payment_id' => $paymentId],
            $actor,
        );
    }

    public function delete(FinanceBilling $billing, ?User $actor = null): void
    {
        if (in_array($billing->status, [BillingStatus::PAID, BillingStatus::REFUNDED], true)) {
            throw ValidationException::withMessages([
                'status' => ['Cobranças pagas ou estornadas não podem ser excluídas.'],
            ]);
        }

        if (filled($billing->gateway_payment_id) && $billing->gateway_expires_at?->isFuture()) {
            throw ValidationException::withMessages([
                'status' => ['Esta cobrança possui um pagamento em aberto no gateway. Aguarde a expiração antes de excluir.'],
            ]);
        }

        $this->recordEvent($billing, 'deleted', $billing->status, null, null, $actor);
        $billing->delete();
    }

    public function refund(FinanceBilling $billing, ?User $actor = null): FinanceBilling
    {
        if ($billing->status !== BillingStatus::PAID) {
            throw ValidationException::withMessages([
                'status' => ['Somente cobranças pagas podem ser estornadas.'],
            ]);
        }

        $from = $billing->status;
        $billing->status = BillingStatus::REFUNDED;
        $billing->save();

        $this->recordEvent($billing, 'refunded', $from, BillingStatus::REFUNDED, null, $actor);

        return $billing->refresh()->load(['client', 'subscription.plan']);
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    public function recordEvent(
        FinanceBilling $billing,
        string $action,
        BillingStatus|string|null $fromStatus,
        BillingStatus|string|null $toStatus,
        ?array $meta = null,
        ?User $actor = null,
    ): FinanceBillingEvent {
        return FinanceBillingEvent::query()->create([
            'billing_id' => $billing->getKey(),
            'user_id' => $actor?->getKey(),
            'action' => $action,
            'from_status' => $fromStatus instanceof BillingStatus ? $fromStatus->value : $fromStatus,
            'to_status' => $toStatus instanceof BillingStatus ? $toStatus->value : $toStatus,
            'meta' => $meta,
        ]);
    }

    public function resolveClientId(string $uuidOrId): ?int
    {
        if (ctype_digit($uuidOrId)) {
            return (int) $uuidOrId;
        }

        return Client::query()->where('uuid', $uuidOrId)->value('id');
    }

    public function nextNumber(int $tenantId): int
    {
        $max = FinanceBilling::query()
            ->withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->lockForUpdate()
            ->max('number');

        return ((int) $max) + 1;
    }

    private function defaultDueDate(FinanceSubscription $subscription): CarbonImmutable
    {
        if ($subscription->next_billing_at) {
            return CarbonImmutable::parse($subscription->next_billing_at)->startOfDay();
        }

        $dueDay = min(max((int) $subscription->due_day, 1), 28);
        $base = now()->startOfMonth()->day($dueDay);

        if ($base->isPast()) {
            $base = $base->addMonth();
        }

        return CarbonImmutable::parse($base);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(array $filters)
    {
        $query = FinanceBilling::query();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['client_id'])) {
            $clientId = is_numeric($filters['client_id'])
                ? (int) $filters['client_id']
                : $this->resolveClientId((string) $filters['client_id']);

            if ($clientId) {
                $query->where('client_id', $clientId);
            }
        }

        if (! empty($filters['subscription_id'])) {
            $subscriptionId = $filters['subscription_id'];
            if (! is_numeric($subscriptionId)) {
                $subscriptionId = FinanceSubscription::query()->where('uuid', $subscriptionId)->value('id');
            }
            if ($subscriptionId) {
                $query->where('subscription_id', $subscriptionId);
            }
        }

        if (! empty($filters['due_from'])) {
            $query->whereDate('due_at', '>=', CarbonImmutable::parse((string) $filters['due_from'])->toDateString());
        }

        if (! empty($filters['due_to'])) {
            $query->whereDate('due_at', '<=', CarbonImmutable::parse((string) $filters['due_to'])->toDateString());
        }

        if (! empty($filters['search'])) {
            $search = (string) $filters['search'];
            $query->where(function ($builder) use ($search): void {
                $builder->where('description', 'like', "%{$search}%");

                if (ctype_digit($search)) {
                    $builder->orWhere('number', (int) $search);
                }

                $builder->orWhereHas('client', function ($clientQuery) use ($search): void {
                    $clientQuery->where('name', 'like', "%{$search}%");
                });
            });
        }

        return $query;
    }
}
