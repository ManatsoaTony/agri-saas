<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;

class Intrant extends Model
{
    use BelongsToFarm;

    protected $guarded = ['id', 'farm_id'];

    public function movements() { return ->hasMany(StockMovement::class); }
    public function isCritical(): bool { return ->quantity <= ->min_threshold; }
}
