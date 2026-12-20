<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBudgetItemRequest;
use App\Models\BudgetItem;
use App\Models\Budget;
use App\Models\WishlistGroup;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class BudgetItemController extends Controller
{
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
     * Store a newly created resource in storage.
     */
    public function store(StoreBudgetItemRequest $request)
    {
        $data = $request->validated();

        $budgetItem = BudgetItem::create([
            'budget_id'       => $data['budget_id'],
            'item_name'       => $data['item_name'],
            'category_id'     => $data['category_id'],
            'sub_category_id' => $data['sub_category_id'] ?? null,
            'amount'          => $data['amount'],
            'description'     => $data['description'] ?? null,
            'tag'             => $data['tag'] ?? null,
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
            'item_name'       => $data['item_name'],
            'category_id'     => $data['category_id'],
            'sub_category_id' => $data['sub_category_id'] ?? null,
            'amount'          => $data['amount'],
            'description'     => $data['description'] ?? null,
            'tag'             => $data['tag'] ?? null,
        ]);

        return response()->json('Budget item updated successfully.');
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
