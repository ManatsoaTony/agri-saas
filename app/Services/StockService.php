<?php

namespace App\Services;

use App\Events\StockCritical;
use App\Exceptions\InsufficientStockException;
use App\Models\Campaign;
use App\Models\Intrant;
use App\Models\StockMovement;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class StockService
{
    /** Entrée en stock (achat, stock initial, ajustement positif). */
    public function addStock(Intrant $intrant, float $qty, User $user, string $type = 'entree', ?string $note = null): StockMovement
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('La quantité doit être positive.');
        }

        return DB::transaction(function () use ($intrant, $qty, $user, $type, $note) {
            $locked = Intrant::lockForUpdate()->findOrFail($intrant->id);
            $locked->quantity = (float) $locked->quantity + $qty;
            $locked->save();

            return $this->log($locked, null, $user, $type, $qty, $note);
        });
    }

    /**
     * Sortie / consommation d'un intrant pour une campagne.
     * Transaction + verrou de ligne : le stock ne peut jamais devenir négatif,
     * même si deux utilisateurs consomment en même temps.
     */
    public function adjust(Intrant $intrant, float $quantity, string $type, User $user, ?string $note = null): StockMovement
    {
        $movement = DB::transaction(function () use ($intrant, $quantity, $type, $user, $note) {
            $locked = Intrant::lockForUpdate()->findOrFail($intrant->id);

            $signedQuantity = match ($type) {
                'entree' => abs($quantity),
                'sortie' => -abs($quantity),
                'ajustement' => $quantity,
            };

            $newQuantity = (float) $locked->quantity + $signedQuantity;
            if ($newQuantity < 0) {
                Log::warning('Stock insuffisant lors d\'un ajustement', ['intrant' => $locked->name, 'demande' => abs($signedQuantity), 'dispo' => $locked->quantity]);
                throw new InsufficientStockException("Stock insuffisant pour {$locked->name} : {$locked->quantity} {$locked->unit} disponible.");
            }

            $locked->quantity = $newQuantity;
            $locked->save();

            return $this->log($locked, null, $user, $type, $signedQuantity, $note);
        });

        DB::afterCommit(function () use ($intrant) {
            $fresh = Intrant::withoutGlobalScopes()->find($intrant->id);
            if ($fresh && $fresh->isCritical()) {
                StockCritical::dispatch($fresh);
            }
        });

        return $movement;
    }

    public function consume(Intrant $intrant, float $qty, Campaign $campaign, User $user, string $type = 'consommation', ?string $note = null): StockMovement
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('La quantité doit être positive.');
        }
        if ($campaign->farm_id !== $intrant->farm_id) {
            throw new DomainException("Cette campagne n'appartient pas à la même exploitation que l'intrant.");
        }

        $movement = DB::transaction(function () use ($intrant, $qty, $campaign, $user, $type, $note) {
            // 1. Verrou : une 2e transaction attend ici que la 1re soit terminée
            $locked = Intrant::lockForUpdate()->findOrFail($intrant->id);

            // 2. Contrôle sur la valeur À JOUR (relue après le verrou)
            if ((float) $locked->quantity < $qty) {
                Log::warning('Stock insuffisant', ['intrant' => $locked->name, 'demande' => $qty, 'dispo' => $locked->quantity, 'user' => $user->id]);
                throw new InsufficientStockException("Stock insuffisant pour {$locked->name} : {$locked->quantity} {$locked->unit} disponible, {$qty} demandé.");
            }

            // 3. Diminution du stock + 4. mouvement tracé, dans la même transaction
            $locked->quantity = (float) $locked->quantity - $qty;
            $locked->save();

            return $this->log($locked, $campaign, $user, $type, -$qty, $note);
        });

        // L'événement part seulement après le commit de la transaction (même si elle est imbriquée)
        DB::afterCommit(function () use ($intrant) {
            $fresh = Intrant::withoutGlobalScopes()->find($intrant->id);
            if ($fresh && $fresh->isCritical()) {
                StockCritical::dispatch($fresh);
            }
        });

        return $movement;
    }

    private function log(Intrant $intrant, ?Campaign $campaign, User $user, string $type, float $signedQty, ?string $note): StockMovement
    {
        $m = new StockMovement([
            'intrant_id' => $intrant->id,
            'campaign_id' => $campaign?->id,
            'user_id' => $user->id,
            'type' => $type,
            'quantity' => $signedQty,
            'balance_after' => $intrant->quantity,
            'note' => $note,
        ]);
        $m->farm_id = $intrant->farm_id; // farm_id jamais pris du formulaire
        $m->save();

        return $m;
    }
}
