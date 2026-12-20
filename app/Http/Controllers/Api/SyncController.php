<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\SyncIdempotencyLog;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistCategory;
use App\Models\WishlistGroup;
use App\Models\WishlistSaving;
use App\Support\SyncContext;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SyncController extends Controller
{
    /**
     * Topological sync order (parents before dependents).
     *
     * @var list<string>
     */
    private const ENTITY_ORDER = [
        'categories',
        'sub_categories',
        'budgets',
        'budget_items',
        'wishlist_groups',
        'transactions',
        'wishlists',
        'wishlist_savings',
    ];

    /**
     * @var array<string, class-string<Model>>
     */
    private const ENTITY_MODELS = [
        'categories'       => Category::class,
        'sub_categories'   => SubCategory::class,
        'budgets'          => Budget::class,
        'budget_items'     => BudgetItem::class,
        'wishlist_groups'  => WishlistGroup::class,
        'transactions'     => Transaction::class,
        'wishlists'        => Wishlist::class,
        'wishlist_savings' => WishlistSaving::class,
    ];

    public function push(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $topValidated = Validator::make($request->all(), [
            'device_id'                    => ['required', 'string', 'max:100'],
            'idempotency_key'              => ['required', 'string', 'max:64'],
            'changes'                      => ['present', 'array'],
            'changes.*.entity'             => ['required', 'string', Rule::in(self::ENTITY_ORDER)],
            'changes.*.op'                 => ['required', 'string', Rule::in(['upsert', 'delete'])],
            'changes.*.uuid'               => ['required', 'uuid'],
            'changes.*.base_version'       => ['required', 'integer', 'min:0'],
            'changes.*.client_updated_at'  => ['nullable', 'date'],
            'changes.*.payload'            => ['nullable', 'array'],
        ])->validate();

        $deviceId = $topValidated['device_id'];
        $idempotencyKey = $topValidated['idempotency_key'];

        $result = DB::transaction(function () use ($user, $deviceId, $idempotencyKey, $topValidated): array {
            $existingLog = SyncIdempotencyLog::where('user_id', $user->id)
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existingLog) {
                return [
                    'status'  => $existingLog->status_code,
                    'payload' => json_decode($existingLog->response_json, true),
                ];
            }

            $orderIndex = array_flip(self::ENTITY_ORDER);
            $changes = $topValidated['changes'];
            usort($changes, static function (array $a, array $b) use ($orderIndex): int {
                return ($orderIndex[$a['entity']] ?? 999) <=> ($orderIndex[$b['entity']] ?? 999);
            });

            $applied = [];
            $conflicts = [];
            $errors = [];

            SyncContext::runInSync(function () use ($changes, $user, &$applied, &$conflicts, &$errors): void {
                foreach ($changes as $change) {
                    $entity = $change['entity'];
                    $op = $change['op'];
                    $uuid = strtolower($change['uuid']);
                    $baseVersion = (int) $change['base_version'];
                    $payload = $change['payload'] ?? [];

                    if ($op === 'delete') {
                        $this->applyDelete($entity, $uuid, $baseVersion, $user, $applied, $conflicts, $errors);
                    } else {
                        $this->applyUpsert($entity, $uuid, $baseVersion, $payload, $user, $applied, $conflicts, $errors);
                    }
                }
            });

            $responsePayload = [
                'server_time' => $this->formatIsoUtc(now()),
                'applied'     => $applied,
                'conflicts'   => $conflicts,
                'errors'      => $errors,
            ];

            SyncIdempotencyLog::create([
                'user_id'         => $user->id,
                'device_id'       => $deviceId,
                'idempotency_key' => $idempotencyKey,
                'status_code'     => 200,
                'response_json'   => json_encode($responsePayload, JSON_UNESCAPED_SLASHES),
            ]);

            return [
                'status'  => 200,
                'payload' => $responsePayload,
            ];
        });

        return response()->json($result['payload'], $result['status']);
    }

    public function pull(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'since'  => ['nullable', 'date'],
            'limit'  => ['nullable', 'integer', 'min:1', 'max:1000'],
            'cursor' => ['nullable', 'string'],
        ]);

        $limit = (int) ($validated['limit'] ?? 500);
        $cursorData = $this->decodeCursor($validated['cursor'] ?? null);

        $sinceCarbon = null;
        if ($cursorData && ! empty($cursorData['since'])) {
            $sinceCarbon = Carbon::parse($cursorData['since'])->setTimezone(config('app.timezone'));
        } elseif (! empty($validated['since'])) {
            $sinceCarbon = Carbon::parse($validated['since'])->setTimezone(config('app.timezone'));
        }

        $pullServerTime = $cursorData['pull_time'] ?? $this->formatIsoUtc(now());
        $startEntityIdx = (int) ($cursorData['entity_idx'] ?? 0);
        $lastId = (int) ($cursorData['last_id'] ?? 0);

        $changes = [];
        foreach (self::ENTITY_ORDER as $entityName) {
            $changes[$entityName] = [];
        }

        $remaining = $limit;
        $hasMore = false;
        $nextCursor = null;

        for ($idx = $startEntityIdx; $idx < count(self::ENTITY_ORDER); $idx++) {
            $entity = self::ENTITY_ORDER[$idx];
            $query = $this->scopedQuery($entity, $user)->withTrashed();

            if ($sinceCarbon) {
                $query->where('updated_at', '>=', $sinceCarbon);
            }

            if ($idx === $startEntityIdx && $lastId > 0) {
                $query->where('id', '>', $lastId);
            }

            $rows = $query->orderBy('id')
                ->limit($remaining + 1)
                ->get();

            if ($rows->count() > $remaining) {
                $slice = $rows->slice(0, $remaining);
                foreach ($slice as $row) {
                    $changes[$entity][] = $this->serializeRecord($entity, $row);
                }

                $lastRow = $slice->last();
                $hasMore = true;
                $nextCursor = $this->encodeCursor([
                    'entity_idx' => $idx,
                    'last_id'    => $lastRow ? (int) $lastRow->getKey() : $lastId,
                    'since'      => $sinceCarbon?->utc()->format('Y-m-d\TH:i:s.u\Z'),
                    'pull_time'  => $pullServerTime,
                ]);
                break;
            }

            foreach ($rows as $row) {
                $changes[$entity][] = $this->serializeRecord($entity, $row);
            }

            $remaining -= $rows->count();
            if ($remaining <= 0 && $idx + 1 < count(self::ENTITY_ORDER)) {
                $lastRow = $rows->last();
                $hasMore = true;
                $nextCursor = $this->encodeCursor([
                    'entity_idx' => $idx + 1,
                    'last_id'    => 0,
                    'since'      => $sinceCarbon?->utc()->format('Y-m-d\TH:i:s.u\Z'),
                    'pull_time'  => $pullServerTime,
                ]);
                break;
            }
        }

        $wishlistCategories = [];
        if (! $cursorData) {
            $wcQuery = WishlistCategory::withTrashed()->orderBy('id');
            if ($sinceCarbon) {
                $wcQuery->where('updated_at', '>=', $sinceCarbon);
            }
            $wishlistCategories = $wcQuery->get()->map(fn (WishlistCategory $wc): array => [
                'id'         => (int) $wc->id,
                'name'       => $wc->name,
                'type'       => (int) $wc->type,
                'icon'       => $wc->icon,
                'status'     => (int) $wc->status,
                'updated_at' => $this->formatIsoUtc($wc->updated_at),
                'deleted_at' => $this->formatIsoUtc($wc->deleted_at),
            ])->all();
        }

        return response()->json([
            'server_time'         => $pullServerTime,
            'has_more'            => $hasMore,
            'next_cursor'         => $nextCursor,
            'user'                => ! $cursorData ? [
                'id'                => (int) $user->id,
                'name'              => $user->name,
                'email'             => $user->email,
                'initials'          => $user->initials,
                'profile_photo_url' => $user->profile_photo_url,
                'has_pin'           => Schema::hasColumn('users', 'pin') ? $user->hasPin() : false,
            ] : null,
            'wishlist_categories' => $wishlistCategories,
            'changes'             => $changes,
        ]);
    }

    private function applyUpsert(
        string $entity,
        string $uuid,
        int $baseVersion,
        array $payload,
        User $user,
        array &$applied,
        array &$conflicts,
        array &$errors
    ): void {
        $modelClass = self::ENTITY_MODELS[$entity];

        /** @var Model|null $existing */
        $existing = $modelClass::withTrashed()->where('uuid', $uuid)->first();

        if ($existing && ! $this->belongsToUser($entity, $existing, $user)) {
            $errors[] = [
                'entity'  => $entity,
                'uuid'    => $uuid,
                'message' => 'Unauthorized access to record.',
            ];

            return;
        }

        if ($existing && (int) $existing->version !== $baseVersion) {
            $conflicts[] = [
                'entity'        => $entity,
                'uuid'          => $uuid,
                'reason'        => 'version_mismatch',
                'server_record' => $this->serializeRecord($entity, $existing),
            ];

            return;
        }

        if (! $existing && $baseVersion > 0) {
            $errors[] = [
                'entity'  => $entity,
                'uuid'    => $uuid,
                'message' => 'Cannot update a non-existent record with base_version > 0.',
            ];

            return;
        }

        $validation = $this->validateAndResolve($entity, $payload, $user, $existing);
        if (isset($validation['errors'])) {
            $errors[] = [
                'entity'  => $entity,
                'uuid'    => $uuid,
                'message' => 'Validation failed.',
                'errors'  => $validation['errors'],
            ];

            return;
        }

        $attributes = $validation['attributes'];
        $model = $existing ?? new $modelClass();
        $nextVersion = $existing ? ((int) $existing->version + 1) : 1;

        $model->forceFill([
            ...$attributes,
            'uuid'       => $uuid,
            'version'    => $nextVersion,
            'deleted_at' => null,
        ]);
        $model->save();

        $applied[] = [
            'entity'     => $entity,
            'uuid'       => $model->uuid,
            'version'    => (int) $model->version,
            'updated_at' => $this->formatIsoUtc($model->updated_at),
            'deleted_at' => null,
        ];
    }

    private function applyDelete(
        string $entity,
        string $uuid,
        int $baseVersion,
        User $user,
        array &$applied,
        array &$conflicts,
        array &$errors
    ): void {
        $modelClass = self::ENTITY_MODELS[$entity];

        /** @var Model|null $existing */
        $existing = $modelClass::withTrashed()->where('uuid', $uuid)->first();

        if (! $existing) {
            $applied[] = [
                'entity'     => $entity,
                'uuid'       => $uuid,
                'version'    => max(1, $baseVersion),
                'updated_at' => $this->formatIsoUtc(now()),
                'deleted_at' => $this->formatIsoUtc(now()),
            ];

            return;
        }

        if (! $this->belongsToUser($entity, $existing, $user)) {
            $errors[] = [
                'entity'  => $entity,
                'uuid'    => $uuid,
                'message' => 'Unauthorized access to record.',
            ];

            return;
        }

        if (method_exists($existing, 'trashed') && $existing->trashed()) {
            $applied[] = [
                'entity'     => $entity,
                'uuid'       => $existing->uuid,
                'version'    => (int) $existing->version,
                'updated_at' => $this->formatIsoUtc($existing->updated_at),
                'deleted_at' => $this->formatIsoUtc($existing->deleted_at),
            ];

            return;
        }

        if ((int) $existing->version !== $baseVersion) {
            $conflicts[] = [
                'entity'        => $entity,
                'uuid'          => $uuid,
                'reason'        => 'version_mismatch',
                'server_record' => $this->serializeRecord($entity, $existing),
            ];

            return;
        }

        $now = now();
        $existing->forceFill([
            'deleted_at' => $now,
            'version'    => (int) $existing->version + 1,
        ])->save();

        $applied[] = [
            'entity'     => $entity,
            'uuid'       => $existing->uuid,
            'version'    => (int) $existing->version,
            'updated_at' => $this->formatIsoUtc($existing->updated_at),
            'deleted_at' => $this->formatIsoUtc($existing->deleted_at),
        ];
    }

    /**
     * Validate entity payload against Laravel web rules and resolve UUID foreign keys.
     *
     * @return array{attributes: array<string, mixed>}|array{errors: array<string, mixed>}
     */
    private function validateAndResolve(string $entity, array $payload, User $user, ?Model $existing): array
    {
        return match ($entity) {
            'categories'       => $this->validateCategory($payload, $user),
            'sub_categories'   => $this->validateSubCategory($payload, $user),
            'budgets'          => $this->validateBudget($payload, $user),
            'budget_items'     => $this->validateBudgetItem($payload, $user),
            'wishlist_groups'  => $this->validateWishlistGroup($payload, $user, $existing),
            'transactions'     => $this->validateTransaction($payload, $user),
            'wishlists'        => $this->validateWishlist($payload, $user, $existing),
            'wishlist_savings' => $this->validateWishlistSaving($payload, $user),
        };
    }

    private function validateCategory(array $payload, User $user): array
    {
        $validator = Validator::make($payload, [
            'type'        => ['required', 'integer', Rule::in([1, 2])],
            'name'        => ['required', 'string', 'max:100'],
            'icon'        => ['nullable', 'string', 'max:100'],
            'color'       => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return ['errors' => $validator->errors()->toArray()];
        }

        $data = $validator->validated();

        return [
            'attributes' => [
                'user_id'     => $user->id,
                'type'        => (int) $data['type'],
                'name'        => trim($data['name']),
                'icon'        => $data['icon'] ?? null,
                'color'       => $data['color'] ?? null,
                'description' => $data['description'] ?? null,
            ],
        ];
    }

    private function validateSubCategory(array $payload, User $user): array
    {
        $validator = Validator::make($payload, [
            'category_uuid' => ['required', 'uuid'],
            'name'          => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return ['errors' => $validator->errors()->toArray()];
        }

        $data = $validator->validated();
        $categoryId = $this->resolveId(Category::class, $data['category_uuid'], $user);
        if (! $categoryId) {
            return ['errors' => ['category_uuid' => ['Parent category not found on server.']]];
        }

        return [
            'attributes' => [
                'user_id'     => $user->id,
                'category_id' => $categoryId,
                'name'        => trim($data['name']),
                'description' => $data['description'] ?? null,
            ],
        ];
    }

    private function validateBudget(array $payload, User $user): array
    {
        $validator = Validator::make($payload, [
            'budget_name' => ['required', 'string', 'max:255'],
            'start_date'  => ['required', 'date'],
            'end_date'    => ['required', 'date', 'after_or_equal:start_date'],
            'status'      => ['nullable', 'integer', Rule::in([0, 1])],
        ]);

        if ($validator->fails()) {
            return ['errors' => $validator->errors()->toArray()];
        }

        $data = $validator->validated();

        return [
            'attributes' => [
                'user_id'     => $user->id,
                'budget_name' => trim($data['budget_name']),
                'start_date'  => Carbon::parse($data['start_date'])->toDateString(),
                'end_date'    => Carbon::parse($data['end_date'])->toDateString(),
                'status'      => array_key_exists('status', $data) && $data['status'] !== null ? (int) $data['status'] : 1,
            ],
        ];
    }

    private function validateBudgetItem(array $payload, User $user): array
    {
        $validator = Validator::make($payload, [
            'budget_uuid'       => ['required', 'uuid'],
            'category_uuid'     => ['required', 'uuid'],
            'sub_category_uuid' => ['nullable', 'uuid'],
            'item_name'         => ['required', 'string', 'max:255'],
            'amount'            => ['required', 'numeric', 'min:0'],
            'description'       => ['nullable', 'string'],
            'tag'               => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return ['errors' => $validator->errors()->toArray()];
        }

        $data = $validator->validated();

        $budgetId = $this->resolveId(Budget::class, $data['budget_uuid'], $user);
        if (! $budgetId) {
            return ['errors' => ['budget_uuid' => ['Parent budget not found on server.']]];
        }

        $categoryId = $this->resolveId(Category::class, $data['category_uuid'], $user);
        if (! $categoryId) {
            return ['errors' => ['category_uuid' => ['Parent category not found on server.']]];
        }

        $subCategoryId = null;
        if (! empty($data['sub_category_uuid'])) {
            $subCategoryId = $this->resolveId(SubCategory::class, $data['sub_category_uuid'], $user);
            if (! $subCategoryId) {
                return ['errors' => ['sub_category_uuid' => ['Parent sub-category not found on server.']]];
            }
        }

        $tag = isset($data['tag']) && is_string($data['tag']) ? trim($data['tag']) : null;

        return [
            'attributes' => [
                'budget_id'       => $budgetId,
                'category_id'     => $categoryId,
                'sub_category_id' => $subCategoryId,
                'item_name'       => trim($data['item_name']),
                'amount'          => round((float) $data['amount'], 2),
                'description'     => $data['description'] ?? null,
                'tag'             => $tag !== '' ? $tag : null,
            ],
        ];
    }

    private function validateWishlistGroup(array $payload, User $user, ?Model $existing): array
    {
        $validator = Validator::make($payload, [
            'name'             => ['required', 'string', 'max:120'],
            'type'             => ['nullable', 'integer', 'in:1,2'],
            'target_date'      => ['nullable', 'date'],
            'notes'            => ['nullable', 'string', 'max:1000'],
            'is_active'        => ['nullable', 'boolean'],
            'budget_uuid'      => ['nullable', 'uuid'],
            'category_uuid'    => ['nullable', 'uuid'],
            'budget_item_uuid' => ['nullable', 'uuid'],
        ]);

        if ($validator->fails()) {
            return ['errors' => $validator->errors()->toArray()];
        }

        $data = $validator->validated();
        $cleanName = trim($data['name']);

        $dupQuery = WishlistGroup::whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])
            ->where(function (Builder $q) use ($user): void {
                $q->where('user_id', $user->id)->orWhereNull('user_id');
            });

        if ($existing) {
            $dupQuery->where('id', '!=', $existing->getKey());
        }

        if ($dupQuery->exists()) {
            return ['errors' => ['name' => ['Another wishlist group with this name already exists.']]];
        }

        $budgetId = null;
        if (! empty($data['budget_uuid'])) {
            $budgetId = $this->resolveId(Budget::class, $data['budget_uuid'], $user);
            if (! $budgetId) {
                return ['errors' => ['budget_uuid' => ['Tagged budget not found on server.']]];
            }
        }

        $categoryId = null;
        if ($budgetId && ! empty($data['category_uuid'])) {
            $categoryId = $this->resolveId(Category::class, $data['category_uuid'], $user);
            if (! $categoryId) {
                return ['errors' => ['category_uuid' => ['Tagged category not found on server.']]];
            }
        }

        $budgetItemId = null;
        if ($budgetId && ! empty($data['budget_item_uuid'])) {
            $budgetItemId = $this->resolveBudgetItemId($data['budget_item_uuid'], $user);
            if (! $budgetItemId) {
                return ['errors' => ['budget_item_uuid' => ['Tagged budget item not found on server.']]];
            }
        }

        return [
            'attributes' => [
                'user_id'        => $user->id,
                'name'           => $cleanName,
                'type'           => $data['type'] ?? null,
                'target_date'    => ! empty($data['target_date']) ? Carbon::parse($data['target_date'])->toDateString() : null,
                'notes'          => $data['notes'] ?? null,
                'is_active'      => array_key_exists('is_active', $data) && $data['is_active'] !== null ? (bool) $data['is_active'] : true,
                'budget_id'      => $budgetId,
                'category_id'    => $categoryId,
                'budget_item_id' => $budgetItemId,
            ],
        ];
    }

    private function validateTransaction(array $payload, User $user): array
    {
        $validator = Validator::make($payload, [
            'type'             => ['required', 'integer', Rule::in([1, 2])],
            'amount'           => ['required', 'numeric', 'gt:0'],
            'date'             => ['required', 'date'],
            'description'      => ['nullable', 'string'],
            'category_uuid'    => ['nullable', 'uuid'],
            'budget_uuid'      => ['nullable', 'uuid'],
            'budget_item_uuid' => ['nullable', 'uuid'],
        ]);

        if ($validator->fails()) {
            return ['errors' => $validator->errors()->toArray()];
        }

        $data = $validator->validated();

        $categoryId = null;
        if (! empty($data['category_uuid'])) {
            $categoryId = $this->resolveId(Category::class, $data['category_uuid'], $user);
            if (! $categoryId) {
                return ['errors' => ['category_uuid' => ['Category not found on server.']]];
            }
        }

        $budgetId = null;
        if (! empty($data['budget_uuid'])) {
            $budgetId = $this->resolveId(Budget::class, $data['budget_uuid'], $user);
            if (! $budgetId) {
                return ['errors' => ['budget_uuid' => ['Budget not found on server.']]];
            }
        }

        $budgetItemId = null;
        if (! empty($data['budget_item_uuid'])) {
            $budgetItemId = $this->resolveBudgetItemId($data['budget_item_uuid'], $user);
            if (! $budgetItemId) {
                return ['errors' => ['budget_item_uuid' => ['Budget item not found on server.']]];
            }
        }

        return [
            'attributes' => [
                'user_id'        => $user->id,
                'type'           => (int) $data['type'],
                'amount'         => round((float) $data['amount'], 2),
                'date'           => Carbon::parse($data['date'])->toDateString(),
                'description'    => $data['description'] ?? null,
                'category_id'    => $categoryId,
                'budget_id'      => $budgetId,
                'budget_item_id' => $budgetItemId,
            ],
        ];
    }

    private function validateWishlist(array $payload, User $user, ?Model $existing): array
    {
        $validator = Validator::make($payload, [
            'type'                 => ['required', 'integer', 'in:1,2'],
            'item'                 => ['required', 'string', 'max:255'],
            'category'             => ['required', 'integer', 'exists:wishlist_categories,id'],
            'wishlist_category_id' => ['nullable', 'integer', 'exists:wishlist_categories,id'],
            'priority'             => ['required', 'integer', 'in:1,2,3'],
            'status'               => ['required', 'integer', 'in:1,2,3'],
            'estimated_cost'       => ['required', 'numeric', 'min:0'],
            'saved_amount'         => ['nullable', 'numeric', 'min:0'],
            'actual_cost'          => ['nullable', 'required_if:status,3', 'numeric', 'min:0'],
            'target_date'          => ['nullable', 'date'],
            'end_date'             => array_values(array_filter([
                'nullable',
                'date',
                ! empty($payload['target_date']) ? 'after_or_equal:target_date' : null,
            ])),
            'completed_at'         => ['nullable', 'date'],
            'notes'                => ['nullable', 'string', 'max:1000'],
            'wishlist_group_uuid'  => ['nullable', 'uuid'],
            'expense_uuid'         => ['nullable', 'uuid'],
        ]);

        if ($validator->fails()) {
            return ['errors' => $validator->errors()->toArray()];
        }

        $data = $validator->validated();

        $groupId = null;
        if (! empty($data['wishlist_group_uuid'])) {
            $group = WishlistGroup::where('uuid', strtolower($data['wishlist_group_uuid']))
                ->where(function (Builder $q) use ($user): void {
                    $q->where('user_id', $user->id)->orWhereNull('user_id');
                })
                ->first();

            if (! $group) {
                return ['errors' => ['wishlist_group_uuid' => ['Wishlist group not found on server.']]];
            }

            if (! $group->is_active && (! $existing || (int) $existing->wishlist_group_id !== (int) $group->id)) {
                return ['errors' => ['wishlist_group_uuid' => ['Selected wishlist group is disabled.']]];
            }

            $groupId = $group->id;
        }

        $expenseId = null;
        if (! empty($data['expense_uuid'])) {
            $expenseId = $this->resolveId(Transaction::class, $data['expense_uuid'], $user);
            if (! $expenseId) {
                return ['errors' => ['expense_uuid' => ['Linked expense transaction not found on server.']]];
            }
        }

        $isDone = (int) $data['status'] === Wishlist::STATUS_DONE;
        $isTravel = (int) $data['type'] === Wishlist::TYPE_TRAVEL;

        return [
            'attributes' => [
                'user_id'              => $user->id,
                'type'                 => (int) $data['type'],
                'item'                 => trim($data['item']),
                'category'             => (int) $data['category'],
                'wishlist_category_id' => $data['wishlist_category_id'] ?? (int) $data['category'],
                'priority'             => (int) $data['priority'],
                'status'               => (int) $data['status'],
                'estimated_cost'       => round((float) $data['estimated_cost'], 2),
                'saved_amount'         => round((float) ($data['saved_amount'] ?? ($isDone ? ($data['actual_cost'] ?? 0) : 0)), 2),
                'actual_cost'          => $isDone && isset($data['actual_cost']) ? round((float) $data['actual_cost'], 2) : null,
                'target_date'          => ! empty($data['target_date']) ? Carbon::parse($data['target_date'])->toDateString() : null,
                'end_date'             => $isTravel && ! empty($data['end_date']) ? Carbon::parse($data['end_date'])->toDateString() : null,
                'completed_at'         => $isDone ? Carbon::parse($data['completed_at'] ?? now())->toDateString() : null,
                'notes'                => $data['notes'] ?? null,
                'wishlist_group_id'    => $groupId,
                'expense_id'           => $expenseId,
            ],
        ];
    }

    private function validateWishlistSaving(array $payload, User $user): array
    {
        $validator = Validator::make($payload, [
            'wishlist_uuid' => ['required', 'uuid'],
            'amount'        => ['required', 'numeric', 'min:0.01'],
            'remarks'       => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return ['errors' => $validator->errors()->toArray()];
        }

        $data = $validator->validated();
        $wishlistId = $this->resolveId(Wishlist::class, $data['wishlist_uuid'], $user);
        if (! $wishlistId) {
            return ['errors' => ['wishlist_uuid' => ['Parent wishlist not found on server.']]];
        }

        $remarks = isset($data['remarks']) && is_string($data['remarks']) ? trim($data['remarks']) : null;

        return [
            'attributes' => [
                'user_id'     => $user->id,
                'wishlist_id' => $wishlistId,
                'amount'      => round((float) $data['amount'], 2),
                'remarks'     => $remarks !== '' ? $remarks : null,
            ],
        ];
    }

    private function scopedQuery(string $entity, User $user): Builder
    {
        $modelClass = self::ENTITY_MODELS[$entity];
        $query = $modelClass::query();

        if ($entity === 'budget_items') {
            return $query->whereHas('budget', static function (Builder $q) use ($user): void {
                $q->withTrashed()->where('user_id', $user->id);
            });
        }

        if ($entity === 'wishlist_groups') {
            return $query->where(static function (Builder $q) use ($user): void {
                $q->where('user_id', $user->id)->orWhereNull('user_id');
            });
        }

        return $query->where('user_id', $user->id);
    }

    private function belongsToUser(string $entity, Model $model, User $user): bool
    {
        if ($entity === 'budget_items') {
            /** @var BudgetItem $model */
            $budget = Budget::withTrashed()->find($model->budget_id);

            return $budget !== null && (int) $budget->user_id === (int) $user->id;
        }

        if ($entity === 'wishlist_groups') {
            return $model->user_id === null || (int) $model->user_id === (int) $user->id;
        }

        return (int) $model->user_id === (int) $user->id;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function resolveId(string $modelClass, string $uuid, User $user): ?int
    {
        return $modelClass::where('uuid', strtolower($uuid))
            ->where('user_id', $user->id)
            ->value('id');
    }

    private function resolveBudgetItemId(string $uuid, User $user): ?int
    {
        return BudgetItem::where('uuid', strtolower($uuid))
            ->whereHas('budget', static function (Builder $q) use ($user): void {
                $q->where('user_id', $user->id);
            })
            ->value('id');
    }

    private function serializeRecord(string $entity, Model $model): array
    {
        $base = [
            'uuid'       => $model->uuid,
            'version'    => (int) $model->version,
            'updated_at' => $this->formatIsoUtc($model->updated_at),
            'deleted_at' => $this->formatIsoUtc($model->deleted_at),
        ];

        return match ($entity) {
            'categories' => $base + [
                'type'        => (int) $model->type,
                'name'        => $model->name,
                'color'       => $model->color,
                'icon'        => $model->icon,
                'description' => $model->description,
            ],
            'sub_categories' => $base + [
                'category_uuid' => $this->uuidFor(Category::class, $model->category_id),
                'name'          => $model->name,
                'description'   => $model->description,
            ],
            'budgets' => $base + [
                'budget_name' => $model->budget_name,
                'start_date'  => $model->start_date?->toDateString(),
                'end_date'    => $model->end_date?->toDateString(),
                'status'      => (int) $model->status,
            ],
            'budget_items' => $base + [
                'budget_uuid'       => $this->uuidFor(Budget::class, $model->budget_id),
                'category_uuid'     => $this->uuidFor(Category::class, $model->category_id),
                'sub_category_uuid' => $this->uuidFor(SubCategory::class, $model->sub_category_id),
                'item_name'         => $model->item_name,
                'amount'            => number_format((float) $model->amount, 2, '.', ''),
                'description'       => $model->description,
                'tag'               => $model->tag,
            ],
            'wishlist_groups' => $base + [
                'name'             => $model->name,
                'type'             => $model->type !== null ? (int) $model->type : null,
                'target_date'      => $model->target_date?->toDateString(),
                'notes'            => $model->notes,
                'is_active'        => (bool) $model->is_active,
                'budget_uuid'      => $this->uuidFor(Budget::class, $model->budget_id),
                'category_uuid'    => $this->uuidFor(Category::class, $model->category_id),
                'budget_item_uuid' => $this->uuidFor(BudgetItem::class, $model->budget_item_id),
            ],
            'transactions' => $base + [
                'type'             => (int) $model->type,
                'amount'           => number_format((float) $model->amount, 2, '.', ''),
                'date'             => $model->date?->toDateString(),
                'description'      => $model->description,
                'category_uuid'    => $this->uuidFor(Category::class, $model->category_id),
                'budget_uuid'      => $this->uuidFor(Budget::class, $model->budget_id),
                'budget_item_uuid' => $this->uuidFor(BudgetItem::class, $model->budget_item_id),
            ],
            'wishlists' => $base + [
                'type'                 => (int) $model->type,
                'item'                 => $model->item,
                'category'             => (int) $model->category,
                'wishlist_category_id' => $model->wishlist_category_id !== null ? (int) $model->wishlist_category_id : null,
                'priority'             => (int) $model->priority,
                'status'               => (int) $model->status,
                'estimated_cost'       => number_format((float) $model->estimated_cost, 2, '.', ''),
                'saved_amount'         => number_format((float) $model->saved_amount, 2, '.', ''),
                'actual_cost'          => $model->actual_cost !== null ? number_format((float) $model->actual_cost, 2, '.', '') : null,
                'target_date'          => $model->target_date?->toDateString(),
                'end_date'             => $model->end_date?->toDateString(),
                'completed_at'         => $model->completed_at?->toDateString(),
                'notes'                => $model->notes,
                'wishlist_group_uuid'  => $this->uuidFor(WishlistGroup::class, $model->wishlist_group_id),
                'expense_uuid'         => $this->uuidFor(Transaction::class, $model->expense_id),
            ],
            'wishlist_savings' => $base + [
                'wishlist_uuid' => $this->uuidFor(Wishlist::class, $model->wishlist_id),
                'amount'        => number_format((float) $model->amount, 2, '.', ''),
                'remarks'       => $model->remarks,
                'created_at'    => $this->formatIsoUtc($model->created_at),
            ],
        };
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function uuidFor(string $modelClass, ?int $id): ?string
    {
        if (! $id) {
            return null;
        }

        return $modelClass::withTrashed()->whereKey($id)->value('uuid');
    }

    private function formatIsoUtc(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        return Carbon::parse($value)->utc()->format('Y-m-d\TH:i:s.u\Z');
    }

    private function encodeCursor(array $data): string
    {
        return base64_encode((string) json_encode($data, JSON_UNESCAPED_SLASHES));
    }

    private function decodeCursor(?string $cursor): ?array
    {
        if (! $cursor) {
            return null;
        }

        $decoded = base64_decode($cursor, true);
        if ($decoded === false) {
            return null;
        }

        $json = json_decode($decoded, true);

        return is_array($json) ? $json : null;
    }
}
