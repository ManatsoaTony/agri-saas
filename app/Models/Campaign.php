<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    use BelongsToFarm;

    protected $guarded = ['id', 'farm_id'];

    protected  = ['start_date' => 'date', 'expected_end_date' => 'date'];
    public function plot() { return ->belongsTo(Plot::class); }
    public function crop() { return ->belongsTo(Crop::class); }
    public function activities() { return ->hasMany(Activity::class); }
    public function stockMovements() { return ->hasMany(StockMovement::class); }
    public function treatments() { return ->hasMany(Treatment::class); }
    public function harvests() { return ->hasMany(Harvest::class); }
    public function expenses() { return ->hasMany(Expense::class); }
    public function incomes() { return ->hasMany(Income::class); }
}
