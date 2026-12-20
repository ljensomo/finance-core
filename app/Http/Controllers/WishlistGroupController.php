<?php

namespace App\Http\Controllers;

use App\Models\BudgetItem;
use App\Models\WishlistGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class WishlistGroupController extends Controller
{
    private function groupRelations(): array
    {
        if (! Schema::hasColumn('wishlist_groups', 'budget_id')) {
            return [];
        }

        return [
            'budget:id,budget_name,status',
            'category:id,name,color,icon',
            'budgetItem:id,budget_id,amount,tag',
        ];
    }

    private function scopedGroup(string $id): WishlistGroup
    {
        $userId = Auth::id();
        $query = WishlistGroup::query();

        if (Schema::hasColumn('wishlist_groups', 'user_id')) {
            $query->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)->orWhereNull('user_id');
            });
        }

        return $query->findOrFail($id);
    }

    public function list(Request $request): JsonResponse
    {
        return $this->index($request);
    }

    public function index(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $query = WishlistGroup::query()->orderBy('name');

        if (Schema::hasColumn('wishlist_groups', 'user_id')) {
            $query->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)
                    ->orWhereNull('user_id');
            });
        }

        if ($request->boolean('active_only') && Schema::hasColumn('wishlist_groups', 'is_active')) {
            $query->where('is_active', true);
        }

        $query->withCount(['items as items_count' => function ($q) use ($userId) {
            $q->where('user_id', $userId);
        }]);

        $relations = $this->groupRelations();
        if (! empty($relations)) {
            $query->with($relations);
        }

        return response()->json($query->get());
    }

    public function show(string $id): JsonResponse
    {
        $group = $this->scopedGroup($id);
        $relations = $this->groupRelations();
        if (! empty($relations)) {
            $group->load($relations);
        }

        return response()->json($group);
    }

    public function store(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $hasBudgetCols = Schema::hasColumn('wishlist_groups', 'budget_id');
        $hasActiveCol = Schema::hasColumn('wishlist_groups', 'is_active');

        $rules = [
            'name'        => ['required', 'string', 'max:120'],
            'type'        => ['nullable', 'integer', 'in:1,2'],
            'target_date' => ['nullable', 'date'],
            'notes'       => ['nullable', 'string', 'max:1000'],
            'is_active'   => ['nullable', 'boolean'],
        ];

        if ($hasBudgetCols) {
            $rules['budget_id'] = [
                'nullable',
                'integer',
                Rule::exists('budgets', 'id')->where('user_id', $userId)->where('status', 1),
            ];
            $rules['category_id'] = [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $userId),
            ];
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Please enter a group name.',
            'name.max'      => 'Group name cannot exceed 120 characters.',
        ]);

        $cleanName = trim($validated['name']);

        // Check duplicate name for this user
        $existingQuery = WishlistGroup::whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)]);
        if (Schema::hasColumn('wishlist_groups', 'user_id')) {
            $existingQuery->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)->orWhereNull('user_id');
            });
        }
        $existing = $existingQuery->first();

        if ($existing) {
            if ($hasActiveCol && ! $existing->is_active) {
                return response()->json([
                    'message' => 'A disabled wishlist group with this name already exists. Re-enable it in Wishlist Groups.',
                    'errors'  => [
                        'name' => ['A disabled group with this name already exists.'],
                    ],
                ], 422);
            }

            if ($request->boolean('strict_unique')) {
                return response()->json([
                    'message' => 'A wishlist group with this name already exists.',
                    'errors'  => [
                        'name' => ['This group name already exists.'],
                    ],
                ], 422);
            }

            $relations = $this->groupRelations();
            if (! empty($relations)) {
                $existing->load($relations);
            }

            return response()->json($existing, 200);
        }

        try {
            $group = DB::transaction(function () use ($validated, $cleanName, $userId, $hasBudgetCols, $hasActiveCol) {
                $attrs = [
                    'name'        => $cleanName,
                    'type'        => $validated['type'] ?? null,
                    'target_date' => $validated['target_date'] ?? null,
                    'notes'       => $validated['notes'] ?? null,
                ];

                if ($hasActiveCol) {
                    $attrs['is_active'] = array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true;
                }

                if ($hasBudgetCols) {
                    $attrs['user_id'] = $userId;
                    $attrs['budget_id'] = $validated['budget_id'] ?? null;
                    $attrs['category_id'] = $validated['budget_id'] ? ($validated['category_id'] ?? null) : null;
                }

                $created = WishlistGroup::create($attrs);

                if ($hasBudgetCols && $created->budget_id) {
                    $created->syncBudgetItem($userId);
                }

                return $created;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $relations = $this->groupRelations();
        if (! empty($relations)) {
            $group->load($relations);
        }
        $group->loadCount(['items as items_count' => fn ($q) => $q->where('user_id', $userId)]);

        return response()->json($group, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $userId = Auth::id();
        $group = $this->scopedGroup($id);
        $hasBudgetCols = Schema::hasColumn('wishlist_groups', 'budget_id');
        $hasActiveCol = Schema::hasColumn('wishlist_groups', 'is_active');

        $rules = [
            'name'        => ['required', 'string', 'max:120'],
            'type'        => ['nullable', 'integer', 'in:1,2'],
            'target_date' => ['nullable', 'date'],
            'notes'       => ['nullable', 'string', 'max:1000'],
            'is_active'   => ['nullable', 'boolean'],
        ];

        if ($hasBudgetCols) {
            $rules['budget_id'] = [
                'nullable',
                'integer',
                Rule::exists('budgets', 'id')->where('user_id', $userId)->where('status', 1),
            ];
            $rules['category_id'] = [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $userId),
            ];
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Please enter a group name.',
            'name.max'      => 'Group name cannot exceed 120 characters.',
        ]);

        $cleanName = trim($validated['name']);
        $duplicateQuery = WishlistGroup::whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])
            ->where('id', '!=', $group->id);

        if (Schema::hasColumn('wishlist_groups', 'user_id')) {
            $duplicateQuery->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)->orWhereNull('user_id');
            });
        }

        if ($duplicateQuery->exists()) {
            return response()->json([
                'message' => 'Another wishlist group with this name already exists.',
                'errors'  => [
                    'name' => ['Another group with this name already exists.'],
                ],
            ], 422);
        }

        try {
            DB::transaction(function () use ($group, $validated, $cleanName, $userId, $hasBudgetCols, $hasActiveCol) {
                $group->name = $cleanName;
                $group->type = $validated['type'] ?? null;
                $group->target_date = $validated['target_date'] ?? null;
                $group->notes = $validated['notes'] ?? null;

                if ($hasActiveCol && array_key_exists('is_active', $validated)) {
                    $group->is_active = (bool) $validated['is_active'];
                }

                if ($hasBudgetCols) {
                    $group->user_id = $group->user_id ?? $userId;
                    if (array_key_exists('budget_id', $validated)) {
                        $group->budget_id = $validated['budget_id'] ?? null;
                        $group->category_id = $group->budget_id ? ($validated['category_id'] ?? $group->category_id) : null;
                    }
                }

                $group->save();

                if ($hasBudgetCols && $group->budget_id) {
                    $group->syncBudgetItem($userId);
                } elseif ($hasBudgetCols && $group->budget_item_id) {
                    $group->syncBudgetItem($userId);
                }
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $relations = $this->groupRelations();
        if (! empty($relations)) {
            $group->load($relations);
        }
        $group->loadCount(['items as items_count' => fn ($q) => $q->where('user_id', $userId)]);

        return response()->json([
            'message' => 'Wishlist group updated successfully.',
            'data'    => $group,
        ]);
    }

    /**
     * Toggle a wishlist group between enabled and disabled.
     */
    public function toggleStatus(string $id): JsonResponse
    {
        if (! Schema::hasColumn('wishlist_groups', 'is_active')) {
            return response()->json([
                'message' => 'Please run php artisan migrate first to enable disabling wishlist groups.',
            ], 422);
        }

        $userId = Auth::id();
        $group = $this->scopedGroup($id);
        $group->is_active = ! (bool) $group->is_active;
        if (Schema::hasColumn('wishlist_groups', 'user_id') && ! $group->user_id) {
            $group->user_id = $userId;
        }
        $group->save();

        $relations = $this->groupRelations();
        if (! empty($relations)) {
            $group->load($relations);
        }
        $group->loadCount(['items as items_count' => fn ($q) => $q->where('user_id', $userId)]);

        return response()->json([
            'message' => $group->is_active
                ? "Group \"{$group->name}\" enabled."
                : "Group \"{$group->name}\" disabled and hidden from options.",
            'data' => $group,
        ]);
    }

    /**
     * Tag or untag a Budget Source on a wishlist group and sync its BudgetItem.
     */
    public function updateBudget(Request $request, string $id): JsonResponse
    {
        if (! Schema::hasColumn('wishlist_groups', 'budget_id')) {
            return response()->json([
                'message' => 'Please run database migrations first to enable budget tagging on wishlist groups.',
            ], 422);
        }

        $userId = Auth::id();
        $group = $this->scopedGroup($id);

        $validated = $request->validate([
            'budget_id' => [
                'nullable',
                'integer',
                Rule::exists('budgets', 'id')->where('user_id', $userId)->where('status', 1),
            ],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $userId),
            ],
        ]);

        try {
            DB::transaction(function () use ($group, $validated, $userId) {
                $group->user_id = $group->user_id ?? $userId;
                $group->budget_id = $validated['budget_id'] ?? null;
                $group->category_id = $group->budget_id ? ($validated['category_id'] ?? $group->category_id) : null;
                $group->save();

                $group->syncBudgetItem($userId);
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $relations = $this->groupRelations();
        if (! empty($relations)) {
            $group->load($relations);
        }
        $group->loadCount(['items as items_count' => fn ($q) => $q->where('user_id', $userId)]);

        return response()->json([
            'message' => $group->budget_id
                ? 'Budget source tagged and synced to Budget Items.'
                : 'Budget source removed from this wishlist group.',
            'data' => $group,
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $group = $this->scopedGroup($id);

        DB::transaction(function () use ($group) {
            if (Schema::hasColumn('wishlist_groups', 'budget_item_id') && $group->budget_item_id) {
                BudgetItem::whereKey($group->budget_item_id)->delete();
            }

            $group->delete();
        });

        return response()->json([
            'message' => 'Wishlist group deleted successfully.',
        ]);
    }
}
