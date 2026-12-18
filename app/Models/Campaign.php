<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    use BelongsToFarm;
    use HasFactory;

    protected $guarded = ['id', 'farm_id'];

    protected $casts = ['start_date' => 'date', 'expected_end_date' => 'date'];

    public function plot()
    {
        return $this->belongsTo(Plot::class);
    }

    public function crop()
    {
        return $this->belongsTo(Crop::class);
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function treatments()
    {
        return $this->hasMany(Treatment::class);
    }

    public function harvests()
    {
        return $this->hasMany(Harvest::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function incomes()
    {
        return $this->hasMany(Income::class);
    }
}
