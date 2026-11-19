<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConsumeIntrantRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\Campaign;
use App\Models\Intrant;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;

class ConsumptionController extends Controller
{
    public function store(ConsumeIntrantRequest $request, Campaign $campaign, StockService $stock): JsonResponse
    {
        // Intrant et campagne sont filtres par exploitation (404 si autre exploitation)
        $intrant = Intrant::findOrFail($request->validated('intrant_id'));

        try {
            $movement = $stock->consume(
                $intrant,
                (float) $request->validated('quantity'),
                $campaign,
                $request->user(),
                'consommation',
                $request->validated('note'),
            );
        } catch (InsufficientStockException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new StockMovementResource($movement))->response()->setStatusCode(201);
    }
}
