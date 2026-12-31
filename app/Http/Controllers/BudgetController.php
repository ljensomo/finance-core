<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Transaction;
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
        $userId = Auth::id();
        $budget = Budget::where('user_id', $userId)->findOrFail($budgetId);

        $rawItems = BudgetItem::query()
            ->select(['id', 'budget_id', 'item_name', 'amount'])
            ->where('budget_id', $budget->id)
            ->withSum(['transactions as actual' => function ($query) {
                $query->where('type', 2);
            }], 'amount')
            ->get();

        $overBudgetCount = 0;
        $onTrackCount = 0;
        $planningCount = 0;

        $items = $rawItems->map(function ($item) use (&$overBudgetCount, &$onTrackCount, &$planningCount) {
            $budgeted = round((float) $item->amount, 2);
            $actual = round((float) ($item->actual ?? 0), 2);
            $remaining = round($budgeted - $actual, 2);
            $usedPct = $budgeted > 0 ? round(($actual / $budgeted) * 100, 1) : ($actual > 0 ? 100.0 : 0.0);

            if ($actual > $budgeted) {
                $overBudgetCount++;
            } elseif ($budgeted == 0.0) {
                $planningCount++;
            } else {
                $onTrackCount++;
            }

            return [
                'id'        => $item->id,
                'budget_id' => $item->budget_id,
                'item_name' => $item->item_name,
                'amount'    => $budgeted,
                'actual'    => $actual,
                'remaining' => $remaining,
                'used_pct'  => $usedPct,
            ];
        })->values();

        $totalBudget = round((float) $items->sum('amount'), 2);
        $totalActual = round((float) $items->sum('actual'), 2);
        $remainingTotal = round($totalBudget - $totalActual, 2);
        $usedPctTotal = $totalBudget > 0 ? round(($totalActual / $totalBudget) * 100, 1) : ($totalActual > 0 ? 100.0 : 0.0);

        $prevBudget = null;
        if ($budget->start_date) {
            $prevBudget = Budget::where('user_id', $userId)
                ->where('id', '!=', $budget->id)
                ->where('start_date', '<', $budget->start_date->toDateString())
                ->orderByDesc('start_date')
                ->orderByDesc('id')
                ->first();
        }

        $prevTotalBudget = null;
        $prevTotalActual = null;
        if ($prevBudget) {
            $prevItemIds = BudgetItem::where('budget_id', $prevBudget->id)->pluck('id');
            $prevTotalBudget = round((float) BudgetItem::where('budget_id', $prevBudget->id)->sum('amount'), 2);
            $prevTotalActual = $prevItemIds->isNotEmpty()
                ? round((float) Transaction::where('user_id', $userId)
                    ->where('type', 2)
                    ->whereIn('budget_item_id', $prevItemIds)
                    ->sum('amount'), 2)
                : 0.0;
        }

        return response()->json([
            'budget' => [
                'id'                   => $budget->id,
                'budget_name'          => $budget->budget_name,
                'formatted_start_date' => $budget->formatted_start_date,
                'formatted_end_date'   => $budget->formatted_end_date,
                'status'               => (int) ($budget->status ?? 0),
            ],
            'items'   => $items,
            'summary' => [
                'total_budget'      => $totalBudget,
                'total_actual'      => $totalActual,
                'remaining'         => $remainingTotal,
                'used_pct'          => $usedPctTotal,
                'over_budget_count' => $overBudgetCount,
                'on_track_count'    => $onTrackCount,
                'planning_count'    => $planningCount,
                'prev_budget_name'  => $prevBudget?->budget_name,
                'prev_total_budget' => $prevTotalBudget,
                'prev_total_actual' => $prevTotalActual,
            ],
        ]);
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
