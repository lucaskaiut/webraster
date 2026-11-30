<?php

namespace App\Modules\Finance\Listeners;

use App\Modules\Finance\Events\InvoiceDueSoon;
use App\Modules\Finance\Events\InvoiceOverdue;
use App\Modules\Finance\Models\FinanceBilling;
use App\Modules\Finance\Services\FinanceClientNotifier;
use App\Modules\Finance\Services\FinanceCollectionSettingService;

/**
 * Avisa o cliente apenas sobre o vencimento das cobranças (a vencer e
 * vencida). Alterações feitas pela empresa no financeiro — cobrança gerada,
 * paga ou cancelada e mudanças de assinatura — não geram aviso ao cliente.
 */
class SendFinanceNotifications
{
    public function __construct(
        private readonly FinanceClientNotifier $notifier,
        private readonly FinanceCollectionSettingService $collection,
    ) {}

    public function handleInvoiceDueSoon(InvoiceDueSoon $event): void
    {
        $billing = $event->billing;

        // Com a régua de cobrança ativa, os avisos de vencimento seguem a régua.
        if ($this->collection->isActiveForCurrentTenant()) {
            return;
        }

        $this->notifyBilling(
            $billing,
            'finance_invoice_due_soon',
            'Cobrança a vencer',
            'Sua cobrança vence em breve.',
        );
    }

    public function handleInvoiceOverdue(InvoiceOverdue $event): void
    {
        $billing = $event->billing;

        // Com a régua de cobrança ativa, os avisos de atraso seguem a régua.
        if ($this->collection->isActiveForCurrentTenant()) {
            return;
        }

        $this->notifyBilling(
            $billing,
            'finance_invoice_overdue',
            'Cobrança vencida',
            'Sua cobrança está em atraso.',
        );
    }

    private function notifyBilling(
        FinanceBilling $billing,
        string $type,
        string $subject,
        string $intro,
    ): void {
        $billing->loadMissing('client');
        $client = $billing->client;

        $body = sprintf(
            "%s\n\nCódigo: %s\nValor: R$ %s\nVencimento: %s\n",
            $intro,
            $billing->code,
            number_format($billing->totalCents() / 100, 2, ',', '.'),
            $billing->due_at?->format('d/m/Y') ?? '-',
        );

        $data = [
            'billing_id' => $billing->uuid,
            'status' => $billing->status?->value,
        ];

        $this->notifier->notify($client, $type, $subject, $body, $data);
    }
}
