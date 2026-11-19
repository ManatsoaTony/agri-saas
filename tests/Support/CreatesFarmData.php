<?php

namespace Tests\Support;

use App\Models\Campaign;
use App\Models\Crop;
use App\Models\Farm;
use App\Models\Intrant;
use App\Models\Plot;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait CreatesFarmData
{
    protected function makeFarm(string $name = 'Ferme Test'): Farm
    {
        return Farm::create(['name' => $name, 'location' => 'Antananarivo', 'type' => 'maraichage', 'area' => 5]);
    }

    protected function makeUser(Farm $farm, string $role = 'manager'): User
    {
        return User::forceCreate([
            'name' => ucfirst($role),
            'email' => $role . '.' . Str::lower(Str::random(6)) . '@test.dev',
            'role' => $role,
            'farm_id' => $farm->id,
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);
    }

    protected function makeCampaign(Farm $farm): Campaign
    {
        $plot = Plot::forceCreate(['farm_id' => $farm->id, 'code' => 'P-' . Str::random(4), 'name' => 'Planche test', 'area' => 1]);
        $crop = Crop::forceCreate(['farm_id' => $farm->id, 'name' => 'Tomate', 'unit' => 'kg']);

        return Campaign::forceCreate([
            'farm_id' => $farm->id, 'plot_id' => $plot->id, 'crop_id' => $crop->id,
            'name' => 'Campagne test', 'start_date' => '2026-09-01', 'expected_end_date' => '2026-12-15', 'status' => 'en_cours',
        ]);
    }

    protected function makeIntrant(Farm $farm, array $overrides = []): Intrant
    {
        return Intrant::forceCreate(array_merge([
            'farm_id' => $farm->id, 'name' => 'Intrant test', 'category' => 'engrais', 'unit' => 'kg',
            'quantity' => 10, 'min_threshold' => 2, 'pre_harvest_days' => 0,
        ], $overrides));
    }
}
