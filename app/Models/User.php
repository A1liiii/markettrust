<?php

namespace App\Models;

use App\Services\CatalogCacheService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'user_id';

    protected $authPasswordName = 'password_hash';

    protected ?bool $cachedHasListings = null;

    protected ?int $cachedWishlistCount = null;

    protected ?int $cachedSellerTransactionsCount = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'email',
        'password_hash',
        'google_id',
        'avatar_url',
        'email_verified_at',
        'account_type',
        'account_status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    /**
     * Get the password for authentication.
     */
    public function getAuthPassword(): ?string
    {
        return $this->password_hash;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_hash' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->account_type === 'ADMIN';
    }

    public function isActive(): bool
    {
        return $this->account_status === 'ACTIVE';
    }

    public function hasPassword(): bool
    {
        return ! empty($this->password_hash);
    }

    /**
     * Palet 13 warna gradien kontras tinggi untuk avatar default berbasis inisial (A-Z terbagi merata 2 huruf per warna).
     *
     * @var list<array{name: string, from: string, to: string}>
     */
    public const AVATAR_PALETTE = [
        ['name' => 'indigo', 'from' => '#4f46e5', 'to' => '#6366f1'],
        ['name' => 'rose', 'from' => '#e11d48', 'to' => '#f43f5e'],
        ['name' => 'emerald', 'from' => '#047857', 'to' => '#10b981'],
        ['name' => 'orange', 'from' => '#c2410c', 'to' => '#ea580c'],
        ['name' => 'sky', 'from' => '#0369a1', 'to' => '#0ea5e9'],
        ['name' => 'violet', 'from' => '#6d28d9', 'to' => '#8b5cf6'],
        ['name' => 'teal', 'from' => '#0f766e', 'to' => '#14b8a6'],
        ['name' => 'fuchsia', 'from' => '#a21caf', 'to' => '#d946ef'],
        ['name' => 'blue', 'from' => '#1d4ed8', 'to' => '#3b82f6'],
        ['name' => 'red', 'from' => '#b91c1c', 'to' => '#ef4444'],
        ['name' => 'cyan', 'from' => '#0e7490', 'to' => '#06b6d4'],
        ['name' => 'pink', 'from' => '#be185d', 'to' => '#ec4899'],
        ['name' => 'amber', 'from' => '#b45309', 'to' => '#d97706'],
    ];

    /**
     * Ambil inisial satu huruf kapital dari username.
     */
    public static function resolveAvatarInitial(?string $username, string $fallback = 'U'): string
    {
        $cleaned = ltrim(trim((string) $username), '@');

        if ($cleaned === '') {
            $fallbackCleaned = trim($fallback);

            return mb_strtoupper(mb_substr($fallbackCleaned !== '' ? $fallbackCleaned : 'U', 0, 1, 'UTF-8'), 'UTF-8');
        }

        return mb_strtoupper(mb_substr($cleaned, 0, 1, 'UTF-8'), 'UTF-8');
    }

    /**
     * Tentukan palet warna avatar secara deterministik berdasarkan inisial username.
     *
     * @return array{name: string, from: string, to: string, style: string}
     */
    public static function resolveAvatarColor(?string $username, string $fallback = 'U'): array
    {
        $initial = self::resolveAvatarInitial($username, $fallback);
        $count = count(self::AVATAR_PALETTE);
        $code = ord($initial);

        if ($code >= 65 && $code <= 90) {
            $index = ($code - 65) % $count;
        } elseif ($code >= 48 && $code <= 57) {
            $index = (($code - 48) + 26) % $count;
        } else {
            $index = $code % $count;
        }

        $palette = self::AVATAR_PALETTE[$index];

        return [
            'name' => $palette['name'],
            'from' => $palette['from'],
            'to' => $palette['to'],
            'style' => "background: linear-gradient(135deg, {$palette['from']}, {$palette['to']});",
        ];
    }

    /**
     * Accessor untuk avatar_url agar selalu mengembalikan URL yang valid (Google URL atau asset lokal).
     */
    public function getAvatarUrlAttribute(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        return asset(ltrim($value, '/'));
    }

    /**
     * Inisial huruf pertama username untuk avatar default.
     */
    public function getAvatarInitialAttribute(): string
    {
        return self::resolveAvatarInitial($this->username);
    }

    /**
     * Palet warna deterministik berdasarkan inisial username.
     *
     * @return array{name: string, from: string, to: string, style: string}
     */
    public function getAvatarColorAttribute(): array
    {
        return self::resolveAvatarColor($this->username);
    }

    /**
     * Gaya CSS linear-gradient latar avatar default berdasarkan inisial username.
     */
    public function getAvatarStyleAttribute(): string
    {
        return $this->avatar_color['style'];
    }

    /**
     * Hitung total poin reputasi dari riwayat event.
     */
    public function getReputationPointsAttribute(): int
    {
        if (array_key_exists('reputation_points_sum', $this->attributes)) {
            return (int) ($this->attributes['reputation_points_sum'] ?? 0);
        }

        return (int) $this->reputationEvents()->sum('points_delta');
    }

    /**
     * Dapatkan status reputasi legitimasi akun.
     * Hanya bernilai LEGIT atau PROBLEMATIC jika terdapat penetapan status sah di reputation_events.
     * Mengembalikan 'UNREVIEWED' jika belum pernah ditinjau atau belum ada peristiwa evaluasi.
     */
    public function getReputationStatusAttribute(): string
    {
        $lastEvent = $this->reputationEvents()
            ->whereNotNull('new_status')
            ->latest('reputation_event_id')
            ->first();

        if ($lastEvent && in_array($lastEvent->new_status, ['LEGIT', 'PROBLEMATIC'], true)) {
            return $lastEvent->new_status;
        }

        return 'UNREVIEWED';
    }

    /**
     * Total transaksi selesai (baik sebagai buyer maupun seller).
     */
    public function getCompletedTransactionsCountAttribute(): int
    {
        return Transaction::query()
            ->whereHas('agreement', function ($query) {
                $query->where('buyer_id', $this->user_id)
                    ->orWhere('seller_id', $this->user_id);
            })
            ->where('status', 'COMPLETED')
            ->count();
    }

    /**
     * Transaksi selesai sebagai Seller (mendukung nilai preloaded & memoization in-request bebas N+1).
     */
    public function getSellerTransactionsCountAttribute(): int
    {
        if (array_key_exists('preloaded_seller_transactions_count', $this->attributes)) {
            return (int) $this->attributes['preloaded_seller_transactions_count'];
        }

        if ($this->cachedSellerTransactionsCount !== null) {
            return $this->cachedSellerTransactionsCount;
        }

        return $this->cachedSellerTransactionsCount = Transaction::query()
            ->whereHas('agreement', fn ($query) => $query->where('seller_id', $this->user_id))
            ->where('status', 'COMPLETED')
            ->count();
    }

    /**
     * Transaksi selesai sebagai Buyer.
     */
    public function getBuyerTransactionsCountAttribute(): int
    {
        return Transaction::query()
            ->whereHas('agreement', fn ($query) => $query->where('buyer_id', $this->user_id))
            ->where('status', 'COMPLETED')
            ->count();
    }

    /**
     * Total transaksi aktif yang sedang berjalan.
     */
    public function getActiveTransactionsCountAttribute(): int
    {
        return Transaction::query()
            ->whereHas('agreement', function ($query) {
                $query->where('buyer_id', $this->user_id)
                    ->orWhere('seller_id', $this->user_id);
            })
            ->whereIn('status', [
                'WAITING_PAYMENT',
                'PAID',
                'DELIVERED',
                'CONFIRMED',
                'DISPUTED',
            ])
            ->count();
    }

    /**
     * Total listing marketplace yang aktif dijual.
     */
    public function getActiveListingsCountAttribute(): int
    {
        return $this->listings()->where('status', 'ACTIVE')->count();
    }

    /**
     * Total postingan forum komunitas yang aktif.
     */
    public function getForumPostsCountAttribute(): int
    {
        return $this->forumPosts()->where('status', 'ACTIVE')->count();
    }

    public function hasListings(): bool
    {
        if ($this->cachedHasListings !== null) {
            return $this->cachedHasListings;
        }

        if ($this->relationLoaded('listings')) {
            return $this->cachedHasListings = $this->listings->isNotEmpty();
        }

        return $this->cachedHasListings = (bool) Cache::remember(
            CatalogCacheService::userHasListingsKey((int) $this->user_id),
            60,
            fn (): bool => $this->listings()->exists()
        );
    }

    /**
     * Total produk digital yang tersimpan di wishlist milik pengguna (ter-cache 60 detik).
     */
    public function wishlistCount(): int
    {
        if ($this->user_id === null) {
            return 0;
        }

        if ($this->cachedWishlistCount !== null) {
            return $this->cachedWishlistCount;
        }

        if ($this->relationLoaded('wishlists')) {
            return $this->cachedWishlistCount = $this->wishlists->count();
        }

        return $this->cachedWishlistCount = (int) Cache::remember(
            CatalogCacheService::userWishlistCountKey((int) $this->user_id),
            60,
            fn (): int => $this->wishlists()->count()
        );
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'user_id', 'user_id');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'seller_id', 'user_id');
    }

    public function forumPosts(): HasMany
    {
        return $this->hasMany(ForumPost::class, 'author_id', 'user_id');
    }

    public function forumComments(): HasMany
    {
        return $this->hasMany(ForumComment::class, 'author_id', 'user_id');
    }

    public function forumLikes(): HasMany
    {
        return $this->hasMany(ForumLike::class, 'user_id', 'user_id');
    }

    public function buyerAgreements(): HasMany
    {
        return $this->hasMany(Agreement::class, 'buyer_id', 'user_id');
    }

    public function sellerAgreements(): HasMany
    {
        return $this->hasMany(Agreement::class, 'seller_id', 'user_id');
    }

    public function createdAgreements(): HasMany
    {
        return $this->hasMany(Agreement::class, 'created_by', 'user_id');
    }

    public function complaintsRaised(): HasMany
    {
        return $this->hasMany(Complaint::class, 'raised_by', 'user_id');
    }

    public function accountReportsReceived(): HasMany
    {
        return $this->hasMany(AccountReport::class, 'reported_user_id', 'user_id');
    }

    public function accountReportsMade(): HasMany
    {
        return $this->hasMany(AccountReport::class, 'reporter_id', 'user_id');
    }

    public function reputationEvents(): HasMany
    {
        return $this->hasMany(ReputationEvent::class, 'user_id', 'user_id');
    }

    public function latestReputationStatusEvent(): HasOne
    {
        return $this->hasOne(ReputationEvent::class, 'user_id', 'user_id')
            ->ofMany(['reputation_event_id' => 'max'], function ($query): void {
                $query->whereNotNull('new_status');
            });
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id', 'user_id');
    }

    public function evidenceFiles(): HasMany
    {
        return $this->hasMany(EvidenceFile::class, 'uploaded_by', 'user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id', 'user_id');
    }

    public function payoutAccounts(): HasMany
    {
        return $this->hasMany(SellerPayoutAccount::class, 'seller_id', 'user_id');
    }

    public function activePayoutAccount(): HasOne
    {
        return $this->hasOne(SellerPayoutAccount::class, 'seller_id', 'user_id')->where('is_active', true);
    }

    public function keepObligations(): HasMany
    {
        return $this->hasMany(KeepObligation::class, 'seller_id', 'user_id');
    }

    public function cancellationsRequested(): HasMany
    {
        return $this->hasMany(TransactionCancellation::class, 'requested_by', 'user_id');
    }
}
