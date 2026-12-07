<?php

namespace Tests\Feature\Vehicle;

use App\Modules\Client\Models\Client;
use App\Modules\Equipment\Models\Equipment;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithTenants;
use Tests\TestCase;

class VehicleRedundancyTest extends TestCase
{
    use InteractsWithTenants;
    use RefreshDatabase;

    public function test_store_with_redundancy_creates_clone_with_second_equipment(): void
    {
        [, $tenant] = $this->createOperationalChild();
        $client = Client::factory()->for($tenant)->create();
        $main = Equipment::factory()->forTenant($tenant)->create();
        $backup = Equipment::factory()->forTenant($tenant)->create();

        Sanctum::actingAs($this->createAdmin($tenant));

        $this->postJson('/api/vehicles', [
            'client_id' => $client->uuid,
            'plate' => 'RED1A23',
            'brand' => 'Fiat',
            'equipment_id' => $main->uuid,
            'redundancy_equipment_id' => $backup->uuid,
        ])->assertCreated();

        $vehicles = Vehicle::query()->withoutGlobalScopes()->where('plate', 'RED1A23')->orderBy('id')->get();

        $this->assertCount(2, $vehicles);
        $this->assertNull($vehicles[0]->primary_vehicle_id);
        $this->assertSame($vehicles[0]->getKey(), (int) $vehicles[1]->primary_vehicle_id);
        $this->assertSame('Fiat', $vehicles[1]->brand);
        $this->assertSame($vehicles[0]->getKey(), (int) $main->fresh()->vehicle_id);
        $this->assertSame($vehicles[1]->getKey(), (int) $backup->fresh()->vehicle_id);
    }

    public function test_search_by_plate_returns_both_equipments(): void
    {
        [$tenant, $vehicle] = $this->vehicleWithRedundancy();

        Sanctum::actingAs($this->createAdmin($tenant));

        $this->getJson('/api/vehicles?search='.$vehicle->plate)
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_updating_primary_syncs_shared_fields_to_redundancy(): void
    {
        [$tenant, $vehicle, $redundancy] = $this->vehicleWithRedundancy();

        Sanctum::actingAs($this->createAdmin($tenant));

        $this->putJson("/api/vehicles/{$vehicle->uuid}", [
            'plate' => 'NEW9Z99',
            'color' => 'Azul',
        ])->assertOk();

        $redundancy->refresh();

        $this->assertSame('NEW9Z99', $redundancy->plate);
        $this->assertSame('Azul', $redundancy->color);
    }

    public function test_remove_redundancy_returns_equipment_and_keeps_primary(): void
    {
        [$tenant, $vehicle, $redundancy, $backup] = $this->vehicleWithRedundancy();

        Sanctum::actingAs($this->createAdmin($tenant));

        $this->deleteJson("/api/vehicles/{$vehicle->uuid}/redundancies/{$redundancy->uuid}")
            ->assertOk();

        $this->assertSoftDeleted('vehicles', ['id' => $redundancy->getKey()]);
        $this->assertNotSoftDeleted('vehicles', ['id' => $vehicle->getKey()]);
        $this->assertNull($backup->fresh()->vehicle_id);
    }

    public function test_deleting_primary_deletes_redundancies(): void
    {
        [$tenant, $vehicle, $redundancy] = $this->vehicleWithRedundancy();

        Sanctum::actingAs($this->createAdmin($tenant));

        $this->deleteJson("/api/vehicles/{$vehicle->uuid}")->assertOk();

        $this->assertSoftDeleted('vehicles', ['id' => $redundancy->getKey()]);
    }

    /**
     * @return array{0: \App\Modules\Tenant\Models\Tenant, 1: Vehicle, 2: Vehicle, 3: Equipment}
     */
    private function vehicleWithRedundancy(): array
    {
        [, $tenant] = $this->createOperationalChild();
        $client = Client::factory()->for($tenant)->create();
        $main = Equipment::factory()->forTenant($tenant)->create();
        $backup = Equipment::factory()->forTenant($tenant)->create();

        Sanctum::actingAs($this->createAdmin($tenant));

        $this->postJson('/api/vehicles', [
            'client_id' => $client->uuid,
            'plate' => 'GRP1A23',
            'equipment_id' => $main->uuid,
        ])->assertCreated();

        $vehicle = Vehicle::query()->withoutGlobalScopes()->where('plate', 'GRP1A23')->firstOrFail();

        $this->postJson("/api/vehicles/{$vehicle->uuid}/redundancies", [
            'equipment_id' => $backup->uuid,
        ])->assertCreated()->assertJsonPath('data.is_redundancy', true);

        $redundancy = Vehicle::query()->withoutGlobalScopes()
            ->where('primary_vehicle_id', $vehicle->getKey())
            ->firstOrFail();

        return [$tenant, $vehicle, $redundancy, $backup];
    }
}
