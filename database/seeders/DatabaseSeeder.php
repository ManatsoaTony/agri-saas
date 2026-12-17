<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Crop;
use App\Models\Farm;
use App\Models\Intrant;
use App\Models\Plot;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $a = Farm::create(['name' => 'Ferme Maraîchère Ambohimanarina', 'location' => 'Antananarivo', 'type' => 'maraichage', 'area' => 12.5, 'manager_name' => 'Rakoto Jean']);
        $b = Farm::create(['name' => 'Jardins de Mahitsy', 'location' => 'Mahitsy', 'type' => 'maraichage', 'area' => 8, 'manager_name' => 'Rasoa Hanta']);

        $users = [];
        foreach ([
            ['Admin Ambohimanarina', 'admin@a.test', 'admin', $a],
            ['Rakoto Jean', 'manager@a.test', 'manager', $a],
            ['Tiana Agent', 'agent@a.test', 'agent', $a],
            ['Rasoa Hanta', 'manager@b.test', 'manager', $b],
        ] as [$name, $email, $role, $farm]) {
            $users[$email] = User::forceCreate([
                'name' => $name, 'email' => $email, 'role' => $role, 'farm_id' => $farm->id,
                'email_verified_at' => now(), 'password' => Hash::make('password'),
            ]);
        }

        $plots = [];
        foreach ([[$a, 'A-01', 'Planche Tomates Nord', 1.2], [$a, 'A-02', 'Planche Carottes Sud', 0.8], [$b, 'B-01', 'Serre Concombres', 0.5]] as [$farm, $code, $name, $area]) {
            $plots[$code] = Plot::forceCreate(['farm_id' => $farm->id, 'code' => $code, 'name' => $name, 'area' => $area]);
        }

        $tomate = Crop::forceCreate(['farm_id' => $a->id, 'name' => 'Tomate', 'unit' => 'kg']);
        Crop::forceCreate(['farm_id' => $a->id, 'name' => 'Carotte', 'unit' => 'kg']);
        $concombre = Crop::forceCreate(['farm_id' => $b->id, 'name' => 'Concombre', 'unit' => 'kg']);

        Campaign::forceCreate([
            'farm_id' => $a->id, 'plot_id' => $plots['A-01']->id, 'crop_id' => $tomate->id,
            'name' => 'Tomate septembre-décembre 2026', 'start_date' => '2026-09-01', 'expected_end_date' => '2026-12-15', 'status' => 'en_cours',
        ]);
        Campaign::forceCreate([
            'farm_id' => $b->id, 'plot_id' => $plots['B-01']->id, 'crop_id' => $concombre->id,
            'name' => 'Concombre octobre-janvier', 'start_date' => '2026-10-01', 'expected_end_date' => '2027-01-20', 'status' => 'en_cours',
        ]);

        foreach ([
            ['NPK 15-15-15', 'engrais', 'kg', 50, 10, 0],
            ['Deltaméthrine 25 EC', 'phytosanitaire', 'L', 6, 5, 7],
            ['Mancozèbe 80 WP', 'phytosanitaire', 'kg', 12, 4, 14],
            ['Semences tomate Roma', 'semence', 'kg', 2, 0.5, 0],
        ] as [$name, $cat, $unit, $qty, $min, $dar]) {
            $i = Intrant::forceCreate(['farm_id' => $a->id, 'name' => $name, 'category' => $cat, 'unit' => $unit, 'quantity' => $qty, 'min_threshold' => $min, 'pre_harvest_days' => $dar]);
            StockMovement::forceCreate(['farm_id' => $a->id, 'intrant_id' => $i->id, 'user_id' => $users['manager@a.test']->id, 'type' => 'initial', 'quantity' => $qty, 'balance_after' => $qty, 'note' => 'Stock initial']);
        }

        $this->call(FinanceSeeder::class);
        $this->call(HistorySeeder::class);
    }
}
