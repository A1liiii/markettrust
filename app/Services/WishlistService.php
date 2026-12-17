<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WishlistService
{
    public function __construct(
        protected CatalogCacheService $catalogCache,
    ) {}

    /**
     * Tambah atau hapus listing dari wishlist pengguna secara aman dan anti-duplikasi.
     *
     * @return array{saved: bool, wishlist_count: int, message: string}
     *
     * @throws InvalidArgumentException
     */
    public function toggle(User $user, Listing $listing): array
    {
        $existing = Wishlist::query()
            ->where('user_id', $user->user_id)
            ->where('listing_id', $listing->listing_id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $this->catalogCache->forgetUserWishlistCount((int) $user->user_id);

            return [
                'saved' => false,
                'wishlist_count' => Wishlist::query()->where('user_id', $user->user_id)->count(),
                'message' => 'Produk dihapus dari daftar tersimpan.',
            ];
        }

        $this->assertCanSave($user, $listing);

        try {
            Wishlist::query()->firstOrCreate([
                'user_id' => $user->user_id,
                'listing_id' => $listing->listing_id,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Permintaan serentak telah lebih dahulu menyimpan pasangan (user_id, listing_id) yang sama
        }

        $this->catalogCache->forgetUserWishlistCount((int) $user->user_id);

        return [
            'saved' => true,
            'wishlist_count' => Wishlist::query()->where('user_id', $user->user_id)->count(),
            'message' => 'Produk berhasil disimpan ke daftar tersimpan.',
        ];
    }

    /**
     * Simpan listing ke wishlist secara idempoten (tidak membuat duplikat bila sudah ada).
     *
     * @return array{saved: bool, already_saved: bool, wishlist_count: int, message: string}
     *
     * @throws InvalidArgumentException
     */
    public function save(User $user, Listing $listing): array
    {
        $this->assertCanSave($user, $listing);

        $alreadySaved = false;

        try {
            $wishlist = Wishlist::query()->firstOrCreate([
                'user_id' => $user->user_id,
                'listing_id' => $listing->listing_id,
            ]);
            $alreadySaved = ! $wishlist->wasRecentlyCreated;
        } catch (UniqueConstraintViolationException) {
            $alreadySaved = true;
        }

        $this->catalogCache->forgetUserWishlistCount((int) $user->user_id);

        return [
            'saved' => true,
            'already_saved' => $alreadySaved,
            'wishlist_count' => Wishlist::query()->where('user_id', $user->user_id)->count(),
            'message' => $alreadySaved
                ? 'Produk ini sudah ada di daftar tersimpan Anda.'
                : 'Produk berhasil disimpan ke daftar tersimpan.',
        ];
    }

    /**
     * Hapus listing tertentu dari wishlist milik pengguna (berlaku untuk semua status listing).
     *
     * @return array{removed: bool, wishlist_count: int, message: string}
     */
    public function remove(User $user, Listing $listing): array
    {
        $existing = Wishlist::query()
            ->where('user_id', $user->user_id)
            ->where('listing_id', $listing->listing_id)
            ->first();

        $removed = false;
        if ($existing !== null) {
            $existing->delete();
            $removed = true;
        }

        $this->catalogCache->forgetUserWishlistCount((int) $user->user_id);

        return [
            'removed' => $removed,
            'wishlist_count' => Wishlist::query()->where('user_id', $user->user_id)->count(),
            'message' => $removed
                ? 'Produk dihapus dari daftar tersimpan.'
                : 'Produk tidak ditemukan pada daftar tersimpan Anda.',
        ];
    }

    /**
     * Ambil daftar produk tersimpan milik pengguna dengan filter status dan bebas N+1.
     */
    public function getUserWishlist(User $user, ?string $statusFilter = null, int $perPage = 12): LengthAwarePaginator
    {
        $query = Wishlist::query()
            ->where('user_id', $user->user_id)
            ->whereHas('listing', function ($listingQuery) use ($statusFilter): void {
                if ($statusFilter === 'available') {
                    $listingQuery->where('status', 'ACTIVE');
                } elseif ($statusFilter === 'unavailable') {
                    $listingQuery->where('status', '!=', 'ACTIVE');
                }
            })
            ->with(['listing.variant.product.category', 'listing.seller'])
            ->latest('wishlist_id');

        $paginator = $query->paginate($perPage)->withQueryString();

        // Preload jumlah transaksi selesai tiap penjual dalam 1 query GROUP BY (bebas N+1)
        $items = $paginator->items();
        $sellerIds = [];
        foreach ($items as $wishlistItem) {
            $sellerId = $wishlistItem->listing?->seller_id;
            if ($sellerId) {
                $sellerIds[(int) $sellerId] = true;
            }
        }

        if (! empty($sellerIds)) {
            $soldCounts = DB::table('transactions')
                ->join('agreements', 'agreements.agreement_id', '=', 'transactions.agreement_id')
                ->whereIn('agreements.seller_id', array_keys($sellerIds))
                ->where('transactions.status', 'COMPLETED')
                ->selectRaw('agreements.seller_id, COUNT(*) as total')
                ->groupBy('agreements.seller_id')
                ->pluck('total', 'seller_id');

            foreach ($items as $wishlistItem) {
                $seller = $wishlistItem->listing?->seller;
                if ($seller !== null) {
                    $seller->setAttribute(
                        'preloaded_seller_transactions_count',
                        (int) ($soldCounts[$seller->user_id] ?? 0)
                    );
                }
            }
        }

        return $paginator;
    }

    /**
     * Hitung ringkasan total item wishlist (semua, tersedia, tidak tersedia) dalam 1 query agregat.
     *
     * @return array{total: int, available: int, unavailable: int}
     */
    public function getUserWishlistSummary(User $user): array
    {
        $row = DB::table('wishlists')
            ->join('listings', 'listings.listing_id', '=', 'wishlists.listing_id')
            ->where('wishlists.user_id', $user->user_id)
            ->selectRaw("COUNT(*) as total_count, SUM(CASE WHEN listings.status = 'ACTIVE' THEN 1 ELSE 0 END) as available_count")
            ->first();

        $total = (int) ($row->total_count ?? 0);
        $available = (int) ($row->available_count ?? 0);

        return [
            'total' => $total,
            'available' => $available,
            'unavailable' => max(0, $total - $available),
        ];
    }

    /**
     * Ambil peta listing_id => true untuk daftar listing pada halaman Marketplace dalam 1 query ringan.
     *
     * @param  list<int>  $listingIds
     * @return array<int, bool>
     */
    public function getWishlistedListingIdMap(User $user, array $listingIds): array
    {
        if (empty($listingIds)) {
            return [];
        }

        $savedIds = Wishlist::query()
            ->where('user_id', $user->user_id)
            ->whereIn('listing_id', $listingIds)
            ->pluck('listing_id')
            ->all();

        $map = [];
        foreach ($savedIds as $listingId) {
            $map[(int) $listingId] = true;
        }

        return $map;
    }

    /**
     * Periksa apakah sebuah listing sudah disimpan oleh pengguna.
     */
    public function isWishlisted(User $user, Listing $listing): bool
    {
        return Wishlist::query()
            ->where('user_id', $user->user_id)
            ->where('listing_id', $listing->listing_id)
            ->exists();
    }

    /**
     * Validasi aturan bisnis penyimpanan produk ke wishlist.
     *
     * @throws InvalidArgumentException
     */
    protected function assertCanSave(User $user, Listing $listing): void
    {
        if ((int) $listing->seller_id === (int) $user->user_id) {
            throw new InvalidArgumentException('Anda tidak dapat menyimpan listing milik Anda sendiri.');
        }

        if ($listing->status !== 'ACTIVE') {
            throw new InvalidArgumentException('Hanya listing yang berstatus aktif yang dapat disimpan ke wishlist.');
        }
    }
}
