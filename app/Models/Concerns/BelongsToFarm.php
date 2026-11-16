<?php

namespace App\Models\Concerns;

use App\Models\Farm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

trait BelongsToFarm
{
    protected static function bootBelongsToFarm(): void
    {
        // Toute requête d'un utilisateur connecté est limitée à SON exploitation.
        static::addGlobalScope('farm', function (Builder $builder) {
            if (Auth::check()) {
                $builder->where($builder->getModel()->getTable() . '.farm_id', Auth::user()->farm_id);
            }
        });

        // farm_id est posé automatiquement à la création (jamais depuis le formulaire).
        static::creating(function ($model) {
            if (empty($model->farm_id) && Auth::check()) {
                $model->farm_id = Auth::user()->farm_id;
            }
        });

        // Invalidation du cache du tableau de bord à chaque écriture sur les données de l'exploitation.
        static::saved(fn ($model) => Cache::forget('dashboard.farm.' . $model->farm_id));
        static::deleted(fn ($model) => Cache::forget('dashboard.farm.' . $model->farm_id));
    }

    public function farm()
    {
        return $this->belongsTo(Farm::class);
    }
}
