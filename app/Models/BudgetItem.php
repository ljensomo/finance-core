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
    ];

    protected $casts = [
        'amount'  => 'decimal:2',
        'version' => 'integer',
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
        });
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
