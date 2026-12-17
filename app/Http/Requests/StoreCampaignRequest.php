<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class StoreCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->farm_id !== null && $user->can('create', Campaign::class);
    }

    protected function failedAuthorization()
    {
        Log::warning('Acces interdit : creation de campagne', ['user_id' => $this->user()?->id, 'ip' => $this->ip()]);

        parent::failedAuthorization();
    }

    public function rules(): array
    {
        $farmId = $this->user()->farm_id;

        return [
            'name' => ['required', 'string', 'max:120'],
            // La règle exists contrôle l'exploitation : pas de parcelle ni de culture d'un autre
            'plot_id' => ['required', 'integer', Rule::exists('plots', 'id')->where('farm_id', $farmId)],
            'crop_id' => ['required', 'integer', Rule::exists('crops', 'id')->where('farm_id', $farmId)],
            'start_date' => ['required', 'date'],
            'expected_end_date' => ['required', 'date', 'after:start_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Donnez un nom à la campagne.',
            'plot_id.required' => 'Choisissez une parcelle.',
            'plot_id.exists' => "Cette parcelle n'existe pas dans votre exploitation.",
            'crop_id.required' => 'Choisissez une culture.',
            'crop_id.exists' => "Cette culture n'existe pas dans votre exploitation.",
            'start_date.required' => 'Indiquez la date de début.',
            'expected_end_date.required' => 'Indiquez la date de fin prévue.',
            'expected_end_date.after' => 'La date de fin prévue doit être postérieure à la date de début.',
        ];
    }
}
