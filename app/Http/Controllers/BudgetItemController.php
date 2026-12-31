<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBudgetItemRequest;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\WishlistGroup;
use App\Services\RecurringBudgetItemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class BudgetItemController extends Controller
{
    public function __construct(private readonly RecurringBudgetItemService $recurringService)
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function list(string $id)
    {
        Budget::where('user_id', Auth::id())->findOrFail($id);

        $budgetItems = BudgetItem::with('category')->where('budget_id', $id)->get();
        return response()->json($budgetItems);
    }

    /**
     * List the authenticated user's active repeating budget item templates.
     */
    public function recurringTemplates(Request $request)
    {
        $userId = Auth::id();
        $targetBudgetId = $request->query('budget_id');

        if ($targetBudgetId) {
            $budget = Budget::where('user_id', $userId)->findOrFail($targetBudgetId);
            return response()->json($this->recurringService->getTemplatesAnnotatedForBudget($budget, $userId));
        }

        $templates = $this->recurringService->getActiveTemplatesForUser($userId)->map(function (BudgetItem $item) {
            return [
                'id'                   => $item->id,
                'canonical_source_id'  => $item->recurring_source_id ?: $item->id,
                'item_name'            => $item->item_name,
                'amount'               => (float) $item->amount,
                'category_id'          => $item->category_id,
                'category'             => $item->category,
                'tag'                  => $item->tag,
                'recurrence_frequency' => $item->recurrence_frequency ?? 'every_budget',
                'recurrence_end_date'  => $item->recurrence_end_date?->format('Y-m-d'),
                'source_budget_name'   => $item->budget?->budget_name,
            ];
        })->values();

        return response()->json($templates);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBudgetItemRequest $request)
    {
        $data = $request->validated();

        $budgetItem = BudgetItem::create([
            'budget_id'            => $data['budget_id'],
            'item_name'            => $data['item_name'],
            'category_id'          => $data['category_id'],
            'sub_category_id'      => $data['sub_category_id'] ?? null,
            'amount'               => $data['amount'],
            'description'          => $data['description'] ?? null,
            'tag'                  => $data['tag'] ?? null,
            'is_recurring'         => $data['is_recurring'] ?? false,
            'recurrence_frequency' => $data['recurrence_frequency'] ?? null,
            'recurrence_end_date'  => $data['recurrence_end_date'] ?? null,
        ]);

        $budgetItem->load('category');

        return response()->json($budgetItem, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $budgetItem = BudgetItem::whereHas('budget', function ($query) {
            $query->where('user_id', Auth::id());
        })->findOrFail($id);

        return response()->json($budgetItem);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StoreBudgetItemRequest $request, string $id)
    {
        $budgetItem = BudgetItem::whereHas('budget', function ($query) {
            $query->where('user_id', Auth::id());
        })->findOrFail($id);

        $data = $request->validated();

        $budgetItem->update([
            'item_name'            => $data['item_name'],
            'category_id'          => $data['category_id'],
            'sub_category_id'      => $data['sub_category_id'] ?? null,
            'amount'               => $data['amount'],
            'description'          => $data['description'] ?? null,
            'tag'                  => $data['tag'] ?? null,
            'is_recurring'         => $data['is_recurring'] ?? false,
            'recurrence_frequency' => $data['recurrence_frequency'] ?? null,
            'recurrence_end_date'  => $data['recurrence_end_date'] ?? null,
        ]);

        return response()->json('Budget item updated successfully.');
    }

    /**
     * Toggle repeating flag on a single budget item without mutating historical snapshots.
     */
    public function toggleRecurring(Request $request, string $id)
    {
        $budgetItem = BudgetItem::whereHas('budget', function ($query) {
            $query->where('user_id', Auth::id());
        })->findOrFail($id);

        $nextState = $request->has('is_recurring')
            ? $request->boolean('is_recurring')
            : !$budgetItem->is_recurring;

        $budgetItem->update([
            'is_recurring'         => $nextState,
            'recurrence_frequency' => $nextState ? ($budgetItem->recurrence_frequency ?: 'every_budget') : null,
            'recurrence_end_date'  => $nextState ? $budgetItem->recurrence_end_date?->format('Y-m-d') : null,
        ]);

        return response()->json([
            'id'                   => $budgetItem->id,
            'is_recurring'         => (bool) $budgetItem->is_recurring,
            'recurrence_frequency' => $budgetItem->recurrence_frequency,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $budgetItem = BudgetItem::whereHas('budget', function ($query) {
            $query->where('user_id', Auth::id());
        })->findOrFail($id);

        if (Schema::hasColumn('wishlist_groups', 'budget_item_id')) {
            WishlistGroup::where('budget_item_id', $budgetItem->id)->update([
                'budget_id'      => null,
                'category_id'    => null,
                'budget_item_id' => null,
            ]);
        }

        $budgetItem->delete();

        return response()->json('Budget item deleted successfully.');
    }
}
