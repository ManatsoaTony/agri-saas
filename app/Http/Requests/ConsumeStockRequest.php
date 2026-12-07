<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConsumeStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->farm_id !== null;
    }

    public function rules(): array
    {
        return [
            'intrant_id' => ['required', 'integer'],
            'campaign_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'intrant_id.required' => "Choisissez un intrant.",
            'campaign_id.required' => "Choisissez une campagne.",
            'quantity.required' => "Indiquez la quantité consommée.",
            'quantity.numeric' => "La quantité doit être un nombre.",
            'quantity.gt' => "La quantité doit être supérieure à zéro.",
        ];
    }
}
