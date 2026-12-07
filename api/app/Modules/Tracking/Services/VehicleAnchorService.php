<?php

namespace App\Modules\Tracking\Services;

use App\Modules\Tracking\Models\GpsPosition;
use App\Modules\Tracking\Models\VehicleAnchor;
use App\Modules\User\Models\User;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VehicleAnchorService
{
    public function current(Vehicle $vehicle): ?VehicleAnchor
    {
        return VehicleAnchor::query()
            ->withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->getKey())
            ->active()
            ->latest('id')
            ->first();
    }

    /**
     * Ancora o veículo na última posição conhecida. Substitui uma ancoragem
     * anterior ainda ativa.
     */
    public function anchor(Vehicle $vehicle, User $user, ?int $radiusMeters = null): VehicleAnchor
    {
        $position = GpsPosition::query()
            ->withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->getKey())
            ->latest('recorded_at')
            ->first();

        if ($position === null) {
            throw ValidationException::withMessages([
                'vehicle' => ['O veículo ainda não tem posição para ser ancorado.'],
            ]);
        }

        $radius = min(
            max($radiusMeters ?? VehicleAnchor::DEFAULT_RADIUS_METERS, VehicleAnchor::MIN_RADIUS_METERS),
            VehicleAnchor::MAX_RADIUS_METERS,
        );

        return DB::transaction(function () use ($vehicle, $user, $position, $radius): VehicleAnchor {
            $this->releaseActive($vehicle);

            return VehicleAnchor::query()->create([
                'tenant_id' => $vehicle->tenant_id,
                'client_id' => $vehicle->client_id,
                'vehicle_id' => $vehicle->getKey(),
                'created_by' => $user->getKey(),
                'latitude' => $position->latitude,
                'longitude' => $position->longitude,
                'radius_meters' => $radius,
            ]);
        });
    }

    public function release(Vehicle $vehicle): void
    {
        $this->releaseActive($vehicle);
    }

    private function releaseActive(Vehicle $vehicle): void
    {
        VehicleAnchor::query()
            ->withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->getKey())
            ->active()
            ->update(['released_at' => now()]);
    }
}
