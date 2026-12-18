<?php

namespace App\Http\Requests;

use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;

class StoreActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->farm_id !== null && $user->can('create', Activity::class);
    }

    public function rules(): array
    {
        return [
            'campaign_id' => ['required', 'integer'],
            'type' => ['required', 'in:semis,fertilisation,irrigation,recolte,traitement,preparation,entretien,nettoyage,pesée'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:255'],
            'cost' => ['required', 'numeric', 'min:0'],
        ];
    }
}
