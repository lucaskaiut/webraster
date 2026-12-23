<?php

namespace Tests\Feature\Tracking;

use App\Modules\ACL\Enums\DefaultRole;
use App\Modules\ACL\Enums\Permission;
use App\Modules\Client\Models\Client;
use App\Modules\Equipment\Models\Equipment;
use App\Modules\Tracking\Models\GpsPosition;
use App\Modules\User\Models\User;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithTenants;
use Tests\TestCase;

class TrackingLatestPositionTest extends TestCase
{
    use InteractsWithTenants;
    use RefreshDatabase;

    public function test_live_returns_the_latest_position_of_each_vehicle(): void
    {
        [, $tenant] = $this->createOperationalChild();
        $client = Client::factory()->for($tenant)->create();

        foreach (['AAA1111' => -21.0, 'BBB2222' => -22.0] as $plate => $latitude) {
            $vehicle = Vehicle::factory()->forClient($client)->create(['plate' => $plate]);
            Equipment::factory()->assignedTo($vehicle)->create();

            GpsPosition::factory()->forVehicle($vehicle)->create(['latitude' => $latitude, 'recorded_at' => now()->subMinute()]);
            GpsPosition::factory()->forVehicle($vehicle)->create(['latitude' => -10, 'recorded_at' => now()->subHour()]);
        }

        $silent = Vehicle::factory()->forClient($client)->create(['plate' => 'CCC3333']);
        Equipment::factory()->assignedTo($silent)->create();

        Sanctum::actingAs($this->createAdmin($tenant));

        $this->getJson('/api/tracking/live')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.position.latitude', -21)
            ->assertJsonPath('data.1.position.latitude', -22)
            ->assertJsonPath('data.2.position', null);
    }

    public function test_portal_client_does_not_get_positions_of_the_previous_owner(): void
    {
        [, $tenant] = $this->createOperationalChild();
        $previous = Client::factory()->for($tenant)->create();
        $current = Client::factory()->for($tenant)->create();
        $vehicle = Vehicle::factory()->forClient($current)->create(['plate' => 'AAA1111']);
        Equipment::factory()->assignedTo($vehicle)->create();

        GpsPosition::factory()->forVehicle($vehicle)->create([
            'latitude' => -21,
            'recorded_at' => now()->subHour(),
        ]);
        GpsPosition::factory()->forVehicle($vehicle)->create([
            'client_id' => $previous->getKey(),
            'latitude' => -30,
            'recorded_at' => now()->subMinute(),
        ]);

        $portalUser = User::factory()->for($tenant)->create(['client_id' => $current->getKey()]);
        $role = $this->roleFor($tenant, DefaultRole::CLIENT);
        $role->grantPermissions(Permission::TRACKING_READ);
        $portalUser->assignRole($role);

        Sanctum::actingAs($portalUser);

        $this->getJson('/api/tracking/live')
            ->assertOk()
            ->assertJsonPath('data.0.position.latitude', -21);
    }
}
