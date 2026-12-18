<?php

namespace Tests\Feature\Agri;

use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesFarmData;
use Tests\TestCase;

class FinancePagesTest extends TestCase
{
    use CreatesFarmData, RefreshDatabase;

    public function test_manager_can_record_expense_and_income(): void
    {
        $farm = $this->makeFarm();
        $campaign = $this->makeCampaign($farm);
        $manager = $this->makeUser($farm, 'manager');

        $this->actingAs($manager)
            ->post(route('finance.expenses.store'), [
                'campaign_id' => $campaign->id,
                'category' => 'intrants',
                'amount' => 50000,
                'date' => now()->toDateString(),
                'description' => 'Achat engrais',
            ])
            ->assertRedirect(route('finance.index'));

        $this->actingAs($manager)
            ->post(route('finance.incomes.store'), [
                'campaign_id' => $campaign->id,
                'source' => 'Vente de légumes',
                'amount' => 80000,
                'date' => now()->toDateString(),
                'description' => 'Marché local',
            ])
            ->assertRedirect(route('finance.index'));

        $this->assertDatabaseHas('expenses', ['farm_id' => $farm->id, 'amount' => 50000]);
        $this->assertDatabaseHas('incomes', ['farm_id' => $farm->id, 'amount' => 80000]);

        $this->actingAs($manager)
            ->get(route('finance.index'))
            ->assertOk()
            ->assertSee('30 000')
            ->assertSee('Marge simplifiée');
    }

    public function test_agent_cannot_record_financial_operations(): void
    {
        $farm = $this->makeFarm();

        $this->actingAs($this->makeUser($farm, 'agent'))
            ->post(route('finance.expenses.store'), [
                'category' => 'intrants',
                'amount' => 100,
                'date' => now()->toDateString(),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_user_cannot_attach_finance_to_other_farm_campaign(): void
    {
        $a = $this->makeFarm('Ferme A');
        $b = $this->makeFarm('Ferme B');
        $campaignA = $this->makeCampaign($a);

        $this->actingAs($this->makeUser($b, 'manager'))
            ->post(route('finance.expenses.store'), [
                'campaign_id' => $campaignA->id,
                'category' => 'intrants',
                'amount' => 1000,
                'date' => now()->toDateString(),
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_finance_page_filters_only_own_farm(): void
    {
        $a = $this->makeFarm('Ferme A');
        $b = $this->makeFarm('Ferme B');
        $campaignA = $this->makeCampaign($a);
        $campaignB = $this->makeCampaign($b);

        Expense::forceCreate(['farm_id' => $a->id, 'campaign_id' => $campaignA->id, 'category' => 'intrants', 'amount' => 12345, 'date' => now(), 'description' => 'Dépense ferme A']);
        Expense::forceCreate(['farm_id' => $b->id, 'campaign_id' => $campaignB->id, 'category' => 'intrants', 'amount' => 98765, 'date' => now(), 'description' => 'Dépense ferme B']);

        $this->actingAs($this->makeUser($a, 'manager'))
            ->get(route('finance.index'))
            ->assertOk()
            ->assertSee('12 345')
            ->assertDontSee('Dépense ferme B');
    }
}
