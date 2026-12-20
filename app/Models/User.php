<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'pin',
        'profile_photo',
    ];

    protected $appends = [
        'profile_photo_url',
        'initials',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'pin',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'pin' => 'hashed',
        ];
    }

    public function hasPin(): bool
    {
        return !empty($this->pin);
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        $path = $this->profile_photo ?? null;
        if (! $path) {
            return null;
        }

        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');
        if (! file_exists(public_path($cleanPath))) {
            return null;
        }

        $version = $this->updated_at ? $this->updated_at->timestamp : time();

        return asset($cleanPath) . '?v=' . $version;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name));
        $initials = '';
        foreach (array_slice($parts ?: [], 0, 2) as $part) {
            if ($part !== '') {
                $initials .= mb_strtoupper(mb_substr($part, 0, 1));
            }
        }

        return $initials !== '' ? $initials : 'U';
    }
}
