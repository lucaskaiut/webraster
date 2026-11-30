<?php

namespace Tests\Feature\Notification;

use App\Modules\Client\Models\Client;
use App\Modules\Finance\Events\InvoiceCanceled;
use App\Modules\Finance\Events\InvoiceCreated;
use App\Modules\Finance\Events\InvoiceOverdue;
use App\Modules\Finance\Events\InvoicePaid;
use App\Modules\Finance\Events\SubscriptionCreated;
use App\Modules\Finance\Models\FinanceBilling;
use App\Modules\Finance\Models\FinanceSubscription;
use App\Modules\Notification\Jobs\SendPushNotificationJob;
use App\Modules\Shared\Subscription\Enums\BillingStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\InteractsWithTenants;
use Tests\TestCase;

class FinanceNotificationTest extends TestCase
{
    use InteractsWithTenants;
    use RefreshDatabase;

    public function test_invoice_overdue_notifies_client_users_with_push(): void
    {
        [, $tenant] = $this->createOperationalChild();
        $client = Client::factory()->for($tenant)->create();
        $user = $this->createClient($tenant, ['client_id' => $client->getKey()]);

        $subscription = FinanceSubscription::factory()->forClient($client)->create();

        $billing = FinanceBilling::factory()->forSubscription($subscription)->create([
            'status' => BillingStatus::OVERDUE,
        ]);

        Queue::fake();

        InvoiceOverdue::dispatch($billing);

        $this->assertDatabaseHas('user_notifications', [
            'tenant_id' => $tenant->getKey(),
            'user_id' => $user->getKey(),
            'source' => 'finance',
            'type' => 'finance_invoice_overdue',
            'title' => 'Cobrança vencida',
        ]);

        Queue::assertPushed(SendPushNotificationJob::class, 1);
    }

    public function test_financial_changes_do_not_notify_client(): void
    {
        [, $tenant] = $this->createOperationalChild();
        $client = Client::factory()->for($tenant)->create();
        $user = $this->createClient($tenant, ['client_id' => $client->getKey()]);

        $subscription = FinanceSubscription::factory()->forClient($client)->create();

        $billing = FinanceBilling::factory()->forSubscription($subscription)->create([
            'status' => BillingStatus::PAID,
            'paid_at' => now(),
        ]);

        Queue::fake();

        InvoiceCreated::dispatch($billing);
        InvoicePaid::dispatch($billing);
        InvoiceCanceled::dispatch($billing);
        SubscriptionCreated::dispatch($subscription);

        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $user->getKey(),
        ]);

        Queue::assertNotPushed(SendPushNotificationJob::class);
    }

    public function test_finance_notification_ignores_users_from_other_clients(): void
    {
        [, $tenant] = $this->createOperationalChild();
        $client = Client::factory()->for($tenant)->create();
        $otherClient = Client::factory()->for($tenant)->create();
        $outsider = $this->createClient($tenant, ['client_id' => $otherClient->getKey()]);

        $subscription = FinanceSubscription::factory()->forClient($client)->create();

        $billing = FinanceBilling::factory()->forSubscription($subscription)->create();

        Queue::fake();

        InvoiceOverdue::dispatch($billing);

        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $outsider->getKey(),
        ]);
    }
}
