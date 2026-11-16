<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;

class Treatment extends Model
{
    use BelongsToFarm;

    protected $guarded = ['id', 'farm_id'];

    protected $casts = ['applied_at' => 'date', 'safe_harvest_date' => 'date'];

    public function campaign() { return $this->belongsTo(Campaign::class); }
    public function intrant() { return $this->belongsTo(Intrant::class); }
    public function user() { return $this->belongsTo(User::class); }
}
