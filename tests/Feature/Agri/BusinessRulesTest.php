<?php

namespace Tests\Feature\Agri;

use App\Exceptions\HarvestTooEarlyException;
use App\Exceptions\InsufficientStockException;
use App\Services\HarvestService;
use App\Services\StockService;
use App\Services\TreatmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesFarmData;
use Tests\TestCase;

class BusinessRulesTest extends TestCase
{
    use RefreshDatabase, CreatesFarmData;

    // Test de fonctionnalité métier
    public function test_consumption_decreases_stock_and_is_traced(): void
    {
        $farm = $this->makeFarm();
        $user = $this->makeUser($farm);
        $campaign = $this->makeCampaign($farm);
        $intrant = $this->makeIntrant($farm, ['quantity' => 10]);

        $movement = app(StockService::class)->consume($intrant, 4, $campaign, $user);

        $this->assertEquals(6, $intrant->fresh()->quantity);
        $this->assertEquals(-4, $movement->quantity);
        $this->assertEquals(6, $movement->balance_after);
        $this->assertDatabaseHas('stock_movements', ['intrant_id' => $intrant->id, 'type' => 'consommation']);
    }

    // Règle critique 1 : le stock ne devient jamais négatif
    public function test_stock_can_never_become_negative(): void
    {
        $farm = $this->makeFarm();
        $user = $this->makeUser($farm);
        $campaign = $this->makeCampaign($farm);
        $intrant = $this->makeIntrant($farm, ['quantity' => 10]);

        try {
            app(StockService::class)->consume($intrant, 11, $campaign, $user);
            $this->fail('InsufficientStockException attendue');
        } catch (InsufficientStockException $e) {
            $this->assertEquals(10, $intrant->fresh()->quantity);
            $this->assertDatabaseCount('stock_movements', 0);
        }
    }

    // Règle critique 2 : délai avant récolte après un traitement
    public function test_harvest_is_blocked_before_pre_harvest_delay(): void
    {
        $farm = $this->makeFarm();
        $user = $this->makeUser($farm);
        $campaign = $this->makeCampaign($farm);
        $product = $this->makeIntrant($farm, ['category' => 'phytosanitaire', 'quantity' => 10, 'pre_harvest_days' => 7]);

        app(TreatmentService::class)->apply($campaign, $product, 2, now()->toDateString(), $user);

        $this->expectException(HarvestTooEarlyException::class);
        app(HarvestService::class)->record($campaign, 50, now()->addDay()->toDateString(), $user);
    }

    public function test_harvest_is_allowed_after_pre_harvest_delay(): void
    {
        $farm = $this->makeFarm();
        $user = $this->makeUser($farm);
        $campaign = $this->makeCampaign($farm);
        $product = $this->makeIntrant($farm, ['category' => 'phytosanitaire', 'quantity' => 10, 'pre_harvest_days' => 7]);

        app(TreatmentService::class)->apply($campaign, $product, 2, now()->toDateString(), $user);
        app(HarvestService::class)->record($campaign, 50, now()->addDays(8)->toDateString(), $user);

        $this->assertDatabaseHas('harvests', ['campaign_id' => $campaign->id, 'quantity' => 50]);
    }
}
