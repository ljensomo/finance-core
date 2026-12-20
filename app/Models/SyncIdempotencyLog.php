<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncIdempotencyLog extends Model
{
    protected $fillable = [
        'user_id',
        'device_id',
        'idempotency_key',
        'status_code',
        'response_json',
    ];

    protected $casts = [
        'status_code' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
