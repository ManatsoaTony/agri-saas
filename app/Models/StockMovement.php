<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use BelongsToFarm;

    protected $guarded = ['id', 'farm_id'];

    public function intrant() { return $this->belongsTo(Intrant::class); }
    public function campaign() { return $this->belongsTo(Campaign::class); }
    public function user() { return $this->belongsTo(User::class); }
}
