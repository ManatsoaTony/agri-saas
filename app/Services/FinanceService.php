<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Income;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    public function createExpense(array $data): Expense
    {
        return DB::transaction(fn () => Expense::create($data));
    }

    public function createIncome(array $data): Income
    {
        return DB::transaction(fn () => Income::create($data));
    }
}
