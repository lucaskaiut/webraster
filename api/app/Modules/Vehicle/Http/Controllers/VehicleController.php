<?php

namespace App\Modules\Vehicle\Http\Controllers;

use App\Modules\ACL\Enums\Permission;
use App\Modules\Client\Models\Client;
use App\Modules\Equipment\Models\Equipment;
use App\Modules\Shared\Http\Controllers\ApiController;
use App\Modules\Vehicle\Http\Requests\AssignEquipmentRequest;
use App\Modules\Vehicle\Http\Requests\StoreVehicleRequest;
use App\Modules\Vehicle\Http\Requests\UnassignEquipmentRequest;
use App\Modules\Vehicle\Http\Requests\UpdateVehicleRequest;
use App\Modules\Vehicle\Http\Resources\EquipmentAssignmentEventResource;
use App\Modules\Vehicle\Http\Resources\VehicleImageResource;
use App\Modules\Vehicle\Http\Resources\VehicleResource;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Models\VehicleImage;
use App\Modules\Vehicle\Services\EquipmentAssignmentService;
use App\Modules\Vehicle\Services\VehicleRedundancyService;
use App\Modules\Vehicle\Services\VehicleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VehicleController extends ApiController
{
    public function __construct(
        private readonly VehicleService $service,
        private readonly EquipmentAssignmentService $assignments,
        private readonly VehicleRedundancyService $redundancies,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Vehicle::class);

        $clientId = null;
        if ($request->filled('client_id')) {
            $clientId = Client::query()
                ->where('uuid', $request->string('client_id')->toString())
                ->value('id');
        }

        $excludeClientId = null;
        if ($request->filled('exclude_client_id')) {
            $excludeClientId = Client::query()
                ->where('uuid', $request->string('exclude_client_id')->toString())
                ->value('id');
        }

        $perPage = $request->string('per_page')->toString() === 'all'
            ? 'all'
            : (int) $request->integer('per_page', 15);

        $lastSignal = $request->string('last_signal')->toString() ?: null;

        $vehicles = $this->service->paginate(
            $perPage,
            $request->string('search')->toString() ?: null,
            $clientId,
            $excludeClientId,
            $request->string('sort')->toString() ?: null,
            $lastSignal,
        );

        return $this->paginated(VehicleResource::collection($vehicles));
    }

    /**
     * Exporta a listagem em XLSX respeitando busca e filtro de cliente.
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Vehicle::class);

        $clientId = null;
        if ($request->filled('client_id')) {
            $clientId = Client::query()
                ->where('uuid', $request->string('client_id')->toString())
                ->value('id');
        }

        return $this->service->export(
            $request->string('search')->toString() ?: null,
            $clientId,
            $request->string('sort')->toString() ?: null,
            $request->string('last_signal')->toString() ?: null,
        );
    }

    public function show(Vehicle $vehicle): JsonResponse
    {
        $this->authorize('view', $vehicle);

        return $this->success(VehicleResource::make($vehicle->load([
            'client',
            'equipment',
            'images',
            'alertConfigs',
            'primaryVehicle',
            'redundancies.equipment',
        ])));
    }

    public function store(StoreVehicleRequest $request): JsonResponse
    {
        $this->authorize('create', Vehicle::class);
        $this->authorizeAlertConfigs($request);

        $data = $request->validated();
        $equipmentId = $data['equipment_id'] ?? null;
        $equipmentNotes = $data['equipment_notes'] ?? null;
        $redundancyEquipmentId = $data['redundancy_equipment_id'] ?? null;
        unset($data['equipment_id'], $data['equipment_notes'], $data['redundancy_equipment_id']);

        $vehicle = DB::transaction(function () use ($data, $equipmentId, $equipmentNotes, $redundancyEquipmentId): Vehicle {
            $vehicle = $this->service->create($data);

            if ($equipmentId !== null) {
                $equipment = Equipment::query()->findOrFail((int) $equipmentId);
                $this->assignments->install(
                    $vehicle->load('equipment'),
                    $equipment,
                    is_string($equipmentNotes) ? $equipmentNotes : null,
                );
            }

            if ($redundancyEquipmentId !== null) {
                $this->redundancies->create(
                    $vehicle,
                    Equipment::query()->findOrFail((int) $redundancyEquipmentId),
                );
            }

            return $vehicle;
        });

        return $this->created(
            VehicleResource::make($vehicle->fresh()->load(['client', 'equipment', 'alertConfigs', 'redundancies.equipment'])),
            'Veículo criado com sucesso.',
        );
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('update', $vehicle);
        $this->authorizeAlertConfigs($request);

        $vehicle = $this->service->update($vehicle, $request->validated());

        return $this->success(VehicleResource::make($vehicle), 'Veículo atualizado com sucesso.');
    }

    public function destroy(Vehicle $vehicle): JsonResponse
    {
        $this->authorize('delete', $vehicle);

        $this->service->delete($vehicle);

        return $this->success(null, 'Veículo removido com sucesso.');
    }

    public function storeImage(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('update', $vehicle);

        $data = $request->validate([
            'path' => ['required', 'string', 'max:255'],
        ]);

        $image = $vehicle->images()->create([
            'path' => $data['path'],
            'sort_order' => ((int) $vehicle->images()->max('sort_order')) + 1,
        ]);

        $this->redundancies->syncImageAdded($vehicle, $image);

        return $this->created(VehicleImageResource::make($image), 'Imagem adicionada com sucesso.');
    }

    public function destroyImage(Vehicle $vehicle, VehicleImage $image): JsonResponse
    {
        $this->authorize('update', $vehicle);

        abort_unless((int) $image->vehicle_id === (int) $vehicle->getKey(), 404);

        $this->redundancies->syncImageRemoved($vehicle, $image);
        Storage::disk('public')->delete($image->path);
        $image->delete();

        return $this->success(null, 'Imagem removida com sucesso.');
    }

    public function installEquipment(AssignEquipmentRequest $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('update', $vehicle);

        $equipment = Equipment::query()->findOrFail($request->validated('equipment_id'));
        $event = $this->assignments->install(
            $vehicle->load('equipment'),
            $equipment,
            $request->validated('notes'),
            $request->validated('occurred_at'),
        );

        return $this->success(
            [
                'vehicle' => VehicleResource::make($vehicle->fresh()->load(['client', 'equipment'])),
                'event' => EquipmentAssignmentEventResource::make($event),
            ],
            'Equipamento instalado com sucesso.',
        );
    }

    public function removeEquipment(UnassignEquipmentRequest $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('update', $vehicle);

        $event = $this->assignments->remove(
            $vehicle->load('equipment'),
            $request->validated('notes'),
            $request->validated('occurred_at'),
        );

        return $this->success(
            [
                'vehicle' => VehicleResource::make($vehicle->fresh()->load(['client', 'equipment'])),
                'event' => EquipmentAssignmentEventResource::make($event),
            ],
            'Equipamento removido com sucesso.',
        );
    }

    public function swapEquipment(AssignEquipmentRequest $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('update', $vehicle);

        $equipment = Equipment::query()->findOrFail($request->validated('equipment_id'));
        $event = $this->assignments->swap(
            $vehicle->load('equipment'),
            $equipment,
            $request->validated('notes'),
            $request->validated('occurred_at'),
        );

        return $this->success(
            [
                'vehicle' => VehicleResource::make($vehicle->fresh()->load(['client', 'equipment'])),
                'event' => EquipmentAssignmentEventResource::make($event),
            ],
            'Equipamento trocado com sucesso.',
        );
    }

    /**
     * Cadastra um segundo rastreador no veículo (redundância): cria um clone
     * do veículo com o equipamento informado.
     */
    public function storeRedundancy(AssignEquipmentRequest $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('update', $vehicle);

        $equipment = Equipment::query()->findOrFail($request->validated('equipment_id'));
        $redundancy = $this->redundancies->create($vehicle, $equipment, $request->validated('notes'));

        return $this->created(
            VehicleResource::make($redundancy),
            'Redundância cadastrada com sucesso.',
        );
    }

    public function destroyRedundancy(Vehicle $vehicle, Vehicle $redundancy): JsonResponse
    {
        $this->authorize('update', $vehicle);

        abort_unless((int) $redundancy->primary_vehicle_id === $vehicle->groupPrimaryId(), 404);

        $this->redundancies->delete($redundancy);

        return $this->success(null, 'Redundância removida com sucesso.');
    }

    public function assignmentHistory(Vehicle $vehicle): JsonResponse
    {
        $this->authorize('view', $vehicle);

        $events = $this->assignments->historyForVehicle($vehicle);

        return $this->success(EquipmentAssignmentEventResource::collection($events));
    }

    private function authorizeAlertConfigs(Request $request): void
    {
        if (! $request->has('alert_configs')) {
            return;
        }

        abort_unless(
            $request->user()?->hasPermission(Permission::ALERT_CONFIG_UPDATE) ?? false,
            403,
        );
    }
}
