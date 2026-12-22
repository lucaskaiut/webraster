<?php

namespace App\Modules\Finance\DTOs;

use App\Modules\Finance\Enums\FiscalInvoiceStatus;

final readonly class GatewayFiscalInvoiceDTO
{
    public function __construct(
        public string $externalId,
        public FiscalInvoiceStatus $status,
        public ?string $number = null,
        public ?string $pdfUrl = null,
        public ?string $xmlUrl = null,
        public ?string $error = null,
        /** Agendada no gateway, ainda não enviada à prefeitura. */
        public bool $scheduled = false,
    ) {}
}
