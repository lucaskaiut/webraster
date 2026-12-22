<?php

namespace App\Modules\Vehicle\Models;

use App\Modules\Alert\Models\AlertConfig;
use App\Modules\Client\Models\Concerns\BelongsToClient;
use App\Modules\Driver\Models\Driver;
use App\Modules\Equipment\Models\Equipment;
use App\Modules\Shared\Models\Concerns\HasUuid;
use App\Modules\Tenant\Models\Concerns\BelongsToTenant;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use BelongsToClient;

    use BelongsToTenant;
    use HasFactory;
    use HasUuid;
    use SoftDeletes;

    protected $fillable = [
        'client_id',
        'primary_vehicle_id',
        'plate',
        'chassis',
        'renavam',
        'brand',
        'model',
        'color',
        'year',
        'vehicle_type',
        'transmission',
        'odometer',
        'max_speed_kmh',
        'speed_hysteresis_percent',
        'speed_min_duration_seconds',
        'average_consumption',
        'tank_capacity',
        'crlv_file',
        'fipe_code',
        'fipe_model_year',
        'fipe_fuel',
        'fipe_reference_month',
        'fipe_value',
        'fipe_model',
        'fipe_brand',
        'fipe_score',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'vehicle_type' => 'integer',
            'odometer' => 'integer',
            'max_speed_kmh' => 'integer',
            'speed_hysteresis_percent' => 'integer',
            'speed_min_duration_seconds' => 'integer',
            'average_consumption' => 'float',
            'tank_capacity' => 'float',
            'fipe_score' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function equipment(): HasOne
    {
        return $this->hasOne(Equipment::class);
    }

    /** Veículo principal, quando este registro é uma redundância (clone). */
    public function primaryVehicle(): BelongsTo
    {
        return $this->belongsTo(self::class, 'primary_vehicle_id');
    }

    /** Redundâncias (clones com outro rastreador) deste veículo. */
    public function redundancies(): HasMany
    {
        return $this->hasMany(self::class, 'primary_vehicle_id')->orderBy('id');
    }

    public function isRedundancy(): bool
    {
        return $this->primary_vehicle_id !== null;
    }

    /** Id do veículo principal do grupo (ele mesmo quando não é redundância). */
    public function groupPrimaryId(): int
    {
        return (int) ($this->primary_vehicle_id ?? $this->getKey());
    }

    public function driver(): HasOne
    {
        return $this->hasOne(Driver::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(VehicleShare::class);
    }

    /**
     * Para usuários do portal, veículos compartilhados por outros clientes
     * também entram no escopo de leitura.
     */
    public function clientScopeIncludesShared(): bool
    {
        return true;
    }

    /**
     * Redundância é exclusiva do monitoramento: usuários do portal enxergam
     * apenas o veículo principal.
     *
     * @param  Builder<self>  $builder
     */
    public function constrainClientScope(Builder $builder): void
    {
        $builder->whereNull($this->qualifyColumn('primary_vehicle_id'));
    }

    public function alertConfigs(): HasMany
    {
        return $this->hasMany(AlertConfig::class)->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(VehicleImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function assignmentEvents(): HasMany
    {
        return $this->hasMany(EquipmentAssignmentEvent::class)->orderByDesc('occurred_at');
    }

    protected static function newFactory(): VehicleFactory
    {
        return VehicleFactory::new();
    }
}
