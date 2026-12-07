<?php

namespace App\Modules\Tracking\Http\Controllers;

use App\Modules\Client\Support\ClientAuthorization;
use App\Modules\Shared\Http\Controllers\ApiController;
use App\Modules\Tenant\Support\TenantAuthorization;
use App\Modules\Tracking\Models\VehicleAnchor;
use App\Modules\Tracking\Services\VehicleAnchorService;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ancoragem do veículo pelo app: cria/consulta/desfaz a cerca temporária.
 */
class VehicleAnchorController extends ApiController
{
    public function __construct(private readonly VehicleAnchorService $anchors) {}

    public function show(Vehicle $vehicle): JsonResponse
    {
        $this->authorizeVehicle($vehicle);

        return $this->success($this->payload($this->anchors->current($vehicle)));
    }

    public function store(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorizeVehicle($vehicle);

        $data = $request->validate([
            'radius_meters' => [
                'sometimes',
                'integer',
                'min:'.VehicleAnchor::MIN_RADIUS_METERS,
                'max:'.VehicleAnchor::MAX_RADIUS_METERS,
            ],
        ]);

        $anchor = $this->anchors->anchor(
            $vehicle,
            $request->user(),
            isset($data['radius_meters']) ? (int) $data['radius_meters'] : null,
        );

        return $this->created($this->payload($anchor), 'Veículo ancorado.');
    }

    public function destroy(Vehicle $vehicle): JsonResponse
    {
        $this->authorizeVehicle($vehicle);

        $this->anchors->release($vehicle);

        return $this->success(null, 'Ancoragem desfeita.');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function payload(?VehicleAnchor $anchor): ?array
    {
        if ($anchor === null) {
            return null;
        }

        return [
            'id' => $anchor->uuid,
            'latitude' => $anchor->latitude,
            'longitude' => $anchor->longitude,
            'radius_meters' => $anchor->radius_meters,
            'violated_at' => $anchor->violated_at?->toIso8601String(),
            'created_at' => $anchor->created_at?->toIso8601String(),
        ];
    }

    private function authorizeVehicle(Vehicle $vehicle): void
    {
        abort_unless(
            TenantAuthorization::matchesCurrentTenant((int) $vehicle->tenant_id)
            && ClientAuthorization::allowsClient((int) $vehicle->client_id),
            403,
        );
    }
}
