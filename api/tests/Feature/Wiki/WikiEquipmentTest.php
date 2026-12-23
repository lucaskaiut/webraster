<?php

namespace Tests\Feature\Wiki;

use App\Modules\Client\Models\Client;
use App\Modules\Wiki\Models\WikiEquipmentModel;
use App\Modules\Wiki\Models\WikiManufacturer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithTenants;
use Tests\TestCase;

class WikiEquipmentTest extends TestCase
{
    use InteractsWithTenants;
    use RefreshDatabase;

    public function test_umbrella_writes_and_companies_read(): void
    {
        [$umbrella, $tenant] = $this->createOperationalChild();
        Sanctum::actingAs($this->createMaster($umbrella, ['name' => 'Josemar']));

        $manufacturer = $this->postJson('/api/wiki/manufacturers', ['name' => 'Suntech'])->assertCreated()->json('data.id');
        $this->postJson('/api/wiki/manufacturers', ['name' => 'Suntech'])->assertJsonValidationErrors('name');

        $model = $this->postJson("/api/wiki/manufacturers/{$manufacturer}/models", [
            'name' => 'ST310U',
            'content' => '<h2>Comandos</h2><p onclick="x()">ST300NTW;<strong>02</strong> &lt;id&gt; é</p><script>alert(1)</script>',
        ])->assertCreated()->json('data.id');

        $this->putJson("/api/wiki/equipment-models/{$model}", ['name' => 'ST310U', 'content' => '<p>novo</p>'])->assertOk();
        $this->deleteJson("/api/wiki/manufacturers/{$manufacturer}")->assertUnprocessable();

        Sanctum::actingAs($this->createAdmin($tenant));
        $this->getJson('/api/wiki/equipments')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Suntech')
            ->assertJsonPath('data.0.models.0.name', 'ST310U');
        $this->getJson("/api/wiki/equipment-models/{$model}")
            ->assertOk()
            ->assertJsonPath('data.content', '<p>novo</p>')
            ->assertJsonPath('data.updated_by_name', 'Josemar');
    }

    public function test_companies_cannot_write_and_portal_cannot_read(): void
    {
        [, $tenant] = $this->createOperationalChild();
        $manufacturer = WikiManufacturer::query()->create(['name' => 'Suntech']);
        $model = $manufacturer->models()->create(['name' => 'ST310U']);

        Sanctum::actingAs($this->createAdmin($tenant));
        $this->postJson('/api/wiki/manufacturers', ['name' => 'X'])->assertForbidden();
        $this->putJson("/api/wiki/equipment-models/{$model->uuid}", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/api/wiki/equipment-models/{$model->uuid}")->assertForbidden();
        $this->assertSame(1, WikiEquipmentModel::query()->count());

        $client = Client::factory()->for($tenant)->create();
        Sanctum::actingAs($this->createClient($tenant, ['client_id' => $client->getKey()]));
        $this->getJson('/api/wiki/equipments')->assertForbidden();
        $this->getJson("/api/wiki/equipment-models/{$model->uuid}")->assertForbidden();
    }

    public function test_manufacturer_keeps_its_port_when_renamed(): void
    {
        [$umbrella, $tenant] = $this->createOperationalChild();
        Sanctum::actingAs($this->createMaster($umbrella));

        $id = $this->postJson('/api/wiki/manufacturers', ['name' => 'Suntech', 'port' => 5011])
            ->assertCreated()
            ->assertJsonPath('data.port', 5011)
            ->json('data.id');

        $this->putJson("/api/wiki/manufacturers/{$id}", ['name' => 'Suntech Brasil'])->assertOk();
        $this->putJson("/api/wiki/manufacturers/{$id}", ['name' => 'Suntech', 'port' => 70000])
            ->assertJsonValidationErrors('port');

        Sanctum::actingAs($this->createAdmin($tenant));
        $this->getJson('/api/wiki/equipments')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Suntech Brasil')
            ->assertJsonPath('data.0.port', 5011);
    }
}
