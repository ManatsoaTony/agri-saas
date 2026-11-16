<?php

namespace App\Services;

use App\Exceptions\HarvestTooEarlyException;
use App\Models\Campaign;
use App\Models\Harvest;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HarvestService
{
    /** Contrainte métier : interdit de récolter avant la fin du délai avant récolte d'un traitement. */
    public function record(Campaign $campaign, float $quantity, string $harvestedAt, User $user, string $unit = 'kg', string $quality = 'A'): Harvest
    {
        $blocking = Treatment::where('campaign_id', $campaign->id)
            ->whereDate('safe_harvest_date', '>', $harvestedAt)
            ->orderByDesc('safe_harvest_date')
            ->first();

        if ($blocking) {
            throw new HarvestTooEarlyException(
                'Récolte interdite avant le ' . $blocking->safe_harvest_date->format('d/m/Y') . ' (délai avant récolte du traitement du ' . $blocking->applied_at->format('d/m/Y') . ').'
            );
        }

        return DB::transaction(function () use ($campaign, $quantity, $harvestedAt, $user, $unit, $quality) {
            $h = new Harvest([
                'campaign_id' => $campaign->id,
                'user_id' => $user->id,
                'harvested_at' => $harvestedAt,
                'quantity' => $quantity,
                'unit' => $unit,
                'quality' => $quality,
            ]);
            $h->farm_id = $campaign->farm_id;
            $h->save();

            return $h;
        });
    }
}
