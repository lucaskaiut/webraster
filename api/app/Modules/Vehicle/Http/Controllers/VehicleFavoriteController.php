<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Modules\Shared\Http\Controllers\ApiController;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Veículos favoritos do usuário logado (estrela no app). Guardados por
 * usuário: cada pessoa da empresa/cliente tem a própria lista.
 */
class VehicleFavoriteController extends ApiController
{
    private const TABLE = 'user_vehicle_favorites';

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Vehicle::class);

        $vehicleIds = DB::table(self::TABLE)
            ->where('user_id', $request->user()->getKey())
            ->pluck('vehicle_id');

        // Resolve pelo escopo atual (tenant/cliente): favoritos de veículos que o
        // usuário não enxerga mais simplesmente não aparecem.
        $uuids = Vehicle::query()
            ->whereIn('id', $vehicleIds)
            ->pluck('uuid')
            ->values();

        return $this->success($uuids);
    }

    public function store(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('view', $vehicle);

        DB::table(self::TABLE)->insertOrIgnore([
            'user_id' => $request->user()->getKey(),
            'vehicle_id' => $vehicle->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->success(['id' => $vehicle->uuid, 'is_favorite' => true]);
    }

    public function destroy(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('view', $vehicle);

        DB::table(self::TABLE)
            ->where('user_id', $request->user()->getKey())
            ->where('vehicle_id', $vehicle->getKey())
            ->delete();

        return $this->success(['id' => $vehicle->uuid, 'is_favorite' => false]);
    }
}
