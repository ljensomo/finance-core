<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WishlistCategory extends Model
{
    use SoftDeletes;

    protected $table = 'wishlist_categories';

    protected $fillable = [
        'name',
        'type',
        'icon',
        'status',
    ];

    protected $casts = [
        'type'   => 'integer',
        'status' => 'integer',
    ];

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class, 'category');
    }
}
