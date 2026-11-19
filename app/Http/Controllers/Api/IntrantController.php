<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIntrantRequest;
use App\Http\Resources\IntrantResource;
use App\Models\Intrant;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class IntrantController extends Controller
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

        $sort = in_array($request->query('sort'), ['name', 'quantity', 'category'], true) ? $request->query('sort') : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        return IntrantResource::collection($query->orderBy($sort, $dir)->paginate(15)->withQueryString());
    }

    public function show(Intrant $intrant): IntrantResource
    {
        Gate::authorize('view', $intrant);

        return new IntrantResource($intrant);
    }

    public function store(StoreIntrantRequest $request, StockService $stock): JsonResponse
    {
        $data = $request->validated();
        $initialQty = (float) ($data['quantity'] ?? 0);
        unset($data['quantity']);

        $intrant = DB::transaction(function () use ($data, $initialQty, $request, $stock) {
            $intrant = Intrant::create($data + ['quantity' => 0]);

            if ($initialQty > 0) {
                $stock->addStock($intrant, $initialQty, $request->user(), 'initial', 'Stock initial');
            }

            return $intrant->refresh();
        });

        return (new IntrantResource($intrant))->response()->setStatusCode(201);
    }
}
