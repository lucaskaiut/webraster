<?php

namespace Tests\Feature\Finance;

use App\Modules\Client\Models\Client;
use App\Modules\Client\Models\ClientOrder;
use App\Modules\Finance\Enums\FiscalInvoiceStatus;
use App\Modules\Finance\Models\FinanceBilling;
use App\Modules\Finance\Models\FinanceFiscalInvoice;
use App\Modules\Finance\Models\FinanceFiscalSetting;
use App\Modules\Finance\Models\FinancePlan;
use App\Modules\Finance\Models\TenantPaymentGatewayConfig;
use App\Modules\Finance\Services\FinanceBillingService;
use App\Modules\Tenant\Models\Tenant;
use App\Modules\Tenant\Support\Facades\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithTenants;
use Tests\TestCase;

class FiscalInvoiceTest extends TestCase
{
    use InteractsWithTenants;
    use RefreshDatabase;

    private Tenant $tenant;

    private Client $client;

    private FinancePlan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        [, $this->tenant] = $this->createOperationalChild();
        $this->client = Client::factory()->for($this->tenant)->create([
            'email' => 'cliente@example.com',
            'document' => '12345678909',
        ]);
        $this->plan = FinancePlan::factory()->forTenant($this->tenant)->create(['amount_cents' => 5000]);
        Sanctum::actingAs($this->createAdmin($this->tenant));
        Http::preventStrayRequests();
    }

    public function test_order_does_not_send_fiscal_invoice_by_default(): void
    {
        Http::fake();
        $this->configureGateway();
        $this->configureFiscal();
        $this->saveOrder()->assertOk()->assertJsonPath('data.nfse_enabled', false);

        $this->pay();

        Http::assertNothingSent();
        $this->assertSame(0, FinanceFiscalInvoice::query()->count());
    }

    public function test_enabling_requires_channels_gateway_and_fiscal_data(): void
    {
        $this->saveOrder(['nfse_enabled' => true])->assertJsonValidationErrors('nfse_channels');
        $this->saveOrder(['nfse_enabled' => true, 'nfse_channels' => ['fax']])
            ->assertJsonValidationErrors('nfse_channels.0');

        $enabled = ['nfse_enabled' => true, 'nfse_channels' => ['email']];
        $this->saveOrder($enabled)->assertJsonValidationErrors('nfse_enabled');
        $this->configureGateway();
        $this->saveOrder($enabled)->assertJsonValidationErrors('nfse_enabled');
        $this->configureFiscal();
        $this->saveOrder($enabled)
            ->assertOk()
            ->assertJsonPath('data.nfse_enabled', true)
            ->assertJsonPath('data.nfse_channels', ['email']);

        // Salvar o pedido sem falar de nota mantém a opção.
        $this->saveOrder()->assertOk()->assertJsonPath('data.nfse_enabled', true);
    }

    public function test_issues_once_when_paid_and_delivers_after_authorization(): void
    {
        $this->enable(['email', 'whatsapp', 'app']);
        $status = 'SCHEDULED';
        Http::fake(function ($request) use (&$status) {
            if (str_contains($request->url(), '/customers')) {
                return Http::response(['id' => 'cus_1']);
            }

            return Http::response([
                'id' => 'inv_1',
                'status' => $status,
                'number' => $status === 'AUTHORIZED' ? '42' : null,
                'pdfUrl' => $status === 'AUTHORIZED' ? 'https://asaas.test/nf.pdf' : null,
            ]);
        });

        $billing = $this->pay();
        $invoice = FinanceFiscalInvoice::query()->sole();
        $this->assertSame(FiscalInvoiceStatus::PROCESSING, $invoice->status);
        $this->assertNull($invoice->sent_at);

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/invoices')
            && $request['customer'] === 'cus_1'
            && $request['externalReference'] === $invoice->uuid
            && (float) $request['value'] === 50.0
            && $request['municipalServiceId'] === '99'
            && (float) $request['taxes']['iss'] === 2.5
            && str_contains($request['serviceDescription'], $billing->code));

        $status = 'AUTHORIZED';
        $this->artisan('finance:sync-fiscal-invoices')->assertSuccessful();
        TenantContext::set($this->tenant);

        $invoice->refresh();
        $this->assertSame(FiscalInvoiceStatus::AUTHORIZED, $invoice->status);
        $this->assertSame('42', $invoice->number);
        $this->assertNotNull($invoice->sent_at);
        $this->assertTrue($invoice->deliveries['email']['sent']);
        $this->assertFalse($invoice->deliveries['whatsapp']['sent']);

        $sentAt = $invoice->sent_at;
        $this->travel(20)->minutes();
        $this->artisan('finance:sync-fiscal-invoices')->assertSuccessful();
        TenantContext::set($this->tenant);
        $this->assertEquals($sentAt, $invoice->refresh()->sent_at);

        $creations = Http::recorded(fn ($request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/invoices'));
        $this->assertCount(1, $creations);

        $this->getJson("/api/finance/clients/{$this->client->uuid}/fiscal-invoices")
            ->assertOk()
            ->assertJsonPath('data.0.number', '42')
            ->assertJsonPath('data.0.status', 'authorized');
        $this->postJson("/api/finance/fiscal-invoices/{$invoice->uuid}/resend")->assertOk();
    }

    public function test_does_not_report_email_as_sent_when_mail_only_goes_to_the_log(): void
    {
        $this->enable(['email']);
        config(['mail.default' => 'log']);
        Http::fake([
            '*/customers*' => Http::response(['id' => 'cus_1']),
            '*/invoices*' => Http::response(['id' => 'inv_1', 'status' => 'AUTHORIZED', 'pdfUrl' => 'https://asaas.test/nf.pdf']),
        ]);

        $this->pay();

        $delivery = FinanceFiscalInvoice::query()->sole()->deliveries['email'];
        $this->assertFalse($delivery['sent']);
        $this->assertStringContainsString('não está configurado', $delivery['error']);
    }

    public function test_retry_after_lost_response_finds_the_invoice_instead_of_issuing_another(): void
    {
        $this->enable(['email']);
        $created = 0;
        Http::fake(function ($request) use (&$created) {
            if (str_contains($request->url(), '/customers')) {
                return Http::response(['id' => 'cus_1']);
            }

            if ($request->method() === 'POST') {
                $created++;

                throw new ConnectionException('timeout');
            }

            return Http::response(['data' => [[
                'id' => 'inv_1',
                'status' => 'SYNCHRONIZED',
                'externalReference' => FinanceFiscalInvoice::query()->sole()->uuid,
            ]]]);
        });

        // A falha da nota não desfaz a confirmação do pagamento.
        $this->assertNotNull($this->pay()->paid_at);
        $invoice = FinanceFiscalInvoice::query()->sole();
        $this->assertSame(FiscalInvoiceStatus::ERROR, $invoice->status);

        $this->postJson("/api/finance/fiscal-invoices/{$invoice->uuid}/retry")
            ->assertOk()
            ->assertJsonPath('data.status', 'processing');
        $this->assertSame(1, $created);

        $this->postJson("/api/finance/fiscal-invoices/{$invoice->uuid}/retry")->assertUnprocessable();
    }

    public function test_updates_fiscal_settings(): void
    {
        $payload = [
            'municipal_service_id' => null,
            'municipal_service_code' => null,
            'municipal_service_name' => 'Monitoramento',
            'service_description' => 'Rastreamento veicular',
            'observations' => null,
            'retain_iss' => false,
            'taxes' => ['iss' => 2, 'pis' => 0, 'cofins' => 0, 'csll' => 0, 'inss' => 0, 'ir' => 0],
        ];

        $this->putJson('/api/finance/fiscal-settings', $payload)
            ->assertJsonValidationErrors('municipal_service_code');
        $this->putJson('/api/finance/fiscal-settings', [...$payload, 'municipal_service_code' => '11.02'])
            ->assertOk()
            ->assertJsonPath('data.is_configured', true)
            ->assertJsonPath('data.municipal_service_code', '11.02');

        Sanctum::actingAs($this->createClient($this->tenant));
        $this->getJson('/api/finance/fiscal-settings')->assertForbidden();
    }

    /** @param  list<string>  $channels */
    private function enable(array $channels): void
    {
        $this->configureGateway();
        $this->configureFiscal();
        $this->saveOrder(['nfse_enabled' => true, 'nfse_channels' => $channels])->assertOk();
    }

    /** @param  array<string, mixed>  $extra */
    private function saveOrder(array $extra = [])
    {
        return $this->putJson("/api/clients/{$this->client->uuid}/order", [
            'due_day' => 10,
            'plan_id' => $this->plan->uuid,
            ...$extra,
        ]);
    }

    private function pay(): FinanceBilling
    {
        TenantContext::set($this->tenant);
        $order = ClientOrder::query()->sole();
        $billing = FinanceBilling::query()->where('subscription_id', $order->finance_subscription_id)->firstOrFail();
        $paid = app(FinanceBillingService::class)->markPaid($billing);
        TenantContext::set($this->tenant);

        return $paid;
    }

    private function configureGateway(): void
    {
        (new TenantPaymentGatewayConfig)->forceFill([
            'tenant_id' => $this->tenant->getKey(),
            'gateway' => 'asaas',
            'is_active' => true,
            'credentials' => ['environment' => 'sandbox', 'api_key' => 'chave', 'webhook_token' => str_repeat('a', 40)],
        ])->save();
    }

    private function configureFiscal(): void
    {
        (new FinanceFiscalSetting)->forceFill([
            'tenant_id' => $this->tenant->getKey(),
            'municipal_service_id' => '99',
            'municipal_service_name' => 'Monitoramento',
            'service_description' => 'Rastreamento veicular, cobrança {codigo}',
            'taxes' => ['iss' => 2.5],
        ])->save();
    }
}
