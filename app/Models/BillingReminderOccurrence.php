<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingReminderOccurrence extends Model
{
    protected $fillable = [
        'billing_reminder_id',
        'user_id',
        'occurrence_date',
        'status',
        'paid_at',
        'transaction_id',
    ];

    protected $casts = [
        'billing_reminder_id' => 'integer',
        'user_id'             => 'integer',
        'occurrence_date'     => 'date:Y-m-d',
        'paid_at'             => 'datetime',
        'transaction_id'      => 'integer',
    ];

    public function billingReminder()
    {
        return $this->belongsTo(BillingReminder::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }
}
