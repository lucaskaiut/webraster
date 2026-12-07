<?php

namespace Tests\Feature\Vehicle;

use App\Modules\Client\Models\Client;
use App\Modules\Vehicle\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithTenants;
use Tests\TestCase;

class VehicleFavoriteTest extends TestCase
{
    use InteractsWithTenants;
    use RefreshDatabase;

    public function test_user_can_favorite_and_unfavorite_vehicle(): void
    {
        [, $tenant] = $this->createOperationalChild();
        $client = Client::factory()->for($tenant)->create();
        $vehicle = Vehicle::factory()->forClient($client)->create();
        $other = Vehicle::factory()->forClient($client)->create();

        $user = $this->createAdmin($tenant);
        Sanctum::actingAs($user);

        $this->putJson("/api/vehicles/{$vehicle->uuid}/favorite")->assertOk();
        // Idempotente.
        $this->putJson("/api/vehicles/{$vehicle->uuid}/favorite")->assertOk();

        $this->getJson('/api/vehicles/favorites')
            ->assertOk()
            ->assertExactJson(['success' => true, 'message' => null, 'data' => [$vehicle->uuid]]);

        $this->deleteJson("/api/vehicles/{$vehicle->uuid}/favorite")->assertOk();

        $this->assertDatabaseMissing('user_vehicle_favorites', [
            'user_id' => $user->getKey(),
            'vehicle_id' => $vehicle->getKey(),
        ]);
        $this->assertDatabaseMissing('user_vehicle_favorites', ['vehicle_id' => $other->getKey()]);
    }
}
