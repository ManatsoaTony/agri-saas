<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\StoreIncomeRequest;
use App\Models\Campaign;
use App\Models\Expense;
use App\Models\Income;
use App\Services\FinanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FinanceController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Expense::class);

        $campaignId = $request->query('campaign_id');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $expensesQuery = Expense::with('campaign')->where(function ($query) use ($campaignId, $dateFrom, $dateTo) {
            if ($campaignId) {
                $query->where('campaign_id', $campaignId);
            }
            if ($dateFrom) {
                $query->whereDate('date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('date', '<=', $dateTo);
            }
        });

        $incomesQuery = Income::with('campaign')->where(function ($query) use ($campaignId, $dateFrom, $dateTo) {
            if ($campaignId) {
                $query->where('campaign_id', $campaignId);
            }
            if ($dateFrom) {
                $query->whereDate('date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('date', '<=', $dateTo);
            }
        });

        $expenses = $expensesQuery->clone()->orderByDesc('date')->paginate(10, ['*'], 'expenses_page')->withQueryString();
        $incomes = $incomesQuery->clone()->orderByDesc('date')->paginate(10, ['*'], 'incomes_page')->withQueryString();

        return view('finance.index', [
            'expenses' => $expenses,
            'incomes' => $incomes,
            'campaigns' => Campaign::orderBy('name')->get(['id', 'name']),
            'expenseTotal' => (float) $expensesQuery->sum('amount'),
            'incomeTotal' => (float) $incomesQuery->sum('amount'),
            'filters' => [
                'campaign_id' => $campaignId ?? '',
                'date_from' => $dateFrom ?? '',
                'date_to' => $dateTo ?? '',
            ],
        ]);
    }

    public function storeExpense(StoreExpenseRequest $request, FinanceService $service)
    {
        $data = $request->validated();
        $campaign = isset($data['campaign_id']) ? Campaign::findOrFail($data['campaign_id']) : null;
        $data['campaign_id'] = $campaign?->id;

        $service->createExpense($data);

        return redirect()->route('finance.index')->with('status', 'Dépense enregistrée.');
    }

    public function storeIncome(StoreIncomeRequest $request, FinanceService $service)
    {
        $data = $request->validated();
        $campaign = isset($data['campaign_id']) ? Campaign::findOrFail($data['campaign_id']) : null;
        $data['campaign_id'] = $campaign?->id;

        $service->createIncome($data);

        return redirect()->route('finance.index')->with('status', 'Recette enregistrée.');
    }
}
