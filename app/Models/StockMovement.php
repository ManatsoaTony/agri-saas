<?php

namespace App\Models;

use App\Casts\AesGcmEncrypted;
use App\Models\Concerns\BelongsToFarm;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use BelongsToFarm;

    protected $guarded = ['id', 'farm_id'];

    protected function casts(): array
    {
        return ['note' => AesGcmEncrypted::class];
    }

    public function intrant()
    {
        return $this->belongsTo(Intrant::class);
    }

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
