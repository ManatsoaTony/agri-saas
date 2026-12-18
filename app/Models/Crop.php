<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Crop extends Model
{
    use BelongsToFarm;
    use HasFactory;

    protected $guarded = ['id', 'farm_id'];

    public function campaigns()
    {
        return $this->hasMany(Campaign::class);
    }
}
