<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;

class Treatment extends Model
{
    use BelongsToFarm;

    protected $guarded = ['id', 'farm_id'];

    protected  = ['applied_at' => 'date', 'safe_harvest_date' => 'date'];
    public function campaign() { return ->belongsTo(Campaign::class); }
    public function intrant() { return ->belongsTo(Intrant::class); }
    public function user() { return ->belongsTo(User::class); }
}
