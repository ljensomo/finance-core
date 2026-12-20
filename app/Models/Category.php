<?php

namespace App\Models;

use App\Models\Concerns\HasSyncMetadata;
use App\Support\SyncContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use SoftDeletes, HasSyncMetadata;

    protected $fillable = [
        'type',
        'name',
        'description',
        'user_id'
    ];

    protected $casts = [
        'type'    => 'integer',
        'version' => 'integer',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Category $category): void {
            if (SyncContext::isApplyingSync() || $category->isForceDeleting()) {
                return;
            }

            SubCategory::where('category_id', $category->id)->each(fn (SubCategory $sub) => $sub->delete());
            BudgetItem::where('category_id', $category->id)->each(fn (BudgetItem $item) => $item->delete());
            Transaction::where('category_id', $category->id)->each(function (Transaction $tx): void {
                $tx->category_id = null;
                $tx->save();
            });
        });
    }
}
