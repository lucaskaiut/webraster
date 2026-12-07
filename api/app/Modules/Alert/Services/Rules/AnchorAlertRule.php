<?php

namespace App\Modules\Alert\Services\Rules;

use App\Modules\Alert\Enums\AlertType;
use App\Modules\Alert\Models\AlertConfig;
use App\Modules\Alert\Services\AlertDispatcher;
use App\Modules\Geofence\Support\GeoMath;
use App\Modules\Tracking\Models\GpsPosition;
use App\Modules\Tracking\Models\VehicleAnchor;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Collection;

/**
 * Violação da ancoragem: o cliente ancorou o veículo pelo app e ele saiu do
 * raio. Sempre notifica (push + in-app + monitoramento), sem depender da
 * configuração de alertas do veículo, e uma única vez por ancoragem.
 */
class AnchorAlertRule implements AlertRule
{
    public function __construct(private readonly AlertDispatcher $dispatcher) {}

    public function evaluate(Vehicle $vehicle, GpsPosition $position): Collection
    {
        $anchor = VehicleAnchor::query()
            ->withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->getKey())
            ->active()
            ->whereNull('violated_at')
            ->latest('id')
            ->first();

        if ($anchor === null || $position->recorded_at === null) {
            return collect();
        }

        // Posições anteriores à ancoragem (atrasadas) não contam.
        if ($anchor->created_at !== null && $position->recorded_at->lessThan($anchor->created_at)) {
            return collect();
        }

        $distance = GeoMath::haversineMeters(
            (float) $anchor->latitude,
            (float) $anchor->longitude,
            (float) $position->latitude,
            (float) $position->longitude,
        );

        if ($distance <= $anchor->radius_meters) {
            return collect();
        }

        // Marca antes de notificar: outra posição concorrente não duplica o alerta.
        $claimed = VehicleAnchor::query()
            ->withoutGlobalScopes()
            ->whereKey($anchor->getKey())
            ->whereNull('violated_at')
            ->update(['violated_at' => $position->recorded_at]);

        if ($claimed === 0) {
            return collect();
        }

        $config = new AlertConfig;
        $config->forceFill([
            'tenant_id' => $vehicle->tenant_id,
            'vehicle_id' => $vehicle->getKey(),
            'type' => AlertType::ANCHOR,
            'is_enabled' => true,
            'notify_in_app' => true,
            'notify_monitoring' => true,
            'notify_push' => true,
            'notify_email' => false,
        ]);

        $alert = $this->dispatcher->dispatch($config, AlertType::ANCHOR, $vehicle, [
            'gps_position_id' => $position->getKey(),
            'equipment_id' => $position->equipment_id,
            'title' => 'Ancoragem violada',
            'description' => sprintf(
                'O veículo %s saiu da área de ancoragem (%d m do ponto ancorado).',
                $vehicle->plate,
                (int) round($distance),
            ),
            'latitude' => $position->latitude,
            'longitude' => $position->longitude,
            'speed' => $position->speed,
            'occurred_at' => $position->recorded_at,
            'meta' => [
                'anchor_id' => $anchor->uuid,
                'radius_meters' => $anchor->radius_meters,
                'distance_meters' => (int) round($distance),
            ],
        ]);

        return $alert !== null ? collect([$alert]) : collect();
    }
}
