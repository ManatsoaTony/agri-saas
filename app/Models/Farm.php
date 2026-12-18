<?php

namespace App\Models;

use App\Casts\AesGcmEncrypted;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Farm extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['manager_name' => AesGcmEncrypted::class];
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
