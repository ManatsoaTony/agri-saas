<?php

namespace Tests\Feature\Agri;

use App\Models\Activity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesFarmData;
use Tests\TestCase;

class ActivityPagesTest extends TestCase
{
    use CreatesFarmData, RefreshDatabase;

    public function test_activity_page_supports_filters_and_pagination(): void
    {
        $farm = $this->makeFarm();
        $campaign = $this->makeCampaign($farm);
        $user = $this->makeUser($farm, 'agent');

        Activity::forceCreate([
            'farm_id' => $farm->id,
            'campaign_id' => $campaign->id,
            'user_id' => $user->id,
            'type' => 'irrigation',
            'date' => '2026-12-10',
            'description' => 'Irrigation goutte à goutte',
            'cost' => 15000,
        ]);

        $this->actingAs($user)
            ->get(route('activities.index', ['type' => 'irrigation', 'search' => 'goutte']))
            ->assertOk()
            ->assertSee('Irrigation goutte à goutte');
    }

    public function test_agent_can_record_activity(): void
    {
        $farm = $this->makeFarm();
        $campaign = $this->makeCampaign($farm);

        $this->actingAs($this->makeUser($farm, 'agent'))
            ->post(route('activities.store'), [
                'campaign_id' => $campaign->id,
                'type' => 'irrigation',
                'date' => now()->toDateString(),
                'description' => 'Irrigation du matin',
                'cost' => 12000,
            ])
            ->assertRedirect(route('activities.index'));

        $this->assertDatabaseHas('activities', [
            'farm_id' => $farm->id,
            'campaign_id' => $campaign->id,
            'type' => 'irrigation',
            'cost' => 12000,
        ]);
    }

    public function test_user_cannot_record_activity_in_other_farm_campaign(): void
    {
        $a = $this->makeFarm('Ferme A');
        $b = $this->makeFarm('Ferme B');
        $campaignA = $this->makeCampaign($a);

        $this->actingAs($this->makeUser($b, 'agent'))
            ->post(route('activities.store'), [
                'campaign_id' => $campaignA->id,
                'type' => 'semis',
                'date' => now()->toDateString(),
                'description' => 'Tentative interdite',
                'cost' => 100,
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('activities', 0);
    }
}
