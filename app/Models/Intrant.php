<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Intrant extends Model
{
    use BelongsToFarm;
    use HasFactory;

    protected $guarded = ['id', 'farm_id'];

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isCritical(): bool
    {
        return $this->quantity <= $this->min_threshold;
    }
}
