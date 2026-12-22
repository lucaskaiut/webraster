<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Contracts\FiscalInvoiceGatewayInterface;
use App\Modules\Finance\Contracts\PaymentGatewayInterface;
use App\Modules\Finance\Models\FinanceFiscalSetting;
use App\Modules\Finance\Support\PaymentGatewayResolver;
use Illuminate\Validation\ValidationException;

class FinanceFiscalSettingService
{
    public function __construct(private readonly PaymentGatewayResolver $gateways) {}

    public function current(): ?FinanceFiscalSetting
    {
        return FinanceFiscalSetting::query()->first();
    }

    /**
     * Gateway ativo da empresa que emite nota fiscal, se houver.
     */
    public function gateway(): (FiscalInvoiceGatewayInterface&PaymentGatewayInterface)|null
    {
        foreach ($this->gateways->activeKeys() as $key) {
            $gateway = $this->gateways->resolve($key);

            if ($gateway instanceof FiscalInvoiceGatewayInterface && $gateway->isReady()) {
                return $gateway;
            }
        }

        return null;
    }

    /**
     * @throws ValidationException
     */
    public function assertReady(): void
    {
        if ($this->gateway() === null) {
            throw ValidationException::withMessages([
                'nfse_enabled' => ['Ative o Asaas em Financeiro → Gateway antes de enviar notas fiscais.'],
            ]);
        }

        if ($this->current() === null) {
            throw ValidationException::withMessages([
                'nfse_enabled' => ['Preencha os dados da nota fiscal em Financeiro → Gateway antes de ativar o envio.'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data): FinanceFiscalSetting
    {
        $setting = $this->current() ?? new FinanceFiscalSetting;
        $setting->fill($data)->save();

        return $setting->refresh();
    }
}
