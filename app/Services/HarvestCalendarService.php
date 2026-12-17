<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Intrant;
use App\Models\Treatment;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Module personnel : calendrier de récolte sécurisée.
 * Calcule, pour une campagne, la première date de récolte autorisée, les périodes
 * d'interdiction, les conflits avec la fin prévue et les dates limites de traitement.
 */
class HarvestCalendarService
{
    public function forCampaign(Campaign $campaign, ?CarbonInterface $today = null): array
    {
        $today = Carbon::instance($today ?? now())->startOfDay();
        $start = $campaign->start_date->copy()->startOfDay();
        $end = $campaign->expected_end_date->copy()->startOfDay();

        $treatments = Treatment::where('campaign_id', $campaign->id)->with('intrant')->orderBy('applied_at')->get();

        $items = [];
        $latestSafe = null;
        foreach ($treatments as $t) {
            $applied = $t->applied_at->copy()->startOfDay();
            $safe = $t->safe_harvest_date->copy()->startOfDay();
            $items[] = [$t, $applied, $safe];
            if ($latestSafe === null || $safe->gt($latestSafe)) {
                $latestSafe = $safe;
            }
        }

        // Plage de la chronologie : couvre la campagne, les traitements et aujourd'hui
        $rangeStart = $start->copy();
        $rangeEnd = $end->copy();
        foreach ($items as [, $applied, $safe]) {
            if ($applied->lt($rangeStart)) { $rangeStart = $applied->copy(); }
            if ($safe->gt($rangeEnd)) { $rangeEnd = $safe->copy(); }
        }
        if ($today->gt($rangeEnd)) { $rangeEnd = $today->copy(); }
        if ($today->lt($rangeStart)) { $rangeStart = $today->copy(); }

        $span = max(1, $this->days($rangeStart, $rangeEnd));
        $pct = fn (int $d) => max(0, min(100, round($d / $span * 100, 1)));

        $rows = [];
        foreach ($items as [$t, $applied, $safe]) {
            $left = $pct($this->days($rangeStart, $applied));
            $right = $pct($this->days($rangeStart, $safe));
            $blocking = $safe->gt($today);

            $rows[] = [
                'product' => $t->intrant?->name ?? 'Produit supprimé',
                'dose' => (float) $t->dose,
                'unit' => $t->intrant?->unit,
                'applied_at' => $applied,
                'safe_date' => $safe,
                'dar' => $this->days($applied, $safe),
                'blocking' => $blocking,
                'days_left' => $blocking ? $this->days($today, $safe) : 0,
                'left_pct' => $left,
                'width_pct' => max(1.5, round($right - $left, 1)),
            ];
        }

        $blocked = $latestSafe !== null && $latestSafe->gt($today);

        // Planificateur : dernier jour de traitement pour pouvoir récolter à la fin prévue
        $deadlines = Intrant::where('farm_id', $campaign->farm_id)
            ->where('category', 'phytosanitaire')
            ->orderBy('name')
            ->get()
            ->map(function ($i) use ($end, $today) {
                $last = $end->copy()->subDays((int) $i->pre_harvest_days);

                return [
                    'product' => $i->name,
                    'dar' => (int) $i->pre_harvest_days,
                    'last_date' => $last,
                    'possible' => $last->gte($today),
                ];
            })
            ->all();

        return [
            'blocked' => $blocked,
            'available_from' => $blocked ? $latestSafe : $today,
            'days_left' => $blocked ? $this->days($today, $latestSafe) : 0,
            'conflict' => $latestSafe !== null && $latestSafe->gt($end),
            'treatments' => $rows,
            'deadlines' => $deadlines,
            'range_start' => $rangeStart,
            'range_end' => $rangeEnd,
            'today_pct' => $pct($this->days($rangeStart, $today)),
            'end_pct' => $pct($this->days($rangeStart, $end)),
        ];
    }

    private function days(CarbonInterface $from, CarbonInterface $to): int
    {
        return (int) round(($to->getTimestamp() - $from->getTimestamp()) / 86400);
    }
}
