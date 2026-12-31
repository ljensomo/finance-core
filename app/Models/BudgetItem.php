<?php

namespace App\Models;

use App\Models\Concerns\HasSyncMetadata;
use App\Support\SyncContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BudgetItem extends Model
{
    use SoftDeletes, HasSyncMetadata;

    protected $fillable = [
        'budget_id',
        'item_name',
        'category_id',
        'sub_category_id',
        'amount',
        'description',
        'tag',
        'is_recurring',
        'recurrence_frequency',
        'recurrence_end_date',
        'recurring_source_id',
    ];

    protected $casts = [
        'amount'              => 'decimal:2',
        'version'             => 'integer',
        'is_recurring'        => 'boolean',
        'recurrence_end_date' => 'date:Y-m-d',
        'recurring_source_id' => 'integer',
    ];

    protected static function booted(): void
    {
        static::deleting(function (BudgetItem $budgetItem): void {
            if (SyncContext::isApplyingSync() || $budgetItem->isForceDeleting()) {
                return;
            }

            Transaction::where('budget_item_id', $budgetItem->id)->each(function (Transaction $tx): void {
                $tx->budget_item_id = null;
                $tx->save();
            });

            WishlistGroup::where('budget_item_id', $budgetItem->id)->each(function (WishlistGroup $group): void {
                $group->budget_id = null;
                $group->category_id = null;
                $group->budget_item_id = null;
                $group->save();
            });

            self::where('recurring_source_id', $budgetItem->id)->each(function (BudgetItem $child): void {
                $child->recurring_source_id = null;
                $child->save();
            });
        });
    }

    public function recurringSource()
    {
        return $this->belongsTo(BudgetItem::class, 'recurring_source_id');
    }

    public function recurringClones()
    {
        return $this->hasMany(BudgetItem::class, 'recurring_source_id');
    }

    public function budget()
    {
        return $this->belongsTo(Budget::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'budget_item_id');
    }

    public function category(){
        return $this->belongsTo(Category::class);
    }

    public function subCategory(){
        return $this->belongsTo(SubCategory::class);
    }
}
