<?php

namespace App\Services;

use App\Models\Campaign;
use DomainException;

class CampaignService
{
    /** Règle métier : une seule campagne en cours par parcelle. */
    public function create(array $data): Campaign
    {
        $busy = Campaign::where('plot_id', $data['plot_id'])->where('status', 'en_cours')->exists();

        if ($busy) {
            throw new DomainException("Cette parcelle a déjà une campagne en cours. Terminez-la avant d'en créer une nouvelle.");
        }

        $campaign = new Campaign($data + ['status' => 'en_cours']);
        $campaign->save(); // farm_id est posé automatiquement (jamais depuis le formulaire)

        return $campaign;
    }
}
