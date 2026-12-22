<?php

namespace App\Modules\Finance\Console\Commands;

use App\Modules\Finance\Services\FiscalInvoiceService;
use App\Modules\Tenant\Enums\TenantModule;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\Tenant\Support\Facades\TenantContext;
use Illuminate\Console\Command;

class SyncFiscalInvoicesCommand extends Command
{
    protected $signature = 'finance:sync-fiscal-invoices';

    protected $description = 'Acompanha as notas fiscais em emissão e as envia aos clientes';

    public function handle(FiscalInvoiceService $invoices): int
    {
        $total = 0;

        Tenant::query()->orderBy('id')->each(function (Tenant $tenant) use ($invoices, &$total): void {
            if (! $tenant->isActive() || ! $tenant->hasModule(TenantModule::FINANCE)) {
                return;
            }

            TenantContext::set($tenant);
            $total += $invoices->syncPending();
        });

        TenantContext::forget();

        $this->info("Notas fiscais conferidas: {$total}");

        return self::SUCCESS;
    }
}
