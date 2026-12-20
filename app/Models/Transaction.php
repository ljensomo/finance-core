<?php

namespace App\Models;

use App\Models\Concerns\HasSyncMetadata;
use App\Support\SyncContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use SoftDeletes, HasSyncMetadata;

    protected $fillable = [
        'type',
        'amount',
        'date',
        'description',
        'category_id',
        'user_id',
        'budget_id',
        'budget_item_id',
    ];

    protected $appends = [
        'formatted_date'
    ];

    protected $casts = [
        'type'    => 'integer',
        'amount'  => 'decimal:2',
        'date'    => 'date',
        'version' => 'integer',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Transaction $transaction): void {
            if (SyncContext::isApplyingSync() || $transaction->isForceDeleting()) {
                return;
            }

            Wishlist::where('expense_id', $transaction->id)->each(function (Wishlist $wishlist): void {
                $wishlist->expense_id = null;
                $wishlist->save();
            });
        });
    }

    /**
     * Get the category that owns the transaction.
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the budget associated with the transaction.
     */
    public function budget()
    {
        return $this->belongsTo(Budget::class);
    }

    /**
     * Get the specific budget item (tag) associated with the transaction.
     */
    public function budgetItem()
    {
        return $this->belongsTo(BudgetItem::class, 'budget_item_id');
    }

    public function getFormattedDateAttribute(): string{
        if (!$this->date) {
            return '';
        }

        if ($this->date->isToday()) {
            return 'Today';
        }

        if ($this->date->isYesterday()) {
            return 'Yesterday';
        }

        return $this->date->format('M d, Y');
    }
}
