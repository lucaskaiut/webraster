<?php

namespace App\Modules\Finance\Contracts;

use App\Modules\Finance\DTOs\GatewayFiscalInvoiceDTO;
use App\Modules\Finance\Models\FinanceFiscalSetting;

/**
 * Gateways de pagamento que também emitem nota fiscal de serviço.
 */
interface FiscalInvoiceGatewayInterface
{
    public function createFiscalInvoice(
        string $customerExternalId,
        string $externalReference,
        int $amountCents,
        string $description,
        FinanceFiscalSetting $setting,
    ): GatewayFiscalInvoiceDTO;

    /** Corrige uma nota ainda não emitida (agendada ou com erro). */
    public function updateFiscalInvoice(
        string $externalId,
        string $externalReference,
        int $amountCents,
        string $description,
        FinanceFiscalSetting $setting,
    ): GatewayFiscalInvoiceDTO;

    /** Envia para a prefeitura uma nota agendada. */
    public function authorizeFiscalInvoice(string $externalId): GatewayFiscalInvoiceDTO;

    public function getFiscalInvoice(string $externalId): GatewayFiscalInvoiceDTO;

    public function findFiscalInvoice(string $externalReference): ?GatewayFiscalInvoiceDTO;

    /**
     * @return list<array{id: string, description: string, iss: float}>
     */
    public function municipalServices(string $search): array;
}
