<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWishlistRequest;
use App\Models\Wishlist;
use App\Models\WishlistSaving;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WishlistController extends Controller
{
    private function wishlistRelations(): array
    {
        $relations = ['categoryModel', 'group'];

        if (Schema::hasTable('wishlist_savings')) {
            $relations[] = 'savings';
        }

        return $relations;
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
        $data = $request->validated();
        unset($data['saved_amount']);

        $isDone = (int) $data['status'] === Wishlist::STATUS_DONE;
        $isTravel = (int) $data['type'] === Wishlist::TYPE_TRAVEL;

        $wishlist->update([
            ...$data,
            'saved_amount' => $isDone ? ($data['actual_cost'] ?? $wishlist->saved_amount ?? 0) : ($wishlist->saved_amount ?? 0),
            'actual_cost'  => $isDone ? $data['actual_cost'] : null,
            'end_date'     => $isTravel ? ($data['end_date'] ?? null) : null,
            'completed_at' => $isDone ? ($data['completed_at'] ?? $wishlist->completed_at ?? now()->toDateString()) : null,
        ]);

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
     * Mark a wishlist item as completed with actual cost and date.
     */
    public function complete(Request $request, string $id)
    {
        $wishlist = Wishlist::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'actual_cost'  => ['required', 'numeric', 'min:0'],
            'completed_at' => ['nullable', 'date'],
        ], [
            'actual_cost.required' => 'Please enter the actual cost.',
            'actual_cost.min'      => 'Actual cost cannot be negative.',
        ]);

        $wishlist->update([
            'status'       => Wishlist::STATUS_DONE,
            'actual_cost'  => $validated['actual_cost'],
            'saved_amount' => $validated['actual_cost'],
            'completed_at' => $validated['completed_at'] ?? now()->toDateString(),
        ]);

        $wishlist->load($this->wishlistRelations());

        return response()->json([
            'message' => 'Wishlist item marked as completed.',
            'data'    => $wishlist,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $wishlist = Wishlist::where('user_id', Auth::id())->findOrFail($id);
        $wishlist->delete();

        return response()->json('Wishlist item deleted successfully.');
    }
}
