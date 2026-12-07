<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Http\Requests\ConsumeStockRequest;
use App\Models\Campaign;
use App\Models\Intrant;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StockController extends Controller
{
    // Recherche, filtre, tri et pagination
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Intrant::class);

        $query = Intrant::query();

        if ($search = $request->query('search')) {
            $query->where('name', 'like', '%' . $search . '%');
        }
        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }
        if ($request->boolean('critical')) {
            $query->whereColumn('quantity', '<=', 'min_threshold');
        }

        $sort = in_array($request->query('sort'), ['name', 'quantity', 'category'], true) ? $request->query('sort') : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        return view('stocks.index', [
            'intrants' => $query->orderBy($sort, $dir)->paginate(10)->withQueryString(),
            'allIntrants' => Intrant::orderBy('name')->get(['id', 'name', 'unit', 'quantity']),
            'campaigns' => Campaign::where('status', 'en_cours')->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $request->query('search', ''),
                'category' => $request->query('category', ''),
                'critical' => $request->boolean('critical'),
                'sort' => $sort,
                'dir' => $dir,
            ],
        ]);
    }

    public function consume(ConsumeStockRequest $request, StockService $stock)
    {
        // Intrant et campagne sont filtrés par exploitation (404 si autre exploitation)
        $intrant = Intrant::findOrFail($request->validated('intrant_id'));
        $campaign = Campaign::findOrFail($request->validated('campaign_id'));
        $quantity = (float) $request->validated('quantity');

        try {
            $movement = $stock->consume($intrant, $quantity, $campaign, $request->user(), 'consommation', $request->validated('note'));
        } catch (InsufficientStockException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }

        return redirect()->route('stocks.index')
            ->with('status', "Consommation enregistrée : {$quantity} {$intrant->unit} de {$intrant->name}. Stock restant : " . (float) $movement->balance_after . " {$intrant->unit}.");
    }
}
