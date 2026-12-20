<?php

namespace App\Models;

use App\Models\Concerns\HasSyncMetadata;
use App\Support\SyncContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubCategory extends Model
{
    use SoftDeletes, HasSyncMetadata;

    protected $fillable = [
        'user_id',
        'category_id',
        'name',
        'description',
    ];

    protected $casts = [
        'version' => 'integer',
    ];

    public function category(){
        return $this->belongsTo(Category::class);
    }

    protected static function booted(): void
    {
        static::deleting(function (SubCategory $subCategory): void {
            if (SyncContext::isApplyingSync() || $subCategory->isForceDeleting()) {
                return;
            }

            BudgetItem::where('sub_category_id', $subCategory->id)->each(function (BudgetItem $item): void {
                $item->sub_category_id = null;
                $item->save();
            });
        });
    }
}
