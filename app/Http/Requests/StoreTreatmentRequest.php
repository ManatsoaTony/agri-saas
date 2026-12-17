<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTreatmentRequest extends FormRequest
{
    protected $errorBag = 'treatment';

    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->farm_id !== null;
    }

    public function rules(): array
    {
        $farmId = $this->user()->farm_id;

        return [
            'intrant_id' => ['required', 'integer', Rule::exists('intrants', 'id')->where('farm_id', $farmId)->where('category', 'phytosanitaire')],
            'dose' => ['required', 'numeric', 'gt:0'],
            'applied_at' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'intrant_id.required' => 'Choisissez un produit phytosanitaire.',
            'intrant_id.exists' => "Ce produit n'est pas un phytosanitaire de votre exploitation.",
            'dose.required' => 'Indiquez la dose appliquée.',
            'dose.numeric' => 'La dose doit être un nombre.',
            'dose.gt' => 'La dose doit être supérieure à zéro.',
            'applied_at.required' => "Indiquez la date d'application.",
            'applied_at.before_or_equal' => "La date d'application ne peut pas être dans le futur.",
        ];
    }
}
