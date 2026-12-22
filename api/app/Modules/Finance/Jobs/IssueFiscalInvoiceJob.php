<?php

namespace App\Modules\Finance\Jobs;

use App\Modules\Finance\Models\FinanceBilling;
use App\Modules\Finance\Services\FiscalInvoiceService;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\Tenant\Support\Facades\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class IssueFiscalInvoiceJob implements ShouldQueue
{
    use Queueable;

    /** Nota fiscal não é repetida sozinha: erro fica visível para o usuário. */
    public int $tries = 1;

    public function __construct(
        public readonly int $tenantId,
        public readonly int $billingId,
    ) {}

    public function handle(FiscalInvoiceService $invoices): void
    {
        $tenant = Tenant::query()->find($this->tenantId);

        if ($tenant === null) {
            return;
        }

        TenantContext::set($tenant);

        try {
            $billing = FinanceBilling::query()->find($this->billingId);

            if ($billing !== null) {
                $invoices->issueForBilling($billing);
            }
        } finally {
            TenantContext::forget();
        }
    }
}
