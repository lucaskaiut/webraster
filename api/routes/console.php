<?php

use App\Modules\Alert\Jobs\CheckOfflineDevicesJob;
use App\Modules\Billing\Console\Commands\CheckInvoiceStatusCommand;
use App\Modules\Billing\Console\Commands\GenerateInvoicesCommand;
use App\Modules\Billing\Console\Commands\SuspendExpiredSubscriptionsCommand;
use App\Modules\ContractEvidence\Console\Commands\ReconcileContractEvidenceCommand;
use App\Modules\ExternalApi\Models\ExternalApiRequest;
use App\Modules\Finance\Console\Commands\GenerateBillingsCommand;
use App\Modules\Finance\Console\Commands\MarkOverdueBillingsCommand;
use App\Modules\Finance\Console\Commands\NotifyDueSoonCommand;
use App\Modules\Finance\Console\Commands\ProcessDelinquencyCommand;
use App\Modules\Finance\Console\Commands\SendCollectionRemindersCommand;
use App\Modules\Finance\Console\Commands\SyncFiscalInvoicesCommand;
use App\Modules\Notification\Jobs\CheckPushReceiptsJob;
use App\Modules\ServiceOrder\Console\Commands\SendServiceOrderRemindersCommand;
use App\Modules\Tracking\Console\Commands\PruneTrackingDataCommand;
use App\Modules\Tracking\Jobs\DispatchPendingTraccarEventsJob;
use App\Modules\Tracking\Jobs\SyncTraccarDevicesJob;
use App\Modules\Tracking\Jobs\SyncTraccarPositionsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cobrança do umbrella aos filhos: só com billing.enabled (ver config/billing.php).
$billingEnabled = fn (): bool => (bool) config('billing.enabled');

Schedule::command(GenerateInvoicesCommand::class)->hourly()->when($billingEnabled);
Schedule::command(CheckInvoiceStatusCommand::class)->everyFifteenMinutes()->when($billingEnabled);
Schedule::command(SuspendExpiredSubscriptionsCommand::class)->daily()->when($billingEnabled);
Schedule::job(new CheckOfflineDevicesJob)->everyMinute();

Schedule::command(GenerateBillingsCommand::class)->hourly();
Schedule::command(MarkOverdueBillingsCommand::class)->hourly();
Schedule::command(ProcessDelinquencyCommand::class)->daily();
Schedule::command(NotifyDueSoonCommand::class)->daily();
// Régua de cobrança: avisos no horário comercial; o registro por cobrança evita repetição no dia.
Schedule::command(SendCollectionRemindersCommand::class)
    ->dailyAt('09:00')
    ->timezone((string) config('scheduling.timezone'))
    ->withoutOverlapping();

// A prefeitura autoriza a nota depois do pedido de emissão: acompanha e envia ao cliente.
Schedule::command(SyncFiscalInvoicesCommand::class)->everyTenMinutes()->withoutOverlapping();

Schedule::command(SendServiceOrderRemindersCommand::class)->everyMinute()->withoutOverlapping();

Schedule::command(ReconcileContractEvidenceCommand::class)->everyFiveMinutes()->withoutOverlapping();

Schedule::job(new DispatchPendingTraccarEventsJob)->everyMinute()->withoutOverlapping();
Schedule::job(new SyncTraccarPositionsJob)
    ->everyMinute()
    ->withoutOverlapping()
    ->when(fn (): bool => (bool) config('traccar.enabled') && (bool) config('traccar.sync_enabled'));

Schedule::job(new SyncTraccarDevicesJob)
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->when(fn (): bool => (bool) config('traccar.enabled') && (bool) config('traccar.sync_enabled'));

Schedule::job(new CheckPushReceiptsJob)
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->when(fn (): bool => (bool) config('notification.push.enabled'));

/*
| Retenção de dados — as tabelas dos relatórios de posição (gps_positions,
| alerts, device_command_logs) são preservadas por no mínimo 6 meses e não
| entram na limpeza. Ver config/pruning.php.
*/
Schedule::command(PruneTrackingDataCommand::class)->dailyAt('04:30')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=720')->dailyAt('04:45')->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [ExternalApiRequest::class]])->dailyAt('05:00')->withoutOverlapping();
