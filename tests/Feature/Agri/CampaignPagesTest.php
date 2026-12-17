<?php

namespace Tests\Feature\Agri;

use App\Models\Crop;
use App\Models\Plot;
use App\Services\HarvestCalendarService;
use App\Services\TreatmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\CreatesFarmData;
use Tests\TestCase;

class CampaignPagesTest extends TestCase
{
    use RefreshDatabase, CreatesFarmData;

    private function payload(int $plotId, int $cropId): array
    {
        return [
            'name' => 'Tomate saison seche',
            'plot_id' => $plotId,
            'crop_id' => $cropId,
            'start_date' => now()->toDateString(),
            'expected_end_date' => now()->addDays(90)->toDateString(),
        ];
    }

    private function freePlotAndCrop($farm): array
    {
        $plot = Plot::forceCreate(['farm_id' => $farm->id, 'code' => 'L-' . Str::random(4), 'name' => 'Planche libre', 'area' => 1]);
        $crop = Crop::forceCreate(['farm_id' => $farm->id, 'name' => 'Oignon', 'unit' => 'kg']);

        return [$plot, $crop];
    }

    public function test_campaign_screen_displays_the_shared_brand_logo(): void
    {
        $farm = $this->makeFarm();

        $response = $this->actingAs($this->makeUser($farm, 'manager'))
            ->get(route('campaigns.index'));

        $response
            ->assertOk()
            ->assertSee('Hay Tany')
            ->assertSee('hay-tany-logo.svg')
            ->assertSee('favicon.svg')
            ->assertSee('campaigns-hero')
            ->assertSee('campaign-form-photo');
    }

    public function test_manager_can_create_campaign(): void
    {
        $farm = $this->makeFarm();
        [$plot, $crop] = $this->freePlotAndCrop($farm);

        $this->actingAs($this->makeUser($farm, 'manager'))
            ->post(route('campaigns.store'), $this->payload($plot->id, $crop->id))
            ->assertRedirect();

        $this->assertDatabaseHas('campaigns', ['name' => 'Tomate saison seche', 'farm_id' => $farm->id, 'status' => 'en_cours']);
    }

    // Test d'autorisation : un agent ne peut pas creer de campagne
    public function test_agent_cannot_create_campaign(): void
    {
        $farm = $this->makeFarm();
        [$plot, $crop] = $this->freePlotAndCrop($farm);

        $this->actingAs($this->makeUser($farm, 'agent'))
            ->post(route('campaigns.store'), $this->payload($plot->id, $crop->id))
            ->assertForbidden();

        $this->assertDatabaseCount('campaigns', 0);
    }

    // Regle metier : une seule campagne en cours par parcelle
    public function test_plot_with_running_campaign_is_rejected(): void
    {
        $farm = $this->makeFarm();
        $running = $this->makeCampaign($farm);

        $this->actingAs($this->makeUser($farm, 'manager'))
            ->post(route('campaigns.store'), $this->payload($running->plot_id, $running->crop_id))
            ->assertSessionHasErrors('plot_id');

        $this->assertDatabaseCount('campaigns', 1);
    }

    // Securite : impossible d'utiliser la parcelle d'une autre exploitation
    public function test_plot_of_another_farm_is_rejected(): void
    {
        $a = $this->makeFarm('Ferme A');
        $b = $this->makeFarm('Ferme B');
        $campaignA = $this->makeCampaign($a);
        [, $cropB] = $this->freePlotAndCrop($b);

        $this->actingAs($this->makeUser($b, 'manager'))
            ->post(route('campaigns.store'), $this->payload($campaignA->plot_id, $cropB->id))
            ->assertSessionHasErrors('plot_id');

        $this->assertDatabaseCount('campaigns', 1);
    }

    public function test_campaign_page_of_another_farm_returns_404(): void
    {
        $a = $this->makeFarm('Ferme A');
        $b = $this->makeFarm('Ferme B');
        $campaignA = $this->makeCampaign($a);

        $this->actingAs($this->makeUser($b))
            ->get(route('campaigns.show', $campaignA))
            ->assertNotFound();
    }

    // Parcours complet : traitement, recolte refusee puis acceptee
    public function test_treatment_blocks_early_harvest_then_allows_it(): void
    {
        $farm = $this->makeFarm();
        $campaign = $this->makeCampaign($farm);
        $product = $this->makeIntrant($farm, ['category' => 'phytosanitaire', 'quantity' => 10, 'pre_harvest_days' => 7]);
        $this->actingAs($this->makeUser($farm, 'agent'));

        $this->post(route('campaigns.treatments.store', $campaign), [
            'intrant_id' => $product->id, 'dose' => 2, 'applied_at' => now()->toDateString(),
        ])->assertRedirect(route('campaigns.show', $campaign));
        $this->assertEquals(8, $product->fresh()->quantity);

        $this->post(route('campaigns.harvests.store', $campaign), [
            'quantity' => 50, 'harvested_at' => now()->addDay()->toDateString(), 'quality' => 'A',
        ])->assertSessionHasErrors('harvested_at', null, 'harvest');
        $this->assertDatabaseCount('harvests', 0);

        $this->post(route('campaigns.harvests.store', $campaign), [
            'quantity' => 50, 'harvested_at' => now()->addDays(8)->toDateString(), 'quality' => 'A',
        ])->assertRedirect(route('campaigns.show', $campaign));
        $this->assertDatabaseCount('harvests', 1);
    }

    public function test_treatment_with_product_of_another_farm_is_rejected(): void
    {
        $a = $this->makeFarm('Ferme A');
        $b = $this->makeFarm('Ferme B');
        $productA = $this->makeIntrant($a, ['category' => 'phytosanitaire', 'quantity' => 10]);
        $campaignB = $this->makeCampaign($b);

        $this->actingAs($this->makeUser($b))
            ->post(route('campaigns.treatments.store', $campaignB), [
                'intrant_id' => $productA->id, 'dose' => 1, 'applied_at' => now()->toDateString(),
            ])->assertSessionHasErrors('intrant_id', null, 'treatment');

        $this->assertEquals(10, $productA->fresh()->quantity);
    }

    // Module personnel : calendrier de recolte securisee
    public function test_calendar_computes_first_authorised_harvest_date(): void
    {
        $farm = $this->makeFarm();
        $user = $this->makeUser($farm);
        $campaign = $this->makeCampaign($farm);
        $product = $this->makeIntrant($farm, ['category' => 'phytosanitaire', 'quantity' => 10, 'pre_harvest_days' => 7]);

        app(TreatmentService::class)->apply($campaign, $product, 1, now()->toDateString(), $user);
        $calendar = app(HarvestCalendarService::class)->forCampaign($campaign, now());

        $this->assertTrue($calendar['blocked']);
        $this->assertEquals(now()->addDays(7)->toDateString(), $calendar['available_from']->toDateString());
        $this->assertEquals(7, $calendar['days_left']);
    }

    public function test_calendar_flags_conflict_with_expected_end(): void
    {
        $farm = $this->makeFarm();
        $user = $this->makeUser($farm);
        $campaign = $this->makeCampaign($farm);
        $campaign->update(['expected_end_date' => now()->addDays(3)->toDateString()]);
        $product = $this->makeIntrant($farm, ['category' => 'phytosanitaire', 'quantity' => 10, 'pre_harvest_days' => 7]);

        app(TreatmentService::class)->apply($campaign, $product, 1, now()->toDateString(), $user);
        $calendar = app(HarvestCalendarService::class)->forCampaign($campaign->fresh(), now());

        $this->assertTrue($calendar['conflict']);
    }
}
