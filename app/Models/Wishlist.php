<?php

namespace App\Models;

use App\Services\CatalogCacheService;
use Database\Factories\WishlistFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class Wishlist extends Model
{
    /** @use HasFactory<WishlistFactory> */
    use HasFactory;

    protected $table = 'wishlists';

    protected $primaryKey = 'wishlist_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'listing_id',
    ];

    protected static function booted(): void
    {
        $invalidate = static function (self $wishlist): void {
            Cache::forget(CatalogCacheService::userWishlistCountKey((int) $wishlist->user_id));
        };

        static::created($invalidate);
        static::deleted($invalidate);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id', 'listing_id');
    }
}
