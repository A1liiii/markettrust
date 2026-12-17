<?php

namespace App\Models;

use App\Contracts\Services\FeeCalculationServiceInterface;
use App\Services\CatalogCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Listing extends Model
{
    use HasFactory;

    protected $table = 'listings';

    protected $primaryKey = 'listing_id';

    protected $fillable = [
        'seller_id',
        'variant_id',
        'title',
        'description',
        'price',
        'delivery_method',
        'estimated_delivery_value',
        'estimated_delivery_unit',
        'status',
        'image_urls',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'estimated_delivery_value' => 'integer',
            'image_urls' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $invalidate = static function (self $listing): void {
            Cache::forget(CatalogCacheService::userHasListingsKey((int) $listing->seller_id));
            Cache::forget(CatalogCacheService::KEY_HOME_STATS);
        };

        static::created($invalidate);
        static::deleted($invalidate);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id', 'user_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id', 'variant_id');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'listing_id', 'listing_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'listing_id', 'listing_id');
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'listing_id', 'listing_id');
    }

    /**
     * Scope query untuk listing milik seller tertentu.
     */
    public function scopeForSeller($query, int $sellerId)
    {
        return $query->where('seller_id', $sellerId);
    }

    /**
     * Scope query untuk listing berstatus aktif.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'ACTIVE');
    }

    /**
     * Format estimasi durasi penyerahan ke teks ramah pengguna (contoh: "30 Menit", "2 Jam").
     */
    public function getEstimatedDeliveryFormattedAttribute(): string
    {
        $unitLabel = match ($this->estimated_delivery_unit) {
            'MINUTE' => 'Menit',
            'HOUR' => 'Jam',
            'DAY' => 'Hari',
            default => $this->estimated_delivery_unit,
        };

        return "{$this->estimated_delivery_value} {$unitLabel}";
    }

    /**
     * Periksa apakah listing dimiliki oleh pengguna tertentu.
     */
    public function isOwnedBy(User|int $user): bool
    {
        $userId = $user instanceof User ? $user->user_id : $user;

        return $this->seller_id === $userId;
    }

    /**
     * Dapatkan URL gambar sampul utama listing.
     */
    public function getCoverImageUrlAttribute(): ?string
    {
        $all = $this->all_image_urls;

        return ! empty($all) ? $all[0] : null;
    }

    /**
     * Dapatkan seluruh URL gambar yang valid.
     *
     * @return list<string>
     */
    public function getAllImageUrlsAttribute(): array
    {
        if (! is_array($this->image_urls) || empty($this->image_urls)) {
            return [];
        }

        return array_values(array_map(function ($url) {
            $url = trim((string) $url);
            if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://') || str_starts_with($url, '//')) {
                return $url;
            }
            if (str_starts_with($url, '/')) {
                return $url;
            }

            return '/storage/'.ltrim($url, '/');
        }, $this->image_urls));
    }

    /**
     * Konversi durasi estimasi penyerahan ke total menit.
     */
    public function getEstimatedMinutesAttribute(): int
    {
        return match ($this->estimated_delivery_unit) {
            'HOUR' => $this->estimated_delivery_value * 60,
            'DAY' => $this->estimated_delivery_value * 1440,
            default => $this->estimated_delivery_value,
        };
    }

    /**
     * Scope pencarian kata kunci secara case-insensitive pada judul, deskripsi, varian, dan produk.
     */
    public function scopeSearchKeyword(Builder $query, ?string $keyword): Builder
    {
        $normalized = mb_strtolower(trim((string) $keyword), 'UTF-8');

        if ($normalized === '') {
            return $query;
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $normalized);
        $pattern = "%{$escaped}%";

        return $query->where(function (Builder $sub) use ($pattern): void {
            $sub->whereRaw('LOWER(title) LIKE ?', [$pattern])
                ->orWhereRaw('LOWER(description) LIKE ?', [$pattern])
                ->orWhereHas('variant', function (Builder $vq) use ($pattern): void {
                    $vq->whereRaw('LOWER(variant_name) LIKE ?', [$pattern])
                        ->orWhereHas('product', fn (Builder $pq) => $pq->whereRaw('LOWER(product_name) LIKE ?', [$pattern]));
                });
        });
    }

    /**
     * Total harga yang dibayar oleh pembeli (harga seller + fee layanan).
     */
    public function getBuyerTotalAttribute(): float
    {
        $feeService = app(FeeCalculationServiceInterface::class);

        return $feeService->calculateForMarketplace((float) $this->price)->buyerTotal;
    }
}
