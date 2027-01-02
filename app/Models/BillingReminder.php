<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BillingReminder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'notes',
        'amount',
        'billing_type',
        'due_date',
        'recurrence_frequency',
        'recurrence_end_date',
        'reminder_days_before',
        'is_active',
        'sync_to_google',
        'google_event_id',
        'last_synced_at',
        'sync_error',
    ];

    protected $casts = [
        'user_id'              => 'integer',
        'category_id'          => 'integer',
        'amount'               => 'decimal:2',
        'due_date'             => 'date:Y-m-d',
        'recurrence_end_date'  => 'date:Y-m-d',
        'reminder_days_before' => 'integer',
        'is_active'            => 'boolean',
        'sync_to_google'       => 'boolean',
        'last_synced_at'       => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function occurrences()
    {
        return $this->hasMany(BillingReminderOccurrence::class);
    }
}
