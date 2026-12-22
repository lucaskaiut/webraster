<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Client\Models\Client;
use App\Modules\Finance\Exceptions\GatewayException;
use App\Modules\Finance\Http\Requests\UpdateFinanceFiscalSettingRequest;
use App\Modules\Finance\Http\Resources\FinanceFiscalInvoiceResource;
use App\Modules\Finance\Models\FinanceFiscalInvoice;
use App\Modules\Finance\Models\FinanceFiscalSetting;
use App\Modules\Finance\Models\TenantPaymentGatewayConfig;
use App\Modules\Finance\Services\FinanceFiscalSettingService;
use App\Modules\Finance\Services\FiscalInvoiceService;
use App\Modules\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FinanceFiscalController extends ApiController
{
    public function __construct(
        private readonly FinanceFiscalSettingService $settings,
        private readonly FiscalInvoiceService $invoices,
    ) {}

    public function show(): JsonResponse
    {
        $this->authorize('viewAny', TenantPaymentGatewayConfig::class);

        return $this->success($this->present($this->settings->current()));
    }

    public function update(UpdateFinanceFiscalSettingRequest $request): JsonResponse
    {
        $this->authorize('update', TenantPaymentGatewayConfig::class);

        return $this->success(
            $this->present($this->settings->update($request->validated())),
            'Dados da nota fiscal salvos.',
        );
    }

    /**
     * Serviços da prefeitura configurada no gateway, para escolher na tela.
     */
    public function services(Request $request): JsonResponse
    {
        $this->authorize('viewAny', TenantPaymentGatewayConfig::class);

        $gateway = $this->settings->gateway();

        if ($gateway === null) {
            throw ValidationException::withMessages([
                'payment_gateway' => ['Ative a integração com o Asaas para buscar os serviços.'],
            ]);
        }

        try {
            return $this->success($gateway->municipalServices($request->string('search')->trim()->toString()));
        } catch (GatewayException $exception) {
            throw ValidationException::withMessages([
                'payment_gateway' => [$exception->getMessage()],
            ]);
        }
    }

    public function index(Client $client): JsonResponse
    {
        $this->authorize('view', $client);

        $invoices = FinanceFiscalInvoice::query()
            ->with('billing')
            ->where('client_id', $client->getKey())
            ->latest('id')
            ->limit(50)
            ->get();

        return $this->success(FinanceFiscalInvoiceResource::collection($invoices));
    }

    public function retry(FinanceFiscalInvoice $fiscalInvoice): JsonResponse
    {
        $this->authorize('update', $fiscalInvoice->billing);

        return $this->success(
            FinanceFiscalInvoiceResource::make($this->invoices->retry($fiscalInvoice)->load('billing')),
        );
    }

    public function resend(FinanceFiscalInvoice $fiscalInvoice): JsonResponse
    {
        $this->authorize('update', $fiscalInvoice->billing);

        return $this->success(
            FinanceFiscalInvoiceResource::make($this->invoices->resend($fiscalInvoice)->load('billing')),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function present(?FinanceFiscalSetting $setting): array
    {
        $stored = $setting?->taxes ?? [];
        $taxes = [];

        foreach (FinanceFiscalSetting::RATES as $rate) {
            $taxes[$rate] = (float) ($stored[$rate] ?? 0);
        }

        foreach (FinanceFiscalSetting::CODES as $code) {
            $taxes[$code] = $stored[$code] ?? null;
        }

        return [
            'is_configured' => $setting !== null,
            'gateway_ready' => $this->settings->gateway() !== null,
            'municipal_service_id' => $setting?->municipal_service_id,
            'municipal_service_code' => $setting?->municipal_service_code,
            'municipal_service_name' => $setting?->municipal_service_name,
            'service_description' => $setting?->service_description,
            'observations' => $setting?->observations,
            'retain_iss' => (bool) $setting?->retain_iss,
            'taxes' => $taxes,
        ];
    }
}
