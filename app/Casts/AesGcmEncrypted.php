<?php

namespace App\Casts;

use App\Services\AesGcmEncryption;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class AesGcmEncrypted implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return app(AesGcmEncryption::class)->decrypt((string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        $value = (string) $value;
        $encryption = app(AesGcmEncryption::class);

        return $encryption->isEncrypted($value)
            ? $value
            : $encryption->encrypt($value);
    }
}
