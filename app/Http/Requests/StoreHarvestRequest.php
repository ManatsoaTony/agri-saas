<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHarvestRequest extends FormRequest
{
    protected $errorBag = 'harvest';

    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->farm_id !== null;
    }

    public function rules(): array
    {
        $min = $this->route('campaign')?->start_date?->toDateString();

        return [
            'quantity' => ['required', 'numeric', 'gt:0'],
            'harvested_at' => array_filter(['required', 'date', $min ? 'after_or_equal:' . $min : null]),
            'quality' => ['required', 'in:A,B,C'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.required' => 'Indiquez la quantité récoltée.',
            'quantity.numeric' => 'La quantité doit être un nombre.',
            'quantity.gt' => 'La quantité doit être supérieure à zéro.',
            'harvested_at.required' => 'Indiquez la date de récolte.',
            'harvested_at.after_or_equal' => 'La récolte ne peut pas précéder le début de la campagne.',
            'quality.in' => 'Choisissez une qualité A, B ou C.',
        ];
    }
}
