<?php

namespace Tests\Feature\Agri;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesFarmData;
use Tests\TestCase;

// Règle critique 3 : isolation des données entre exploitations
class FarmIsolationTest extends TestCase
{
    use RefreshDatabase, CreatesFarmData;

    public function test_user_cannot_see_other_farm_intrants(): void
    {
        $a = $this->makeFarm('Ferme A');
        $b = $this->makeFarm('Ferme B');
        $intrantA = $this->makeIntrant($a, ['name' => 'Engrais A']);
        $this->makeIntrant($b, ['name' => 'Engrais B']);

        Sanctum::actingAs($this->makeUser($b));

        $this->getJson("/api/intrants/{$intrantA->id}")->assertNotFound();
        $this->getJson('/api/intrants')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Engrais B');
    }

    public function test_user_cannot_consume_other_farm_stock(): void
    {
        $a = $this->makeFarm('Ferme A');
        $b = $this->makeFarm('Ferme B');
        $campaignA = $this->makeCampaign($a);
        $intrantA = $this->makeIntrant($a, ['quantity' => 10]);

        Sanctum::actingAs($this->makeUser($b));

        $this->postJson("/api/campaigns/{$campaignA->id}/consume", ['intrant_id' => $intrantA->id, 'quantity' => 1])
            ->assertNotFound();

        $this->assertEquals(10, $intrantA->fresh()->quantity);
    }

    public function test_dashboard_requires_login_and_shows_only_own_farm(): void
    {
        $this->withoutVite();
        $a = $this->makeFarm('Ferme Alpha');
        $this->makeFarm('Ferme Bravo');

        $this->get('/dashboard')->assertRedirect('/login');

        $this->actingAs($this->makeUser($a))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Ferme Alpha')
            ->assertDontSee('Ferme Bravo');
    }
}
