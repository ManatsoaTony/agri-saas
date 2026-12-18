<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreActivityRequest;
use App\Models\Activity;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Activity::class);

        $query = Activity::with(['campaign', 'user']);

        if ($search = $request->query('search')) {
            $query->where('description', 'like', '%'.$search.'%');
        }
        if (in_array($request->query('type'), ['semis', 'fertilisation', 'irrigation', 'recolte', 'traitement', 'preparation', 'entretien', 'nettoyage', 'pesée'], true)) {
            $query->where('type', $request->query('type'));
        }
        if ($campaignId = $request->query('campaign_id')) {
            $query->where('campaign_id', $campaignId);
        }
        if ($userId = $request->query('user_id')) {
            $query->where('user_id', $userId);
        }
        if ($dateFrom = $request->query('date_from')) {
            $query->whereDate('date', '>=', $dateFrom);
        }
        if ($dateTo = $request->query('date_to')) {
            $query->whereDate('date', '<=', $dateTo);
        }

        $sort = in_array($request->query('sort'), ['date', 'type', 'cost'], true) ? $request->query('sort') : 'date';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        return view('activities.index', [
            'activities' => $query->orderBy($sort, $dir)->paginate(15)->withQueryString(),
            'campaigns' => Campaign::orderBy('name')->get(['id', 'name']),
            'users' => User::where('farm_id', $request->user()->farm_id)->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $request->query('search', ''),
                'type' => $request->query('type', ''),
                'campaign_id' => $request->query('campaign_id', ''),
                'user_id' => $request->query('user_id', ''),
                'date_from' => $request->query('date_from', ''),
                'date_to' => $request->query('date_to', ''),
                'sort' => $sort,
                'dir' => $dir,
            ],
        ]);
    }

    public function store(StoreActivityRequest $request)
    {
        Gate::authorize('create', Activity::class);

        $campaign = Campaign::findOrFail($request->validated('campaign_id'));

        Activity::create([
            'campaign_id' => $campaign->id,
            'user_id' => $request->user()->id,
            'type' => $request->validated('type'),
            'date' => $request->validated('date'),
            'description' => $request->validated('description'),
            'cost' => $request->validated('cost'),
        ]);

        return redirect()->route('activities.index')->with('status', 'Activité technique enregistrée.');
    }
}
