<?php

namespace App\Modules\Finance\Listeners;

use App\Modules\Finance\Events\InvoicePaid;
use App\Modules\Finance\Jobs\IssueFiscalInvoiceJob;
use App\Modules\Finance\Services\FiscalInvoiceService;

/**
 * Cobrança paga de um pedido com nota fiscal ativada: emite a nota em segundo
 * plano, sem atrasar a confirmação do pagamento.
 */
class IssueFiscalInvoice
{
    public function __construct(private readonly FiscalInvoiceService $invoices) {}

    public function handle(InvoicePaid $event): void
    {
        if ($this->invoices->orderFor($event->billing) === null) {
            return;
        }

        IssueFiscalInvoiceJob::dispatch(
            (int) $event->billing->tenant_id,
            (int) $event->billing->getKey(),
        )->afterCommit();
    }
}
