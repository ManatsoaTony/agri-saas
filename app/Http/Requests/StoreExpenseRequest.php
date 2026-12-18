<?php

namespace App\Http\Requests;

use App\Models\Expense;
use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->farm_id !== null && $user->can('create', Expense::class);
    }

    public function rules(): array
    {
        return [
            'campaign_id' => ['nullable', 'integer'],
            'category' => ['required', 'in:intrants,main_oeuvre,transport,traitements,energie,alimentation,autre'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
