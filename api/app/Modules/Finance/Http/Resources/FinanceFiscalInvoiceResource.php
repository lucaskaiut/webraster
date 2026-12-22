<?php

namespace App\Modules\Finance\Http\Resources;

use App\Modules\Finance\Models\FinanceFiscalInvoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FinanceFiscalInvoice
 */
class FinanceFiscalInvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'billing_id' => $this->billing?->uuid,
            'billing_code' => $this->billing?->code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'number' => $this->number,
            'amount_cents' => $this->amount_cents,
            'pdf_url' => $this->pdf_url,
            'xml_url' => $this->xml_url,
            'error' => $this->error,
            'channels' => $this->channels ?? [],
            // Objeto mesmo vazio, para a tela não receber [] no lugar de {}.
            'deliveries' => (object) ($this->deliveries ?? []),
            'issued_at' => $this->issued_at?->toIso8601String(),
            'sent_at' => $this->sent_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
