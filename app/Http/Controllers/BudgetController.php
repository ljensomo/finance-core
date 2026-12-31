<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Services\RecurringBudgetItemService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BudgetController extends Controller
{
    public function __construct(private readonly RecurringBudgetItemService $recurringService)
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function list(Request $request)
    {
        $budgets = Budget::where('user_id', Auth::id())
            ->withSum('budgetItems as budget', 'amount')
            ->withSum(['transactions as actual' => function ($query) {
                $query->whereBetween('date', [DB::raw('budgets.start_date'), DB::raw('budgets.end_date')]);
                $query->where('type', 2);
            }], 'amount')
            ->orderBy('start_date', 'desc')
            ->get();

        return response()->json($budgets);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $budget = new Budget();
        $budget->user_id = Auth::id();
        $budget->budget_name = $request->input('budget_name');
        $budget->start_date = $request->input('start_date');
        $budget->end_date = $request->input('end_date');
        $budget->status = $request->has('status') ? (int) $request->input('status') : 1;
        $budget->save();

        $includeRecurring = $request->has('include_recurring_items')
            ? $request->boolean('include_recurring_items')
            : true;

        $cloned = $includeRecurring
            ? $this->recurringService->cloneEligibleForBudget($budget, Auth::id(), null, true)
            : collect();

        $budget->setAttribute('recurring_items_added', $cloned->count());

        return response()->json($budget, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $budget = Budget::where('user_id', Auth::id())->findOrFail($id);
        return response()->json($budget);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $budget = Budget::where('user_id', Auth::id())->findOrFail($id);
        $budget->budget_name = $request->input('budget_name');
        $budget->start_date = $request->input('start_date');
        $budget->end_date = $request->input('end_date');
        $budget->status = $request->input('status');
        $budget->save();

        return response()->json('Budget updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $budget = Budget::where('user_id', Auth::id())->findOrFail($id);
        $budget->delete();

        return response()->json('Budget deleted successfully.');
    }

    /**
     * Idempotently import repeating items into an existing budget.
     */
    public function importRecurringItems(Request $request, string $id)
    {
        $budget = Budget::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'template_ids'   => ['nullable', 'array'],
            'template_ids.*' => ['integer'],
        ]);

        $selectedIds = $validated['template_ids'] ?? null;
        $cloned = $this->recurringService->cloneEligibleForBudget(
            $budget,
            Auth::id(),
            $selectedIds,
            $selectedIds === null
        );

        $cloned->each->load('category');

        return response()->json([
            'added_count' => $cloned->count(),
            'items'       => $cloned->values(),
        ]);
    }

    public function getBudgetItemComparison($budgetId)
    {
        Budget::where('user_id', Auth::id())->findOrFail($budgetId);

        $budgetItems = BudgetItem::query()
            ->select(['id', 'budget_id', 'item_name', 'amount'])
            ->where('budget_id', $budgetId)
            ->withSum(['transactions as actual' => function ($query) {
                $query->where('type', 2);
            }], 'amount')
            ->get();

        return response()->json($budgetItems);
    }

    public function getActiveBudgets()
    {
        $budgets = Budget::where('user_id', Auth::id())
            ->where('status', 1)
            ->orderBy('start_date', 'desc')
            ->get();

        return response()->json($budgets);
    }

    /**
     * Get the total budget amount for last month.
     */
    public function getLastMonthTotalBudget()
    {
        $startOfLastMonth = Carbon::now()->subMonth()->startOfMonth()->toDateString();
        $endOfLastMonth = Carbon::now()->subMonth()->endOfMonth()->toDateString();

        $totalBudget = Budget::where('user_id', Auth::id())
            ->where(function ($query) use ($startOfLastMonth, $endOfLastMonth) {
                $query->whereBetween('start_date', [$startOfLastMonth, $endOfLastMonth])
                    ->orWhereBetween('end_date', [$startOfLastMonth, $endOfLastMonth]);
            })
            ->withSum('budgetItems as total_amount', 'amount')
            ->get()
            ->sum('total_amount');

        return response()->json([
            'total_budget' => (float) $totalBudget,
        ]);
    }
}
