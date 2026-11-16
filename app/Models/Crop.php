<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;

class Crop extends Model
{
    use BelongsToFarm;

    protected $guarded = ['id', 'farm_id'];

    public function campaigns() { return $this->hasMany(Campaign::class); }
}
