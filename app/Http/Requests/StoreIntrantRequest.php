<?php

namespace App\Http\Requests;

use App\Models\Intrant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;

class StoreIntrantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->farm_id !== null && $user->can('create', Intrant::class);
    }

    // Journalisation des tentatives d'acces interdit
    protected function failedAuthorization()
    {
        Log::warning('Acces interdit : creation d\'intrant', ['user_id' => $this->user()?->id, 'ip' => $this->ip()]);

        parent::failedAuthorization();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:semence,engrais,phytosanitaire,consommable'],
            'unit' => ['required', 'string', 'max:10'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'min_threshold' => ['required', 'numeric', 'min:0'],
            'pre_harvest_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ];
    }
}
