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
    private const CATEGORY_LABELS = [
        'intrants' => 'Intrants',
        'main_oeuvre' => "Main-d'œuvre",
        'transport' => 'Transport',
        'energie' => 'Énergie',
        'alimentation' => 'Alimentation',
        'traitements' => 'Traitements',
    ];

    private const STATUS_LABELS = ['en_cours' => 'En cours', 'terminee' => 'Terminée', 'annulee' => 'Annulée'];

    private const ACTIVITY_LABELS = [
        'semis' => 'Semis',
        'fertilisation' => 'Fertilisation',
        'irrigation' => 'Irrigation',
        'recolte' => 'Récolte',
        'traitement' => 'Traitement',
    ];

    public function stats(int $farmId): array
    {
        // Mis en cache 10 minutes ; invalidé à chaque écriture (voir BelongsToFarm)
        return Cache::remember('dashboard.farm.' . $farmId, now()->addMinutes(10), fn () => $this->compute());
    }

    private function compute(): array
    {
        $expenses = Expense::all();
        $incomes = Income::all();
        $harvests = Harvest::all();

        $expenseTotal = (float) $expenses->sum('amount');
        $incomeTotal = (float) $incomes->sum('amount');
        $harvestTotal = (float) $harvests->sum('quantity');

        // Indicateur 1 : rendement (kg/ha) sur les parcelles ayant produit
        $plotIds = Campaign::whereHas('harvests')->pluck('plot_id');
        $area = (float) Plot::whereIn('id', $plotIds)->sum('area');

        // Catégories de dépenses, de la plus importante à la plus faible
        $catKeys = $expenses->groupBy('category')
            ->map(fn ($rows) => (float) $rows->sum('amount'))
            ->sortDesc()
            ->keys()
            ->all();
        $catLabels = array_map(
            fn ($k) => self::CATEGORY_LABELS[$k] ?? ucfirst(str_replace('_', ' ', (string) $k)),
            $catKeys
        );

        // Séries mensuelles sur 12 mois
        $months = [];
        foreach (range(11, 0) as $i) {
            $d = now()->startOfMonth()->subMonths($i);
            $key = $d->format('Y-m');
            $inMonth = fn ($row, $field) => $row->{$field}->format('Y-m') === $key;

            $byCategory = [];
            foreach ($catKeys as $cat) {
                $byCategory[] = (float) $expenses
                    ->filter(fn ($e) => $inMonth($e, 'date') && $e->category === $cat)
                    ->sum('amount');
            }

            $months[] = [
                'label' => $d->locale('fr')->isoFormat('MMM'),
                'expenses' => (float) $expenses->filter(fn ($e) => $inMonth($e, 'date'))->sum('amount'),
                'incomes' => (float) $incomes->filter(fn ($e) => $inMonth($e, 'date'))->sum('amount'),
                'harvest' => (float) $harvests->filter(fn ($h) => $inMonth($h, 'harvested_at'))->sum('quantity'),
                'by_category' => $byCategory,
            ];
        }

        $intrants = Intrant::orderBy('name')->get();

        $campaigns = Campaign::with(['crop', 'plot'])
            ->withSum('expenses', 'amount')
            ->withSum('incomes', 'amount')
            ->withSum('harvests', 'quantity')
            ->orderByDesc('start_date')
            ->limit(8)
            ->get()
            ->map(function ($c) {
                $exp = (float) $c->expenses_sum_amount;
                $inc = (float) $c->incomes_sum_amount;

                return [
                    'name' => $c->name,
                    'crop' => $c->crop?->name,
                    'plot' => $c->plot?->name,
                    'status' => self::STATUS_LABELS[$c->status] ?? $c->status,
                    'status_key' => $c->status,
                    'expenses' => $exp,
                    'incomes' => $inc,
                    'harvest' => (float) $c->harvests_sum_quantity,
                    'margin' => $inc - $exp,
                ];
            })
            ->all();

        return [
            'generated_at' => now()->timezone('Indian/Antananarivo')->format('H:i'),
            'active_campaigns' => Campaign::where('status', 'en_cours')->count(),
            'plots' => Plot::count(),
            'expenses' => $expenseTotal,
            'incomes' => $incomeTotal,
            'margin' => $incomeTotal - $expenseTotal, // Marge simplifiée = Recettes − Dépenses
            'harvest_total' => $harvestTotal,
            'yield_per_ha' => $area > 0 ? round($harvestTotal / $area, 1) : 0,
            // Indicateur 2 : coût de production par kg récolté
            'cost_per_kg' => $harvestTotal > 0 ? round($expenseTotal / $harvestTotal) : 0,
            'months' => $months,
            'category_labels' => $catLabels,
            'campaigns' => $campaigns,
            'stocks' => $intrants->map(fn ($i) => [
                'name' => $i->name,
                'quantity' => (float) $i->quantity,
                'min' => (float) $i->min_threshold,
                'unit' => $i->unit,
                'critical' => $i->isCritical(),
                'pct' => (int) min(100, round($i->quantity / max($i->min_threshold * 3, 1) * 100)),
            ])->all(),
            'critical_count' => $intrants->filter(fn ($i) => $i->isCritical())->count(),
            'recent_activities' => Activity::with(['user', 'campaign'])
                ->latest('date')->latest('id')->limit(5)->get()
                ->map(fn ($a) => [
                    'type' => self::ACTIVITY_LABELS[$a->type] ?? ucfirst($a->type),
                    'description' => $a->description,
                    'date' => $a->date->format('d/m/Y'),
                    'user' => $a->user?->name,
                    'campaign' => $a->campaign?->name,
                ])->all(),
        ];
    }
}
