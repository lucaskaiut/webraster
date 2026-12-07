<?php

namespace App\Modules\Tracking\Http\Controllers;

use App\Modules\ACL\Enums\Permission;
use App\Modules\Client\Support\ClientAuthorization;
use App\Modules\Report\Services\ReportService;
use App\Modules\Shared\Http\Controllers\ApiController;
use App\Modules\Tenant\Support\TenantAuthorization;
use App\Modules\Tracking\Http\Requests\TrackingHistoryRequest;
use App\Modules\Tracking\Http\Resources\GpsPositionResource;
use App\Modules\Tracking\Http\Resources\LiveEquipmentItemResource;
use App\Modules\Tracking\Http\Resources\LiveTrackingItemResource;
use App\Modules\Tracking\Services\TrackingService;
use App\Modules\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends ApiController
{
    public function __construct(private readonly TrackingService $service) {}

    public function status(): JsonResponse
    {
        $this->authorizeTracking();

        return $this->success($this->service->gatewayStatus());
    }

    public function live(Request $request): JsonResponse
    {
        $this->authorizeTracking();

        $items = $this->service->live(
            $request->string('search')->toString() ?: null,
        );

        $payload = $items->map(
            fn (array $item) => new LiveTrackingItemResource(
                $item['vehicle'],
                $item['position'],
                $item['online'],
            ),
        );

        return $this->success($payload);
    }

    public function history(TrackingHistoryRequest $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorizeTracking();
        $this->authorizeVehicle($vehicle);

        $positions = $this->service->history(
            $vehicle,
            CarbonImmutable::parse($request->validated('from')),
            CarbonImmutable::parse($request->validated('to')),
        );

        return $this->success(GpsPositionResource::collection($positions));
    }

    /**
     * Resumo diário dos últimos dias (Histórico do app): km, velocidade
     * máxima, tempo de ignição, consumo estimado e trechos de cada dia.
     */
    public function dailySummary(Request $request, Vehicle $vehicle, ReportService $reports): JsonResponse
    {
        $this->authorizeTracking();
        $this->authorizeVehicle($vehicle);

        $data = $request->validate([
            'days' => ['sometimes', 'integer', 'min:1', 'max:31'],
            'timezone' => ['sometimes', 'string', 'timezone'],
        ]);

        return $this->success($reports->dailySummary(
            $vehicle,
            (int) ($data['days'] ?? 7),
            (string) ($data['timezone'] ?? 'America/Sao_Paulo'),
        ));
    }

    /**
     * Equipamentos ativos sem veículo (estoque) com posição e indicadores.
     */
    public function liveEquipments(Request $request): JsonResponse
    {
        $this->authorizeTracking();

        $items = $this->service->liveEquipments(
            $request->string('search')->toString() ?: null,
        );

        $payload = $items->map(
            fn (array $item) => new LiveEquipmentItemResource(
                $item['equipment'],
                $item['position'],
                $item['online'],
            ),
        );

        return $this->success($payload);
    }

    private function authorizeTracking(): void
    {
        abort_unless(
            request()->user()?->hasPermission(Permission::TRACKING_READ) ?? false,
            403,
        );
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
