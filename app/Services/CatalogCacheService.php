<?php

namespace App\Services;

use App\Models\ForumPost;
use App\Models\Listing;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class CatalogCacheService
{
    public const KEY_ACTIVE_CATEGORY_TREE = 'mt:catalog:active_category_tree:v1';

    public const KEY_ACTIVE_VARIANTS = 'mt:catalog:active_variants:v1';

    public const KEY_ACTIVE_VARIANTS_PAYLOAD = 'mt:catalog:active_variants_payload:v1';

    public const KEY_ACTIVE_CATEGORIES = 'mt:catalog:active_categories:v1';

    public const KEY_ACTIVE_PRODUCTS = 'mt:catalog:active_products:v1';

    public const KEY_HOME_STATS = 'mt:home:stats:v1';

    public const KEY_DASHBOARD_SUMMARY = 'mt:admin:dashboard:summary:v1';

    public const CATALOG_TTL_SECONDS = 600;

    public const STATS_TTL_SECONDS = 60;

    /**
     * Ambil pohon Kategori -> Produk -> Varian aktif secara ter-cache.
     *
     * @return Collection<int, ProductCategory>
     */
    public function activeCategoryTree(): Collection
    {
        return Cache::remember(self::KEY_ACTIVE_CATEGORY_TREE, self::CATALOG_TTL_SECONDS, function (): Collection {
            return ProductCategory::query()
                ->where('is_active', true)
                ->with(['products' => function ($pq): void {
                    $pq->where('is_active', true)
                        ->with(['variants' => function ($vq): void {
                            $vq->where('is_active', true)->orderBy('variant_name');
                        }])
                        ->orderBy('product_name');
                }])
                ->orderBy('category_name')
                ->get();
        });
    }

    /**
     * Ambil daftar varian aktif beserta relasi produk dan kategori secara ter-cache.
     *
     * @return Collection<int, ProductVariant>
     */
    public function activeVariantsWithProduct(): Collection
    {
        return Cache::remember(self::KEY_ACTIVE_VARIANTS, self::CATALOG_TTL_SECONDS, function (): Collection {
            return ProductVariant::query()
                ->with(['product.category'])
                ->where('is_active', true)
                ->whereHas('product', fn ($q) => $q->where('is_active', true))
                ->orderBy('variant_name')
                ->get();
        });
    }

    /**
     * Payload JSON ringan untuk dropdown varian pada Floating Chat Drawer (lazy-load).
     *
     * @return list<array{
     *     variant_id: int,
     *     variant_name: string,
     *     product_name: string,
     *     category_name: string,
     *     label: string
     * }>
     */
    public function activeVariantsPayload(): array
    {
        return Cache::remember(self::KEY_ACTIVE_VARIANTS_PAYLOAD, self::CATALOG_TTL_SECONDS, function (): array {
            return $this->activeVariantsWithProduct()
                ->map(static function (ProductVariant $variant): array {
                    $productName = (string) ($variant->product?->product_name ?? 'Produk');
                    $categoryName = (string) ($variant->product?->category?->category_name ?? '');

                    return [
                        'variant_id' => (int) $variant->variant_id,
                        'variant_name' => (string) $variant->variant_name,
                        'product_name' => $productName,
                        'category_name' => $categoryName,
                        'label' => "{$variant->variant_name} ({$productName})",
                    ];
                })
                ->values()
                ->all();
        });
    }

    /**
     * Daftar kategori aktif untuk dropdown modal Katalog Admin.
     *
     * @return Collection<int, ProductCategory>
     */
    public function activeCategoriesList(): Collection
    {
        return Cache::remember(self::KEY_ACTIVE_CATEGORIES, self::CATALOG_TTL_SECONDS, function (): Collection {
            return ProductCategory::query()
                ->where('is_active', true)
                ->orderBy('category_name')
                ->get();
        });
    }

    /**
     * Daftar produk aktif beserta kategori untuk dropdown modal Katalog Admin.
     *
     * @return Collection<int, Product>
     */
    public function activeProductsWithCategory(): Collection
    {
        return Cache::remember(self::KEY_ACTIVE_PRODUCTS, self::CATALOG_TTL_SECONDS, function (): Collection {
            return Product::query()
                ->with('category')
                ->where('is_active', true)
                ->orderBy('product_name')
                ->get();
        });
    }

    /**
     * Statistik ringkas halaman depan (TTL 60 detik).
     *
     * @return array{categoriesCount: int, activeListingsCount: int, forumPostsCount: int}
     */
    public function homeStats(): array
    {
        return Cache::remember(self::KEY_HOME_STATS, self::STATS_TTL_SECONDS, function (): array {
            return [
                'categoriesCount' => ProductCategory::where('is_active', true)->count(),
                'activeListingsCount' => Listing::where('status', 'ACTIVE')->count(),
                'forumPostsCount' => ForumPost::where('status', 'ACTIVE')->count(),
            ];
        });
    }

    /**
     * Bersihkan seluruh cache katalog saat admin menambah/mengubah/menghapus data katalog.
     */
    public function forgetCatalog(): void
    {
        Cache::forget(self::KEY_ACTIVE_CATEGORY_TREE);
        Cache::forget(self::KEY_ACTIVE_VARIANTS);
        Cache::forget(self::KEY_ACTIVE_VARIANTS_PAYLOAD);
        Cache::forget(self::KEY_ACTIVE_CATEGORIES);
        Cache::forget(self::KEY_ACTIVE_PRODUCTS);
        Cache::forget(self::KEY_HOME_STATS);
    }

    /**
     * Bersihkan cache ringkasan & analitik dashboard admin.
     */
    public function forgetDashboard(): void
    {
        Cache::forget(self::KEY_DASHBOARD_SUMMARY);
        foreach (['7d', '30d', '90d', 'all'] as $period) {
            Cache::forget("mt:admin:dashboard:analytics:{$period}:v1");
        }
    }

    /**
     * Kunci cache status hasListings per pengguna.
     */
    public static function userHasListingsKey(int $userId): string
    {
        return "mt:user:{$userId}:has_listings:v1";
    }

    /**
     * Bersihkan cache hasListings milik penjual tertentu.
     */
    public function forgetUserHasListings(int $userId): void
    {
        Cache::forget(self::userHasListingsKey($userId));
        Cache::forget(self::KEY_HOME_STATS);
    }
}
