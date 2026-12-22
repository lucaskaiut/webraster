<?php

namespace App\Modules\Finance\Models;

use App\Modules\Shared\Models\Concerns\HasUuid;
use App\Modules\Tenant\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Dados fiscais usados nas notas de serviço da empresa (um registro por tenant).
 */
class FinanceFiscalSetting extends Model
{
    use BelongsToTenant;
    use HasUuid;

    /** Alíquotas, em %. */
    public const RATES = ['iss', 'pis', 'cofins', 'csll', 'inss', 'ir'];

    /** Códigos que só algumas prefeituras ou regimes exigem. */
    public const CODES = [
        'nbsCode',
        'taxSituationCode',
        'taxClassificationCode',
        'operationIndicatorCode',
        'pisCofinsTaxStatus',
    ];

    protected $fillable = [
        'municipal_service_id',
        'municipal_service_code',
        'municipal_service_name',
        'service_description',
        'observations',
        'retain_iss',
        'taxes',
    ];

    protected function casts(): array
    {
        return [
            'retain_iss' => 'boolean',
            'taxes' => 'array',
        ];
    }
}
