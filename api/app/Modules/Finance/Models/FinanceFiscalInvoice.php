<?php

namespace App\Modules\Finance\Models;

use App\Modules\Client\Models\Concerns\BelongsToClient;
use App\Modules\Finance\Enums\FiscalInvoiceStatus;
use App\Modules\Shared\Models\Concerns\HasUuid;
use App\Modules\Tenant\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceFiscalInvoice extends Model
{
    use BelongsToClient;
    use BelongsToTenant;
    use HasUuid;

    protected $fillable = [
        'client_id',
        'billing_id',
        'gateway',
        'external_id',
        'status',
        'number',
        'amount_cents',
        'pdf_url',
        'xml_url',
        'error',
        'channels',
        'deliveries',
        'issued_at',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => FiscalInvoiceStatus::class,
            'amount_cents' => 'integer',
            'channels' => 'array',
            'deliveries' => 'array',
            'issued_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function billing(): BelongsTo
    {
        return $this->belongsTo(FinanceBilling::class, 'billing_id')->withTrashed();
    }
}
