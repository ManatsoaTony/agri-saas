<?php

namespace App\Http\Requests;

use App\Models\Plot;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->farm_id !== null && $user->can('create', Plot::class);
    }

    public function rules(): array
    {
        $farmId = $this->user()?->farm_id;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('plots', 'code')->where('farm_id', $farmId)],
            'name' => ['required', 'string', 'max:120'],
            'area' => ['required', 'numeric', 'min:0.01'],
            'location' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:80'],
            'status' => ['required', 'in:disponible,occupee,maintenance'],
        ];
    }
}
