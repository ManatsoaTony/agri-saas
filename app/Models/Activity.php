<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use BelongsToFarm;

    protected $guarded = ['id', 'farm_id'];

    protected  = ['date' => 'date'];
    public function campaign() { return ->belongsTo(Campaign::class); }
    public function user() { return ->belongsTo(User::class); }
}
