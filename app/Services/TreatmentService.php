<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Campaign;
use App\Models\Intrant;
use App\Models\Treatment;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class TreatmentService
{
    public function __construct(private StockService $stock)
    {
    }

    /** Applique un traitement : consomme le stock, calcule la date de récolte autorisée, trace l'activité. */
    public function apply(Campaign $campaign, Intrant $intrant, float $dose, string $appliedAt, User $user): Treatment
    {
        if ($intrant->category !== 'phytosanitaire') {
            throw new DomainException("Cet intrant n'est pas un produit phytosanitaire.");
        }

        return DB::transaction(function () use ($campaign, $intrant, $dose, $appliedAt, $user) {
            $this->stock->consume($intrant, $dose, $campaign, $user, 'consommation', 'Traitement phytosanitaire');

            $treatment = new Treatment([
                'campaign_id' => $campaign->id,
                'intrant_id' => $intrant->id,
                'user_id' => $user->id,
                'dose' => $dose,
                'applied_at' => $appliedAt,
                // délai avant récolte (DAR) propre au produit
                'safe_harvest_date' => Carbon::parse($appliedAt)->addDays($intrant->pre_harvest_days)->toDateString(),
            ]);
            $treatment->farm_id = $campaign->farm_id;
            $treatment->save();

            $activity = new Activity([
                'campaign_id' => $campaign->id,
                'user_id' => $user->id,
                'type' => 'traitement',
                'date' => $appliedAt,
                'description' => "Traitement {$intrant->name} ({$dose} {$intrant->unit})",
                'cost' => 0,
            ]);
            $activity->farm_id = $campaign->farm_id;
            $activity->save();

            return $treatment;
        });
    }
}
