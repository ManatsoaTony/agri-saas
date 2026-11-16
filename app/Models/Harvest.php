<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;

class Harvest extends Model
{
    use BelongsToFarm;

    protected $guarded = ['id', 'farm_id'];

    protected $casts = ['harvested_at' => 'date'];

    public function campaign() { return $this->belongsTo(Campaign::class); }
    public function user() { return $this->belongsTo(User::class); }
}
