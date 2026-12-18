<?php

namespace Tests\Feature\Agri;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesFarmData;
use Tests\TestCase;

class StockWebTest extends TestCase
{
    use CreatesFarmData, RefreshDatabase;

    public function test_manager_can_create_intrant_with_initial_stock(): void
    {
        $farm = $this->makeFarm();

        $this->actingAs($this->makeUser($farm, 'manager'))
            ->post(route('stocks.store'), [
                'name' => 'Engrais complet',
                'category' => 'engrais',
                'unit' => 'kg',
                'quantity' => 25,
                'min_threshold' => 5,
                'pre_harvest_days' => 0,
            ])
            ->assertRedirect(route('stocks.index'));

        $this->assertDatabaseHas('intrants', ['farm_id' => $farm->id, 'name' => 'Engrais complet', 'quantity' => 25]);
        $this->assertDatabaseHas('stock_movements', ['farm_id' => $farm->id, 'type' => 'initial', 'quantity' => 25]);
    }

    public function test_agent_cannot_create_intrant(): void
    {
        $farm = $this->makeFarm();

        $this->actingAs($this->makeUser($farm, 'agent'))
            ->post(route('stocks.store'), [
                'name' => 'Intrant interdit',
                'category' => 'engrais',
                'unit' => 'kg',
                'quantity' => 10,
                'min_threshold' => 2,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('intrants', 0);
    }

    public function test_manager_can_adjust_intrant_stock(): void
    {
        $farm = $this->makeFarm();
        $intrant = $this->makeIntrant($farm, ['quantity' => 10]);

        $this->actingAs($this->makeUser($farm, 'manager'))
            ->post(route('stocks.adjust'), [
                'intrant_id' => $intrant->id,
                'type' => 'entree',
                'quantity' => 5,
                'note' => 'Réapprovisionnement',
            ])
            ->assertRedirect(route('stocks.index'));

        $this->assertEquals(15, $intrant->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['intrant_id' => $intrant->id, 'type' => 'entree', 'quantity' => 5]);
    }

    public function test_stock_adjustment_never_becomes_negative(): void
    {
        $farm = $this->makeFarm();
        $intrant = $this->makeIntrant($farm, ['quantity' => 3]);

        $this->actingAs($this->makeUser($farm, 'manager'))
            ->post(route('stocks.adjust'), [
                'intrant_id' => $intrant->id,
                'type' => 'sortie',
                'quantity' => 5,
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertEquals(3, $intrant->fresh()->quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }
}
