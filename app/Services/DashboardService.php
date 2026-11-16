<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Campaign;
use App\Models\Expense;
use App\Models\Harvest;
use App\Models\Income;
use App\Models\Intrant;
use App\Models\Plot;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    public function stats(int $farmId): array
    {
        return Cache::remember('dashboard.farm.' . $farmId, now()->addMinutes(10), function () {
            $expenses = (float) Expense::sum('amount');
            $incomes = (float) Income::sum('amount');
            $harvestTotal = (float) Harvest::sum('quantity');

            // Indicateur 1 : rendement (kg/ha) sur les parcelles ayant produit
            $plotIds = Campaign::whereHas('harvests')->pluck('plot_id');
            $area = (float) Plot::whereIn('id', $plotIds)->sum('area');

            // Récoltes des 6 derniers mois
            $byMonth = Harvest::all()->groupBy(fn ($h) => $h->harvested_at->format('Y-m'));
            $months = [];
            foreach (range(5, 0) as $i) {
                $d = now()->subMonths($i);
                $months[] = [
                    'label' => $d->locale('fr')->isoFormat('MMM'),
                    'qty' => (float) ($byMonth[$d->format('Y-m')] ?? collect())->sum('quantity'),
                ];
            }
            $max = max(1, max(array_column($months, 'qty')));
            foreach ($months as &$m) {
                $m['pct'] = (int) round($m['qty'] / $max * 100);
            }
            unset($m);

            $intrants = Intrant::orderBy('name')->get();

            return [
                'active_campaigns' => Campaign::where('status', 'en_cours')->count(),
                'plots' => Plot::count(),
                'expenses' => $expenses,
                'incomes' => $incomes,
                'margin' => $incomes - $expenses, // Marge simplifiée = Recettes − Dépenses
                'harvest_total' => $harvestTotal,
                'yield_per_ha' => $area > 0 ? round($harvestTotal / $area, 1) : 0,
                // Indicateur 2 : coût de production par kg récolté
                'cost_per_kg' => $harvestTotal > 0 ? round($expenses / $harvestTotal) : 0,
                'months' => $months,
                'stocks' => $intrants->map(fn ($i) => [
                    'name' => $i->name,
                    'quantity' => (float) $i->quantity,
                    'unit' => $i->unit,
                    'critical' => $i->isCritical(),
                    'pct' => (int) min(100, round($i->quantity / max($i->min_threshold * 3, 1) * 100)),
                ])->all(),
                'critical_count' => $intrants->filter->isCritical()->count(),
                'recent_activities' => Activity::with(['user', 'campaign'])
                    ->latest('date')->latest('id')->limit(5)->get()
                    ->map(fn ($a) => [
                        'type' => ucfirst($a->type),
                        'description' => $a->description,
                        'date' => $a->date->format('d/m/Y'),
                        'user' => $a->user?->name,
                        'campaign' => $a->campaign?->name,
                    ])->all(),
            ];
        });
    }
}
