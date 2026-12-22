<?php

namespace App\Modules\Vehicle\Services;

use App\Modules\Alert\Models\AlertConfig;
use App\Modules\Alert\Services\AlertConfigService;
use App\Modules\Equipment\Models\Equipment;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleImage;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Redundância de rastreador: um segundo equipamento instalado no mesmo
 * veículo vira um clone do veículo (mesma placa, cliente e dados), com o
 * próprio equipamento, posições e alertas. Assim, qualquer busca pela placa
 * ou pelos dados do veículo traz os dois equipamentos.
 *
 * Os dados cadastrais ficam sincronizados no grupo (principal + clones):
 * editar qualquer um deles replica os campos compartilhados nos demais.
 */
class VehicleRedundancyService
{
    /** Campos do cadastro que pertencem ao veículo (e não ao rastreador). */
    public const SHARED_FIELDS = [
        'client_id',
        'plate',
        'chassis',
        'renavam',
        'brand',
        'model',
        'color',
        'year',
        'vehicle_type',
        'transmission',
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

    public function __construct(
        private readonly EquipmentAssignmentService $assignments,
        private readonly AlertConfigService $alertConfigs,
    ) {}

    /**
     * Cria a redundância do veículo com o equipamento informado.
     */
    public function create(Vehicle $vehicle, Equipment $equipment, ?string $notes = null): Vehicle
    {
        $primary = $this->primaryOf($vehicle);

        return DB::transaction(function () use ($primary, $equipment, $notes): Vehicle {
            $clone = new Vehicle;
            $clone->forceFill(Arr::only($primary->getAttributes(), self::SHARED_FIELDS) + [
                'tenant_id' => $primary->tenant_id,
                'primary_vehicle_id' => $primary->getKey(),
                'odometer' => $primary->odometer,
            ])->save();

            foreach ($primary->images()->get() as $image) {
                $clone->images()->create([
                    'path' => $image->path,
                    'sort_order' => $image->sort_order,
                ]);
            }

            $this->copyAlertConfigs($primary, $clone);

            $this->assignments->install(
                $clone->load('equipment'),
                $equipment,
                $notes ?? sprintf('Redundância do veículo %s.', $primary->plate),
            );

            return $clone->fresh(['client', 'equipment', 'images', 'primaryVehicle']);
        });
    }

    /**
     * Remove a redundância: desinstala o equipamento (volta ao estoque) e
     * exclui o clone. O veículo principal não é afetado.
     */
    public function delete(Vehicle $redundancy): void
    {
        if (! $redundancy->isRedundancy()) {
            throw ValidationException::withMessages([
                'vehicle' => ['Este veículo não é uma redundância.'],
            ]);
        }

        DB::transaction(function () use ($redundancy): void {
            $redundancy->load('equipment');

            if ($redundancy->equipment !== null) {
                $this->assignments->remove($redundancy, 'Remoção da redundância.');
            }

            $redundancy->delete();
        });
    }

    /**
     * Replica os campos compartilhados do veículo editado para o restante do
     * grupo (principal e redundâncias).
     */
    public function syncGroupFrom(Vehicle $source): void
    {
        $attributes = Arr::only($source->getAttributes(), self::SHARED_FIELDS);

        foreach ($this->siblingsOf($source) as $sibling) {
            $sibling->forceFill($attributes)->save();
        }
    }

    /**
     * Replica as configurações de alerta do veículo editado para o grupo.
     */
    public function syncAlertConfigsFrom(Vehicle $source): void
    {
        foreach ($this->siblingsOf($source) as $sibling) {
            $this->copyAlertConfigs($source, $sibling);
        }
    }

    /**
     * Ao excluir o veículo principal, as redundâncias também são removidas.
     */
    public function deleteRedundanciesOf(Vehicle $primary): void
    {
        if ($primary->isRedundancy()) {
            return;
        }

        foreach ($primary->redundancies()->withoutClientScope()->get() as $redundancy) {
            $this->delete($redundancy);
        }
    }

    /** Replica uma foto adicionada em um veículo para o restante do grupo. */
    public function syncImageAdded(Vehicle $vehicle, VehicleImage $image): void
    {
        foreach ($this->siblingsOf($vehicle) as $sibling) {
            $sibling->images()->create([
                'path' => $image->path,
                'sort_order' => $image->sort_order,
            ]);
        }
    }

    /**
     * Remove dos demais veículos do grupo as fotos com o mesmo arquivo.
     */
    public function syncImageRemoved(Vehicle $vehicle, VehicleImage $image): void
    {
        $siblingIds = $this->siblingsOf($vehicle)->modelKeys();

        if ($siblingIds === []) {
            return;
        }

        VehicleImage::query()
            ->whereIn('vehicle_id', $siblingIds)
            ->where('path', $image->path)
            ->delete();
    }

    /**
     * Demais veículos do grupo (sem o próprio veículo).
     *
     * @return Collection<int, Vehicle>
     */
    public function siblingsOf(Vehicle $vehicle): Collection
    {
        $primaryId = $vehicle->groupPrimaryId();

        // Sem o escopo de cliente: ele oculta as redundâncias, mas a edição
        // feita no portal também precisa chegar nelas.
        return Vehicle::query()
            ->withoutClientScope()
            ->where(function ($query) use ($primaryId): void {
                $query->whereKey($primaryId)->orWhere('primary_vehicle_id', $primaryId);
            })
            ->whereKeyNot($vehicle->getKey())
            ->get();
    }

    private function primaryOf(Vehicle $vehicle): Vehicle
    {
        if (! $vehicle->isRedundancy()) {
            return $vehicle;
        }

        return $vehicle->primaryVehicle()->firstOrFail();
    }

    private function copyAlertConfigs(Vehicle $from, Vehicle $to): void
    {
        $configs = AlertConfig::query()
            ->withoutGlobalScopes()
            ->where('tenant_id', $from->tenant_id)
            ->where('vehicle_id', $from->getKey())
            ->get()
            ->map(fn (AlertConfig $config) => [
                'type' => $config->type,
                'alarm_code' => $config->alarm_code,
                'is_enabled' => (bool) $config->is_enabled,
                'notify_in_app' => (bool) $config->notify_in_app,
                'notify_monitoring' => (bool) $config->notify_monitoring,
                'notify_push' => (bool) $config->notify_push,
                'notify_email' => (bool) $config->notify_email,
            ])
            ->all();

        $this->alertConfigs->syncForVehicle($to, $configs);
    }
}
