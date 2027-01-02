<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleCalendarConnection extends Model
{
    protected $fillable = [
        'user_id',
        'google_email',
        'calendar_id',
        'calendar_summary',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'last_synced_at',
    ];

    protected $hidden = [
        'access_token',
        'refresh_token',
    ];

    protected $casts = [
        'user_id'          => 'integer',
        'access_token'     => 'encrypted',
        'refresh_token'    => 'encrypted',
        'token_expires_at' => 'datetime',
        'last_synced_at'   => 'datetime',
    ];

    public function isConnected(): bool
    {
        return !empty($this->access_token) || !empty($this->refresh_token);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
