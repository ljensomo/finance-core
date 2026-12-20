<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWishlistRequest;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Wishlist;
use App\Models\WishlistGroup;
use App\Models\WishlistSaving;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class WishlistController extends Controller
{
    private function wishlistRelations(): array
    {
        $relations = ['categoryModel'];

        if (Schema::hasColumn('wishlist_groups', 'budget_id')) {
            $relations[] = 'group.budget:id,budget_name,status';
            $relations[] = 'group.category:id,name,color,icon';
        } else {
            $relations[] = 'group';
        }

        if (Schema::hasTable('wishlist_savings')) {
            $relations[] = 'savings';
        }

        return $relations;
    }

    private function syncTaggedGroups(array $groupIds, int $userId): void
    {
        if (! Schema::hasColumn('wishlist_groups', 'budget_id')) {
            return;
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $groupIds))));
        if (empty($ids)) {
            return;
        }

        $groups = WishlistGroup::whereIn('id', $ids)
            ->whereNotNull('budget_id')
            ->get();

        foreach ($groups as $group) {
            $group->syncBudgetItem($userId);
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function list(Request $request)
    {
        $wishlists = Wishlist::with($this->wishlistRelations())
            ->where('user_id', Auth::id())
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [Wishlist::STATUS_DONE])
            ->orderBy('priority')
            ->orderByDesc('id')
            ->get();

        return response()->json($wishlists);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreWishlistRequest $request)
    {
        $data = $request->validated();
        $isDone = (int) $data['status'] === Wishlist::STATUS_DONE;
        $initialSaved = $isDone ? (float) ($data['actual_cost'] ?? 0) : (float) ($data['saved_amount'] ?? 0);

        $wishlist = DB::transaction(function () use ($data, $isDone, $initialSaved) {
            $created = Wishlist::create([
                ...$data,
                'user_id'      => Auth::id(),
                'saved_amount' => $initialSaved,
                'actual_cost'  => $isDone ? $data['actual_cost'] : null,
                'end_date'     => (int) $data['type'] === Wishlist::TYPE_TRAVEL ? ($data['end_date'] ?? null) : null,
                'completed_at' => $isDone ? ($data['completed_at'] ?? now()->toDateString()) : null,
            ]);

            if (! $isDone && $initialSaved > 0 && Schema::hasTable('wishlist_savings')) {
                WishlistSaving::create([
                    'wishlist_id' => $created->id,
                    'user_id'     => Auth::id(),
                    'amount'      => $initialSaved,
                    'remarks'     => 'Initial savings',
                ]);
            }

            if ($created->wishlist_group_id) {
                $this->syncTaggedGroups([$created->wishlist_group_id], Auth::id());
            }

            return $created;
        });

        $wishlist->load($this->wishlistRelations());

        return response()->json([
            'message' => 'Wishlist item added successfully.',
            'data'    => $wishlist,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $wishlist = Wishlist::with($this->wishlistRelations())
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        return response()->json($wishlist);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StoreWishlistRequest $request, string $id)
    {
        $wishlist = Wishlist::where('user_id', Auth::id())->findOrFail($id);
        $oldGroupId = $wishlist->wishlist_group_id;
        $data = $request->validated();
        unset($data['saved_amount']);

        $isDone = (int) $data['status'] === Wishlist::STATUS_DONE;
        $isTravel = (int) $data['type'] === Wishlist::TYPE_TRAVEL;

        DB::transaction(function () use ($wishlist, $data, $isDone, $isTravel, $oldGroupId) {
            $wishlist->update([
                ...$data,
                'saved_amount' => $isDone ? ($data['actual_cost'] ?? $wishlist->saved_amount ?? 0) : ($wishlist->saved_amount ?? 0),
                'actual_cost'  => $isDone ? $data['actual_cost'] : null,
                'end_date'     => $isTravel ? ($data['end_date'] ?? null) : null,
                'completed_at' => $isDone ? ($data['completed_at'] ?? $wishlist->completed_at ?? now()->toDateString()) : null,
            ]);

            $this->syncTaggedGroups([$oldGroupId, $wishlist->wishlist_group_id], Auth::id());
        });

        $wishlist->load($this->wishlistRelations());

        return response()->json([
            'message' => 'Wishlist updated successfully.',
            'data'    => $wishlist,
        ]);
    }

    /**
     * List savings history entries for a wishlist item.
     */
    public function savingsHistory(string $id)
    {
        $wishlist = Wishlist::where('user_id', Auth::id())->findOrFail($id);

        if (! Schema::hasTable('wishlist_savings')) {
            return response()->json([]);
        }

        $entries = $wishlist->savings()->get();

        return response()->json($entries);
    }

    /**
     * Add savings toward an active wishlist item and record history.
     */
    public function addSavings(Request $request, string $id)
    {
        $wishlist = Wishlist::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'amount'  => ['required', 'numeric', 'min:0.01'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($wishlist, $validated) {
            if (Schema::hasTable('wishlist_savings')) {
                $remarks = trim((string) ($validated['remarks'] ?? ''));

                WishlistSaving::create([
                    'wishlist_id' => $wishlist->id,
                    'user_id'     => Auth::id(),
                    'amount'      => $validated['amount'],
                    'remarks'     => $remarks !== '' ? $remarks : null,
                ]);
            }

            $newSaved = (float) $wishlist->saved_amount + (float) $validated['amount'];
            $wishlist->saved_amount = $newSaved;

            if (
                (int) $wishlist->status === Wishlist::STATUS_SAVING
                && (float) $wishlist->estimated_cost > 0
                && $newSaved >= (float) $wishlist->estimated_cost
            ) {
                $wishlist->status = Wishlist::STATUS_READY;
            }

            $wishlist->save();
        });

        $wishlist->load($this->wishlistRelations());

        return response()->json([
            'message' => 'Savings updated successfully.',
            'data'    => $wishlist,
        ]);
    }

    /**
     * Delete a savings history entry and adjust the wishlist saved total.
     */
    public function deleteSaving(string $id, string $savingId)
    {
        $wishlist = Wishlist::where('user_id', Auth::id())->findOrFail($id);

        if (! Schema::hasTable('wishlist_savings')) {
            return response()->json(['message' => 'Savings history table is not available.'], 422);
        }

        $saving = WishlistSaving::where('wishlist_id', $wishlist->id)
            ->where('user_id', Auth::id())
            ->findOrFail($savingId);

        DB::transaction(function () use ($wishlist, $saving) {
            $newSaved = max(0, (float) $wishlist->saved_amount - (float) $saving->amount);
            $saving->delete();

            $wishlist->saved_amount = $newSaved;

            if (
                (int) $wishlist->status === Wishlist::STATUS_READY
                && (float) $wishlist->estimated_cost > 0
                && $newSaved < (float) $wishlist->estimated_cost
            ) {
                $wishlist->status = Wishlist::STATUS_SAVING;
            }

            $wishlist->save();
        });

        $wishlist->load($this->wishlistRelations());

        return response()->json([
            'message' => 'Savings entry removed.',
            'data'    => $wishlist,
        ]);
    }

    /**
     * Mark a wishlist item as completed with actual cost and date,
     * and record an expense transaction.
     */
    public function complete(Request $request, string $id)
    {
        $userId = Auth::id();
        $wishlist = Wishlist::with('group')->where('user_id', $userId)->findOrFail($id);

        $validated = $request->validate([
            'actual_cost'  => ['required', 'numeric', 'min:0'],
            'completed_at' => ['nullable', 'date'],
            'category_id'  => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $userId),
            ],
            'budget_id'    => [
                'nullable',
                'integer',
                Rule::exists('budgets', 'id')->where('user_id', $userId),
            ],
        ], [
            'actual_cost.required' => 'Please enter the actual cost.',
            'actual_cost.min'      => 'Actual cost cannot be negative.',
        ]);

        DB::transaction(function () use ($wishlist, $validated, $userId) {
            $actualCost = (float) $validated['actual_cost'];
            $completedAt = $validated['completed_at'] ?? now()->toDateString();
            $expenseId = $wishlist->expense_id;

            if ($actualCost > 0) {
                $group = $wishlist->group;
                $budgetId = array_key_exists('budget_id', $validated)
                    ? $validated['budget_id']
                    : $group?->budget_id;
                $budgetItemId = ($group && $budgetId && (int) $group->budget_id === (int) $budgetId)
                    ? $group->budget_item_id
                    : null;

                $categoryId = array_key_exists('category_id', $validated)
                    ? $validated['category_id']
                    : ($group?->category_id
                        ?? Category::where('user_id', $userId)
                            ->orderByRaw('CASE WHEN type = 2 THEN 0 ELSE 1 END')
                            ->orderBy('id')
                            ->value('id'));

                $transactionData = [
                    'user_id'        => $userId,
                    'type'           => 2, // Expense
                    'amount'         => $actualCost,
                    'date'           => $completedAt,
                    'description'    => $wishlist->item,
                    'category_id'    => $categoryId,
                    'budget_id'      => $budgetId,
                    'budget_item_id' => $budgetItemId,
                ];

                $existingExpense = $expenseId
                    ? Transaction::where('user_id', $userId)->find($expenseId)
                    : null;

                if ($existingExpense) {
                    $existingExpense->update($transactionData);
                    $expenseId = $existingExpense->id;
                } else {
                    $expense = Transaction::create($transactionData);
                    $expenseId = $expense->id;
                }
            }

            $wishlist->update([
                'status'       => Wishlist::STATUS_DONE,
                'actual_cost'  => $actualCost,
                'saved_amount' => $actualCost,
                'completed_at' => $completedAt,
                'expense_id'   => $expenseId,
            ]);

            if ($wishlist->wishlist_group_id) {
                $this->syncTaggedGroups([$wishlist->wishlist_group_id], $userId);
            }
        });

        $wishlist->load($this->wishlistRelations());

        return response()->json([
            'message' => (float) $validated['actual_cost'] > 0
                ? 'Wishlist item marked as completed and recorded as an expense.'
                : 'Wishlist item marked as completed.',
            'data'    => $wishlist,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $wishlist = Wishlist::where('user_id', Auth::id())->findOrFail($id);
        $groupId = $wishlist->wishlist_group_id;

        DB::transaction(function () use ($wishlist, $groupId) {
            $wishlist->delete();

            if ($groupId) {
                $this->syncTaggedGroups([$groupId], Auth::id());
            }
        });

        return response()->json('Wishlist item deleted successfully.');
    }
}
