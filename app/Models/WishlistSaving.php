<?php

namespace App\Models;

use App\Models\Concerns\HasSyncMetadata;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WishlistSaving extends Model
{
    use SoftDeletes, HasSyncMetadata;

    protected $fillable = [
        'wishlist_id',
        'user_id',
        'amount',
        'remarks',
    ];

    protected $appends = [
        'formatted_created_at',
    ];

    protected $casts = [
        'amount'  => 'decimal:2',
        'version' => 'integer',
    ];

    public function wishlist(): BelongsTo
    {
        return $this->belongsTo(Wishlist::class);
    }

    public function getFormattedCreatedAtAttribute(): string
    {
        if (!$this->created_at) {
            return '';
        }

        if ($this->created_at->isToday()) {
            return 'Today at ' . $this->created_at->format('g:i A');
        }

        if ($this->created_at->isYesterday()) {
            return 'Yesterday at ' . $this->created_at->format('g:i A');
        }

        return $this->created_at->format('M d, Y • g:i A');
    }
}
