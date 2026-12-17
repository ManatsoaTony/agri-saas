<?php

namespace App\Http\Controllers;

use App\Exceptions\HarvestTooEarlyException;
use App\Http\Requests\StoreCampaignRequest;
use App\Http\Requests\StoreHarvestRequest;
use App\Http\Requests\StoreTreatmentRequest;
use App\Models\Campaign;
use App\Models\Crop;
use App\Models\Harvest;
use App\Models\Intrant;
use App\Models\Plot;
use App\Models\Treatment;
use App\Services\CampaignService;
use App\Services\HarvestCalendarService;
use App\Services\HarvestService;
use App\Services\TreatmentService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class CampaignController extends Controller
{
    public function index(Request $request, HarvestCalendarService $calendar)
    {
        Gate::authorize('viewAny', Campaign::class);

        $query = Campaign::with(['plot', 'crop']);

        if ($search = $request->query('search')) {
            $query->where('name', 'like', '%' . $search . '%');
        }
        if (in_array($request->query('status'), ['en_cours', 'terminee', 'annulee'], true)) {
            $query->where('status', $request->query('status'));
        }

        $campaigns = $query->orderByDesc('start_date')->paginate(10)->withQueryString();
        $rows = $campaigns->getCollection()->map(fn ($c) => ['campaign' => $c, 'calendar' => $calendar->forCampaign($c)]);

        return view('campaigns.index', [
            'campaigns' => $campaigns,
            'rows' => $rows,
            'plots' => Plot::orderBy('code')->get(),
            'crops' => Crop::orderBy('name')->get(),
            'busyPlotIds' => Campaign::where('status', 'en_cours')->pluck('plot_id')->all(),
            'filters' => ['search' => $request->query('search', ''), 'status' => $request->query('status', '')],
        ]);
    }

    public function show(Campaign $campaign, HarvestCalendarService $calendar)
    {
        Gate::authorize('view', $campaign);
        $campaign->load(['plot', 'crop']);

        return view('campaigns.show', [
            'campaign' => $campaign,
            'calendar' => $calendar->forCampaign($campaign),
            'treatments' => Treatment::where('campaign_id', $campaign->id)->with(['intrant', 'user'])->orderByDesc('applied_at')->get(),
            'harvests' => Harvest::where('campaign_id', $campaign->id)->with('user')->orderByDesc('harvested_at')->get(),
            'products' => Intrant::where('category', 'phytosanitaire')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreCampaignRequest $request, CampaignService $service)
    {
        try {
            $campaign = $service->create($request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['plot_id' => $e->getMessage()]);
        }

        return redirect()->route('campaigns.show', $campaign)->with('status', "Campagne « {$campaign->name} » créée.");
    }

    public function storeTreatment(StoreTreatmentRequest $request, Campaign $campaign, TreatmentService $service)
    {
        if ($campaign->status !== 'en_cours') {
            return back()->withErrors(['intrant_id' => "Cette campagne n'est plus en cours."], 'treatment');
        }

        $intrant = Intrant::findOrFail($request->validated('intrant_id'));

        try {
            $treatment = $service->apply($campaign, $intrant, (float) $request->validated('dose'), $request->validated('applied_at'), $request->user());
        } catch (DomainException $e) { // inclut InsufficientStockException
            return back()->withInput()->withErrors(['dose' => $e->getMessage()], 'treatment');
        }

        return redirect()->route('campaigns.show', $campaign)
            ->with('status', 'Traitement enregistré. Récolte autorisée à partir du ' . $treatment->safe_harvest_date->format('d/m/Y') . '.');
    }

    public function storeHarvest(StoreHarvestRequest $request, Campaign $campaign, HarvestService $service)
    {
        if ($campaign->status !== 'en_cours') {
            return back()->withErrors(['harvested_at' => "Cette campagne n'est plus en cours."], 'harvest');
        }

        try {
            $service->record(
                $campaign,
                (float) $request->validated('quantity'),
                $request->validated('harvested_at'),
                $request->user(),
                $campaign->crop?->unit ?? 'kg',
                $request->validated('quality'),
            );
        } catch (HarvestTooEarlyException $e) {
            Log::warning('Recolte refusee : delai avant recolte', ['campaign_id' => $campaign->id, 'user_id' => $request->user()->id]);

            return back()->withInput()->withErrors(['harvested_at' => $e->getMessage()], 'harvest');
        }

        return redirect()->route('campaigns.show', $campaign)->with('status', 'Récolte enregistrée.');
    }
}
