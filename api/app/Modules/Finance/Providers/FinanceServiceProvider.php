<?php

namespace App\Modules\Finance\Providers;

use App\Modules\ACL\Contracts\PermissionRestriction;
use App\Modules\Finance\Channels\EmailFinanceNotificationChannel;
use App\Modules\Finance\Console\Commands\GenerateBillingsCommand;
use App\Modules\Finance\Console\Commands\MarkOverdueBillingsCommand;
use App\Modules\Finance\Console\Commands\NotifyDueSoonCommand;
use App\Modules\Finance\Console\Commands\ProcessDelinquencyCommand;
use App\Modules\Finance\Console\Commands\SendCollectionRemindersCommand;
use App\Modules\Finance\Console\Commands\SyncFiscalInvoicesCommand;
use App\Modules\Finance\Contracts\DeviceSuspensionProvider;
use App\Modules\Finance\Contracts\FinanceNotificationChannel;
use App\Modules\Finance\Events\InvoiceDueSoon;
use App\Modules\Finance\Events\InvoiceOverdue;
use App\Modules\Finance\Events\InvoicePaid;
use App\Modules\Finance\Listeners\IssueFiscalInvoice;
use App\Modules\Finance\Listeners\SendFinanceNotifications;
use App\Modules\Finance\Services\ClientFinancialBlockService;
use App\Modules\Finance\Services\FinanceNotificationService;
use App\Modules\Finance\Services\TraccarDeviceSuspensionProvider;
use App\Modules\Finance\Support\FinancialBlockPermissionRestriction;
use App\Modules\Finance\Support\PaymentGatewayResolver;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class FinanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayResolver::class);
        $this->app->scoped(ClientFinancialBlockService::class);
        $this->app->tag([FinancialBlockPermissionRestriction::class], PermissionRestriction::TAG);
        $this->app->bind(DeviceSuspensionProvider::class, TraccarDeviceSuspensionProvider::class);

        $this->app->bind(FinanceNotificationChannel::class, EmailFinanceNotificationChannel::class);

        $this->app->singleton(FinanceNotificationService::class, function ($app) {
            return new FinanceNotificationService([
                $app->make(EmailFinanceNotificationChannel::class),
            ]);
        });
    }

    public function boot(): void
    {
        Event::listen(InvoiceDueSoon::class, [SendFinanceNotifications::class, 'handleInvoiceDueSoon']);
        Event::listen(InvoiceOverdue::class, [SendFinanceNotifications::class, 'handleInvoiceOverdue']);
        Event::listen(InvoicePaid::class, IssueFiscalInvoice::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                GenerateBillingsCommand::class,
                MarkOverdueBillingsCommand::class,
                ProcessDelinquencyCommand::class,
                NotifyDueSoonCommand::class,
                SendCollectionRemindersCommand::class,
                SyncFiscalInvoicesCommand::class,
            ]);
        }
    }
}
