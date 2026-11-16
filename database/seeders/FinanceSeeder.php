<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Campaign;
use App\Models\Expense;
use App\Models\Farm;
use App\Models\Harvest;
use App\Models\Income;
use App\Models\User;
use Illuminate\Database\Seeder;

class FinanceSeeder extends Seeder
{
    public function run(): void
    {
        $farm = Farm::where('name', 'like', 'Ferme%')->first();
        $user = User::where('email', 'manager@a.test')->first();
        $campaign = Campaign::withoutGlobalScopes()->where('farm_id', $farm->id)->first();

        foreach ([['intrants', 450000, '2026-09-05'], ['main_oeuvre', 320000, '2026-09-20'], ['transport', 90000, '2026-10-08'], ['energie', 60000, '2026-10-25'], ['main_oeuvre', 280000, '2026-11-05']] as [$cat, $amount, $date]) {
            Expense::forceCreate(['farm_id' => $farm->id, 'campaign_id' => $campaign->id, 'category' => $cat, 'amount' => $amount, 'date' => $date, 'description' => ucfirst(str_replace('_', ' ', $cat))]);
        }

        foreach ([['Vente tomates marché Analakely', 700000, '2026-10-30'], ['Vente restaurants', 380000, '2026-11-10']] as [$source, $amount, $date]) {
            Income::forceCreate(['farm_id' => $farm->id, 'campaign_id' => $campaign->id, 'source' => $source, 'amount' => $amount, 'date' => $date]);
        }

        foreach ([['2026-10-15', 180], ['2026-10-30', 260], ['2026-11-08', 240]] as [$date, $qty]) {
            Harvest::forceCreate(['farm_id' => $farm->id, 'campaign_id' => $campaign->id, 'user_id' => $user->id, 'harvested_at' => $date, 'quantity' => $qty, 'unit' => 'kg', 'quality' => 'A']);
        }

        foreach ([['semis', '2026-09-02', 'Semis en pépinière'], ['fertilisation', '2026-09-20', 'Apport de NPK'], ['irrigation', '2026-10-10', 'Irrigation goutte à goutte'], ['recolte', '2026-10-15', 'Première récolte']] as [$type, $date, $desc]) {
            Activity::forceCreate(['farm_id' => $farm->id, 'campaign_id' => $campaign->id, 'user_id' => $user->id, 'type' => $type, 'date' => $date, 'description' => $desc, 'cost' => 0]);
        }
    }
}
