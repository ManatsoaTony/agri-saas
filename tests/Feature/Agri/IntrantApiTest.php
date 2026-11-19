<?php

namespace Tests\Feature\Agri;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesFarmData;
use Tests\TestCase;

class IntrantApiTest extends TestCase
{
    use RefreshDatabase, CreatesFarmData;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'NPK 15-15-15', 'category' => 'engrais', 'unit' => 'kg',
            'quantity' => 25, 'min_threshold' => 5, 'pre_harvest_days' => 0,
        ], $overrides);
    }

    // Test de route / API : authentification requise
    public function test_guest_cannot_access_api(): void
    {
        $this->getJson('/api/intrants')->assertUnauthorized();
    }

    // Test d'autorisation : un agent ne peut pas créer d'intrant
    public function test_agent_cannot_create_intrant(): void
    {
        $farm = $this->makeFarm();
        Sanctum::actingAs($this->makeUser($farm, 'agent'));

        $this->postJson('/api/intrants', $this->payload())->assertForbidden();

        $this->assertDatabaseCount('intrants', 0);
    }

    public function test_manager_can_create_intrant_with_initial_stock(): void
    {
        $farm = $this->makeFarm();
        Sanctum::actingAs($this->makeUser($farm, 'manager'));

        $this->postJson('/api/intrants', $this->payload())
            ->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'name', 'quantity', 'critical']]);

        $this->assertDatabaseHas('intrants', ['name' => 'NPK 15-15-15', 'farm_id' => $farm->id]);
        $this->assertDatabaseHas('stock_movements', ['type' => 'initial', 'farm_id' => $farm->id]);
    }

    public function test_validation_rejects_negative_quantity(): void
    {
        $farm = $this->makeFarm();
        Sanctum::actingAs($this->makeUser($farm, 'manager'));

        $this->postJson('/api/intrants', $this->payload(['quantity' => -5]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
    }

    public function test_consumption_decreases_stock_through_api(): void
    {
        $farm = $this->makeFarm();
        $campaign = $this->makeCampaign($farm);
        $intrant = $this->makeIntrant($farm, ['quantity' => 10]);
        Sanctum::actingAs($this->makeUser($farm, 'agent'));

        $this->postJson("/api/campaigns/{$campaign->id}/consume", ['intrant_id' => $intrant->id, 'quantity' => 3])
            ->assertCreated();

        $this->assertEquals(7, $intrant->fresh()->quantity);
    }

    public function test_consumption_with_insufficient_stock_returns_422(): void
    {
        $farm = $this->makeFarm();
        $campaign = $this->makeCampaign($farm);
        $intrant = $this->makeIntrant($farm, ['quantity' => 2]);
        Sanctum::actingAs($this->makeUser($farm, 'agent'));

        $this->postJson("/api/campaigns/{$campaign->id}/consume", ['intrant_id' => $intrant->id, 'quantity' => 5])
            ->assertUnprocessable()
            ->assertJsonStructure(['message']);

        $this->assertEquals(2, $intrant->fresh()->quantity);
    }
}
