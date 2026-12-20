<?php

namespace App\Models;

use App\Models\Concerns\HasSyncMetadata;
use App\Support\SyncContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class WishlistGroup extends Model
{
    use SoftDeletes, HasSyncMetadata;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'target_date',
        'notes',
        'is_active',
        'budget_id',
        'category_id',
        'budget_item_id',
    ];

    protected $casts = [
        'type'        => 'integer',
        'target_date' => 'date',
        'is_active'   => 'boolean',
        'version'     => 'integer',
    ];

    protected static function booted(): void
    {
        static::deleting(function (WishlistGroup $group): void {
            if (SyncContext::isApplyingSync() || $group->isForceDeleting()) {
                return;
            }

            Wishlist::where('wishlist_group_id', $group->id)->each(function (Wishlist $wishlist): void {
                $wishlist->wishlist_group_id = null;
                $wishlist->save();
            });
        });
    }

    public function scopeActive($query)
    {
        if (Schema::hasColumn('wishlist_groups', 'is_active')) {
            return $query->where('is_active', true);
        }

        return $query;
    }

    public function items(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'wishlist_group_id');
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function budgetItem(): BelongsTo
    {
        return $this->belongsTo(BudgetItem::class);
    }

    /**
     * Create, update, or remove the linked BudgetItem for this wishlist group.
     */
    public function syncBudgetItem(?int $fallbackUserId = null): ?BudgetItem
    {
        if (! Schema::hasColumn('wishlist_groups', 'budget_id')) {
            return null;
        }

        $ownerId = $this->user_id ?? $fallbackUserId;

        if (! $this->budget_id) {
            if ($this->budget_item_id) {
                BudgetItem::whereKey($this->budget_item_id)->delete();
                $this->budget_item_id = null;
                $this->save();
            }

            return null;
        }

        $categoryId = $this->category_id;
        if (! $categoryId && $ownerId) {
            $categoryId = Category::where('user_id', $ownerId)
                ->orderByRaw('CASE WHEN type = 2 THEN 0 ELSE 1 END')
                ->orderBy('id')
                ->value('id');
        }

        if (! $categoryId) {
            throw new \RuntimeException('Please create at least one category before tagging a budget source.');
        }

        $itemsQuery = $this->items()->orderBy('priority')->orderBy('id');
        if ($ownerId) {
            $itemsQuery->where('user_id', $ownerId);
        }
        $items = $itemsQuery->get();

        $totalAmount = 0.0;
        $listItemsHtml = '';

        foreach ($items as $item) {
            $cost = (int) $item->status === Wishlist::STATUS_DONE
                ? (float) ($item->actual_cost ?? $item->estimated_cost ?? 0)
                : (float) ($item->estimated_cost ?? 0);

            $totalAmount += $cost;
            $listItemsHtml .= '<li>' . e($item->item) . ' (₱' . number_format($cost, 2) . ')</li>';
        }

        $description = $items->isNotEmpty()
            ? '<ul>' . $listItemsHtml . '</ul>'
            : '<p>No wishlist items in this group yet.</p>';

        $slugTag = trim((string) preg_replace('/[\s\W]+/', '_', mb_strtolower($this->name)), '_');

        $budgetItem = $this->budget_item_id
            ? BudgetItem::find($this->budget_item_id)
            : null;

        if (! $budgetItem) {
            $budgetItem = new BudgetItem();
        }

        $budgetItem->fill([
            'budget_id'   => $this->budget_id,
            'item_name'   => $this->name,
            'category_id' => $categoryId,
            'amount'      => round($totalAmount, 2),
            'description' => $description,
            'tag'         => $slugTag !== '' ? $slugTag : null,
        ]);
        $budgetItem->save();

        $dirty = false;
        if ((int) $this->budget_item_id !== (int) $budgetItem->id) {
            $this->budget_item_id = $budgetItem->id;
            $dirty = true;
        }
        if ((int) $this->category_id !== (int) $categoryId) {
            $this->category_id = $categoryId;
            $dirty = true;
        }
        if (! $this->user_id && $ownerId) {
            $this->user_id = $ownerId;
            $dirty = true;
        }
        if ($dirty) {
            $this->save();
        }

        return $budgetItem;
    }
}
