<?php

namespace Database\Seeders;

use App\Models\Farm;
use App\Models\Plot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $a = Farm::create(['name' => 'Ferme Maraîchère Ambohimanarina', 'location' => 'Antananarivo', 'type' => 'maraichage', 'area' => 12.5, 'manager_name' => 'Rakoto Jean']);
        $b = Farm::create(['name' => 'Jardins de Mahitsy', 'location' => 'Mahitsy', 'type' => 'maraichage', 'area' => 8, 'manager_name' => 'Rasoa Hanta']);

        $users = [
            ['Admin Ambohimanarina', 'admin@a.test', 'admin', $a],
            ['Rakoto Jean', 'manager@a.test', 'manager', $a],
            ['Tiana Agent', 'agent@a.test', 'agent', $a],
            ['Rasoa Hanta', 'manager@b.test', 'manager', $b],
        ];
        foreach ($users as [$name, $email, $role, $farm]) {
            User::forceCreate([
                'name' => $name, 'email' => $email, 'role' => $role, 'farm_id' => $farm->id,
                'email_verified_at' => now(), 'password' => Hash::make('password'),
            ]);
        }

        foreach ([[$a, 'A-01', 'Planche Tomates Nord', 1.2], [$a, 'A-02', 'Planche Carottes Sud', 0.8], [$b, 'B-01', 'Serre Concombres', 0.5]] as [$farm, $code, $name, $area]) {
            Plot::forceCreate(['farm_id' => $farm->id, 'code' => $code, 'name' => $name, 'area' => $area]);
        }
    }
}
