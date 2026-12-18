<?php

namespace App\Http\Requests;

use App\Models\Intrant;
use Illuminate\Foundation\Http\FormRequest;

class AdjustStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->farm_id !== null
            && $user->can('create', Intrant::class);
    }

    public function rules(): array
    {
        return [
            'intrant_id' => ['required', 'integer'],
            'type' => ['required', 'in:entree,sortie,ajustement'],
            'quantity' => ['required', 'numeric', 'not_in:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
