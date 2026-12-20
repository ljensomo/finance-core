<?php

namespace App\Models;

use App\Models\Concerns\HasSyncMetadata;
use App\Support\SyncContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Budget extends Model
{
    use SoftDeletes, HasSyncMetadata;

    protected $appends = [
        'remaining',
        'formatted_start_date',
        'formatted_end_date'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'status'     => 'integer',
        'version'    => 'integer',
    ];

    protected $fillable = [
        'budget_name',
        'start_date',
        'end_date',
        'user_id'
    ];

    protected static function booted(): void
    {
        static::deleting(function (Budget $budget): void {
            if (SyncContext::isApplyingSync() || $budget->isForceDeleting()) {
                return;
            }

            $budget->budgetItems()->each(fn (BudgetItem $item) => $item->delete());

            Transaction::where('budget_id', $budget->id)->each(function (Transaction $tx): void {
                $tx->budget_id = null;
                $tx->budget_item_id = null;
                $tx->save();
            });

            WishlistGroup::where('budget_id', $budget->id)->each(function (WishlistGroup $group): void {
                $group->budget_id = null;
                $group->category_id = null;
                $group->budget_item_id = null;
                $group->save();
            });
        });
    }

    public function budgetItems(){
        return $this->hasMany(BudgetItem::class);
    }

    public function transactions(){
        return $this->hasMany(Transaction::class, 'user_id', 'user_id');
    }

    public function getRemainingAttribute(){
        $budgeted = $this->budget ?? 0;
        $actual = $this->actual ?? 0;
        return $budgeted - $actual;
    }

    public function getFormattedStartDateAttribute(): string{
        if (!$this->start_date) {
            return '';
        }

        if ($this->start_date->isToday()) {
            return 'Today';
        }

        if ($this->start_date->isYesterday()) {
            return 'Yesterday';
        }

        return $this->start_date->format('M d, Y');
    }

    public function getFormattedEndDateAttribute(): string{
        if (!$this->end_date) {
            return '';
        }

        if ($this->end_date->isToday()) {
            return 'Today';
        }

        if ($this->end_date->isYesterday()) {
            return 'Yesterday';
        }

        return $this->end_date->format('M d, Y');
    }
}
