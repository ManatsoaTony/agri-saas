<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Campaign;
use App\Models\Crop;
use App\Models\Expense;
use App\Models\Farm;
use App\Models\Harvest;
use App\Models\Income;
use App\Models\Plot;
use App\Models\User;
use Illuminate\Database\Seeder;

// Historique de janvier à août 2026 : deux campagnes terminées (carotte, tomate)
class HistorySeeder extends Seeder
{
    public function run(): void
    {
        $this->farmA();
        $this->farmB();
    }

    private function farmA(): void
    {
        $farm = Farm::where('name', 'like', 'Ferme%')->firstOrFail();
        $user = User::where('email', 'manager@a.test')->firstOrFail();
        $carotte = Crop::where('farm_id', $farm->id)->where('name', 'Carotte')->firstOrFail();
        $tomate = Crop::where('farm_id', $farm->id)->where('name', 'Tomate')->firstOrFail();
        $plotCarotte = Plot::where('farm_id', $farm->id)->where('code', 'A-02')->firstOrFail();
        $plotTomate = Plot::where('farm_id', $farm->id)->where('code', 'A-01')->firstOrFail();

        $c1 = Campaign::forceCreate([
            'farm_id' => $farm->id, 'plot_id' => $plotCarotte->id, 'crop_id' => $carotte->id,
            'name' => 'Carotte janvier-avril 2026', 'start_date' => '2026-01-05', 'expected_end_date' => '2026-04-30', 'status' => 'terminee',
        ]);
        $c2 = Campaign::forceCreate([
            'farm_id' => $farm->id, 'plot_id' => $plotTomate->id, 'crop_id' => $tomate->id,
            'name' => 'Tomate mai-août 2026', 'start_date' => '2026-05-04', 'expected_end_date' => '2026-08-31', 'status' => 'terminee',
        ]);

        $campaignOf = fn (int $month) => $month <= 4 ? $c1 : $c2;
        $date = fn (int $month, int $day) => sprintf('2026-%02d-%02d', $month, $day);

        $expenses = [
            1 => [['intrants', 180000], ['main_oeuvre', 220000], ['energie', 35000]],
            2 => [['intrants', 60000], ['main_oeuvre', 250000], ['transport', 30000], ['energie', 35000]],
            3 => [['intrants', 90000], ['main_oeuvre', 260000], ['transport', 55000], ['energie', 40000]],
            4 => [['main_oeuvre', 240000], ['transport', 60000], ['energie', 38000]],
            5 => [['intrants', 320000], ['main_oeuvre', 230000], ['energie', 36000]],
            6 => [['intrants', 140000], ['main_oeuvre', 270000], ['transport', 35000], ['energie', 42000]],
            7 => [['intrants', 110000], ['main_oeuvre', 300000], ['transport', 80000], ['energie', 45000]],
            8 => [['main_oeuvre', 280000], ['transport', 95000], ['energie', 44000]],
        ];
        foreach ($expenses as $month => $rows) {
            foreach ($rows as $i => [$category, $amount]) {
                Expense::forceCreate([
                    'farm_id' => $farm->id, 'campaign_id' => $campaignOf($month)->id, 'category' => $category,
                    'amount' => $amount, 'date' => $date($month, 3 + $i * 6),
                    'description' => ucfirst(str_replace('_', ' ', $category)),
                ]);
            }
        }

        $incomes = [
            3 => ['Vente carottes, marché Analakely', 520000],
            4 => ['Vente carottes, restaurants', 610000],
            7 => ['Vente tomates, marché Analakely', 880000],
            8 => ['Vente tomates, grossiste', 1020000],
        ];
        foreach ($incomes as $month => [$source, $amount]) {
            Income::forceCreate(['farm_id' => $farm->id, 'campaign_id' => $campaignOf($month)->id, 'source' => $source, 'amount' => $amount, 'date' => $date($month, 18)]);
        }

        foreach ([3 => 210, 4 => 260, 7 => 340, 8 => 400] as $month => $qty) {
            Harvest::forceCreate(['farm_id' => $farm->id, 'campaign_id' => $campaignOf($month)->id, 'user_id' => $user->id, 'harvested_at' => $date($month, 20), 'quantity' => $qty, 'unit' => 'kg', 'quality' => 'A']);
        }

        $activities = [
            [1, 5, 'semis', 'Semis des carottes'],
            [2, 12, 'fertilisation', 'Apport de NPK'],
            [3, 20, 'recolte', 'Première récolte de carottes'],
            [4, 22, 'recolte', 'Dernière récolte de carottes'],
            [5, 6, 'semis', 'Repiquage des plants de tomate'],
            [6, 14, 'irrigation', 'Irrigation goutte à goutte'],
            [7, 22, 'recolte', 'Première récolte de tomates'],
            [8, 25, 'recolte', 'Récolte finale de tomates'],
        ];
        foreach ($activities as [$month, $day, $type, $description]) {
            Activity::forceCreate(['farm_id' => $farm->id, 'campaign_id' => $campaignOf($month)->id, 'user_id' => $user->id, 'type' => $type, 'date' => $date($month, $day), 'description' => $description, 'cost' => 0]);
        }
    }

    // Quelques données pour l'exploitation B, afin que l'isolation soit visible
    private function farmB(): void
    {
        $farm = Farm::where('name', 'like', 'Jardins%')->firstOrFail();
        $user = User::where('email', 'manager@b.test')->firstOrFail();
        $campaign = Campaign::where('farm_id', $farm->id)->firstOrFail();

        foreach ([[10, 'intrants', 120000], [10, 'main_oeuvre', 150000], [11, 'main_oeuvre', 160000], [11, 'energie', 30000]] as [$month, $category, $amount]) {
            Expense::forceCreate(['farm_id' => $farm->id, 'campaign_id' => $campaign->id, 'category' => $category, 'amount' => $amount, 'date' => sprintf('2026-%02d-10', $month)]);
        }
        Income::forceCreate(['farm_id' => $farm->id, 'campaign_id' => $campaign->id, 'source' => 'Vente concombres, marché de Mahitsy', 'amount' => 300000, 'date' => '2026-11-20']);
        Harvest::forceCreate(['farm_id' => $farm->id, 'campaign_id' => $campaign->id, 'user_id' => $user->id, 'harvested_at' => '2026-11-18', 'quantity' => 140, 'unit' => 'kg', 'quality' => 'A']);
    }
}
