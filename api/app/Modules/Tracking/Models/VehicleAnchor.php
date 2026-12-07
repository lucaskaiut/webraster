<?php

namespace App\Modules\Tracking\Models;

use App\Modules\Shared\Models\Concerns\HasUuid;
use App\Modules\Tenant\Models\Concerns\BelongsToTenant;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ancoragem: cerca temporária em volta do veículo. Fica ativa até o cliente
 * desfazer a ancoragem; ao sair do raio, gera um único alerta de violação.
 */
class VehicleAnchor extends Model
{
    use BelongsToTenant;
    use HasUuid;

    public const DEFAULT_RADIUS_METERS = 100;

    public const MIN_RADIUS_METERS = 30;

    public const MAX_RADIUS_METERS = 5000;

    protected $fillable = [
        'tenant_id',
        'client_id',
        'vehicle_id',
        'created_by',
        'latitude',
        'longitude',
        'radius_meters',
        'violated_at',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meters' => 'integer',
            'violated_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('released_at');
    }
}
