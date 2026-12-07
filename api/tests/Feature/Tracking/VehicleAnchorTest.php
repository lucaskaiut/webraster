<?php

namespace Tests\Feature\Tracking;

use App\Modules\Alert\Enums\AlertType;
use App\Modules\Alert\Models\Alert;
use App\Modules\Alert\Services\AlertEngine;
use App\Modules\Client\Models\Client;
use App\Modules\Equipment\Models\Equipment;
use App\Modules\Tracking\Models\GpsPosition;
use App\Modules\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithTenants;
use Tests\TestCase;

class VehicleAnchorTest extends TestCase
{
    use InteractsWithTenants;
    use RefreshDatabase;

    public function test_leaving_anchor_radius_creates_a_single_anchor_alert(): void
    {
        [, $tenant] = $this->createOperationalChild();
        $client = Client::factory()->for($tenant)->create();
        $vehicle = Vehicle::factory()->forClient($client)->create();
        $equipment = Equipment::factory()->assignedTo($vehicle)->create();
        $base = CarbonImmutable::now()->subMinutes(10);

        $this->position($vehicle, $equipment, -25.4284, -49.2733, $base, 1);

        Sanctum::actingAs($this->createAdmin($tenant));

        $this->postJson("/api/tracking/vehicles/{$vehicle->uuid}/anchor", ['radius_meters' => 100])
            ->assertCreated()
            ->assertJsonPath('data.radius_meters', 100);

        $engine = app(AlertEngine::class);

        // Dentro do raio: nada.
        $engine->process($this->position($vehicle, $equipment, -25.4285, -49.2733, $base->addMinutes(11), 2));
        // Fora do raio (~1 km): um alerta.
        $engine->process($this->position($vehicle, $equipment, -25.4374, -49.2733, $base->addMinutes(12), 3));
        // Continua fora: não repete.
        $engine->process($this->position($vehicle, $equipment, -25.4474, -49.2733, $base->addMinutes(13), 4));

        $alerts = Alert::query()->withoutGlobalScopes()->where('type', AlertType::ANCHOR->value)->get();

        $this->assertCount(1, $alerts);
        $this->assertSame('Ancoragem violada', $alerts[0]->title);

        $this->getJson("/api/tracking/vehicles/{$vehicle->uuid}/anchor")
            ->assertOk()
            ->assertJsonPath('data.radius_meters', 100);

        $this->deleteJson("/api/tracking/vehicles/{$vehicle->uuid}/anchor")->assertOk();

        $this->getJson("/api/tracking/vehicles/{$vehicle->uuid}/anchor")
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_daily_summary_returns_seven_days(): void
    {
        [, $tenant] = $this->createOperationalChild();
        $client = Client::factory()->for($tenant)->create();
        $vehicle = Vehicle::factory()->forClient($client)->create();
        $equipment = Equipment::factory()->assignedTo($vehicle)->create();
        $now = CarbonImmutable::now();

        $this->position($vehicle, $equipment, -25.4284, -49.2733, $now->subMinutes(30), 1, 30);
        $this->position($vehicle, $equipment, -25.4384, -49.2733, $now->subMinutes(29), 2, 50);

        Sanctum::actingAs($this->createAdmin($tenant));

        $this->getJson("/api/tracking/vehicles/{$vehicle->uuid}/daily-summary?days=7")
            ->assertOk()
            ->assertJsonCount(7, 'data.days')
            ->assertJsonPath('data.days.0.max_speed_kmh', 93);
    }

    private function position(
        Vehicle $vehicle,
        Equipment $equipment,
        float $latitude,
        float $longitude,
        CarbonImmutable $recordedAt,
        int $traccarId,
        float $speed = 0,
    ): GpsPosition {
        return GpsPosition::query()->withoutGlobalScopes()->forceCreate([
            'tenant_id' => $vehicle->tenant_id,
            'client_id' => $vehicle->client_id,
            'vehicle_id' => $vehicle->getKey(),
            'equipment_id' => $equipment->getKey(),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'recorded_at' => $recordedAt,
            'speed' => $speed,
            'ignition' => true,
            'traccar_position_id' => $traccarId,
        ]);
    }
}
