<?php

namespace App\Services;

use App\Models\ForumPost;
use App\Models\Listing;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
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
     * Simpan & ambil payload array murni dari cache agar aman saat config cache.serializable_classes = false (Laravel 13).
     * Entri lama yang bukan array (misal __PHP_Incomplete_Class) otomatis dibersihkan dan di-refresh.
     *
     * @param  callable(): array<int|string, mixed>  $resolver
     * @return array<int|string, mixed>
     */
    protected function rememberArray(string $key, int $ttl, callable $resolver): array
    {
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return $cached;
        }

        if ($cached !== null) {
            Cache::forget($key);
        }

        $fresh = $resolver();
        Cache::put($key, $fresh, $ttl);

        return $fresh;
    }

    /**
     * Ekstrak atribut skalar murni dari model Eloquent untuk penyimpanan cache bebas serialisasi objek PHP.
     *
     * @return array<string, mixed>
     */
    protected function extractModelAttributes(Model $model): array
    {
        $attributes = [];

        foreach ($model->getAttributes() as $column => $value) {
            if ($value instanceof \DateTimeInterface) {
                $attributes[$column] = $value->format('Y-m-d H:i:s');
            } elseif (is_scalar($value) || $value === null) {
                $attributes[$column] = $value;
            }
        }

        return $attributes;
    }

    /**
     * Ambil pohon Kategori -> Produk -> Varian aktif secara ter-cache.
     *
     * @return Collection<int, ProductCategory>
     */
    public function activeCategoryTree(): Collection
    {
        $payload = $this->rememberArray(self::KEY_ACTIVE_CATEGORY_TREE, self::CATALOG_TTL_SECONDS, function (): array {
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
                ->get()
                ->map(function (ProductCategory $category): array {
                    return [
                        'attributes' => $this->extractModelAttributes($category),
                        'products' => $category->products->map(function (Product $product): array {
                            return [
                                'attributes' => $this->extractModelAttributes($product),
                                'variants' => $product->variants->map(
                                    fn (ProductVariant $variant): array => $this->extractModelAttributes($variant)
                                )->values()->all(),
                            ];
                        })->values()->all(),
                    ];
                })
                ->values()
                ->all();
        });

        $categories = [];

        foreach ($payload as $categoryItem) {
            if (! is_array($categoryItem) || ! isset($categoryItem['attributes'])) {
                continue;
            }

            /** @var ProductCategory $category */
            $category = (new ProductCategory)->newFromBuilder($categoryItem['attributes']);
            $products = [];

            foreach ($categoryItem['products'] ?? [] as $productItem) {
                if (! is_array($productItem) || ! isset($productItem['attributes'])) {
                    continue;
                }

                /** @var Product $product */
                $product = (new Product)->newFromBuilder($productItem['attributes']);
                $variants = [];

                foreach ($productItem['variants'] ?? [] as $variantAttributes) {
                    if (! is_array($variantAttributes)) {
                        continue;
                    }

                    $variants[] = (new ProductVariant)->newFromBuilder($variantAttributes);
                }

                $product->setRelation('variants', new Collection($variants));
                $products[] = $product;
            }

            $category->setRelation('products', new Collection($products));
            $categories[] = $category;
        }

        return new Collection($categories);
    }

    /**
     * Ambil daftar varian aktif beserta relasi produk dan kategori secara ter-cache.
     *
     * @return Collection<int, ProductVariant>
     */
    public function activeVariantsWithProduct(): Collection
    {
        $payload = $this->rememberArray(self::KEY_ACTIVE_VARIANTS, self::CATALOG_TTL_SECONDS, function (): array {
            return ProductVariant::query()
                ->with(['product.category'])
                ->where('is_active', true)
                ->whereHas('product', fn ($q) => $q->where('is_active', true))
                ->orderBy('variant_name')
                ->get()
                ->map(function (ProductVariant $variant): array {
                    $product = $variant->product;
                    $category = $product?->category;

                    return [
                        'attributes' => $this->extractModelAttributes($variant),
                        'product' => $product ? [
                            'attributes' => $this->extractModelAttributes($product),
                            'category' => $category ? $this->extractModelAttributes($category) : null,
                        ] : null,
                    ];
                })
                ->values()
                ->all();
        });

        $variants = [];

        foreach ($payload as $variantItem) {
            if (! is_array($variantItem) || ! isset($variantItem['attributes'])) {
                continue;
            }

            /** @var ProductVariant $variant */
            $variant = (new ProductVariant)->newFromBuilder($variantItem['attributes']);

            if (is_array($variantItem['product'] ?? null) && isset($variantItem['product']['attributes'])) {
                /** @var Product $product */
                $product = (new Product)->newFromBuilder($variantItem['product']['attributes']);

                if (is_array($variantItem['product']['category'] ?? null)) {
                    $category = (new ProductCategory)->newFromBuilder($variantItem['product']['category']);
                    $product->setRelation('category', $category);
                } else {
                    $product->setRelation('category', null);
                }

                $variant->setRelation('product', $product);
            } else {
                $variant->setRelation('product', null);
            }

            $variants[] = $variant;
        }

        return new Collection($variants);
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
        /** @var list<array{variant_id: int, variant_name: string, product_name: string, category_name: string, label: string}> */
        return $this->rememberArray(self::KEY_ACTIVE_VARIANTS_PAYLOAD, self::CATALOG_TTL_SECONDS, function (): array {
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
        $payload = $this->rememberArray(self::KEY_ACTIVE_CATEGORIES, self::CATALOG_TTL_SECONDS, function (): array {
            return ProductCategory::query()
                ->where('is_active', true)
                ->orderBy('category_name')
                ->get()
                ->map(fn (ProductCategory $category): array => $this->extractModelAttributes($category))
                ->values()
                ->all();
        });

        $categories = [];

        foreach ($payload as $attributes) {
            if (is_array($attributes)) {
                $categories[] = (new ProductCategory)->newFromBuilder($attributes);
            }
        }

        return new Collection($categories);
    }

    /**
     * Daftar produk aktif beserta kategori untuk dropdown modal Katalog Admin.
     *
     * @return Collection<int, Product>
     */
    public function activeProductsWithCategory(): Collection
    {
        $payload = $this->rememberArray(self::KEY_ACTIVE_PRODUCTS, self::CATALOG_TTL_SECONDS, function (): array {
            return Product::query()
                ->with('category')
                ->where('is_active', true)
                ->orderBy('product_name')
                ->get()
                ->map(function (Product $product): array {
                    $category = $product->category;

                    return [
                        'attributes' => $this->extractModelAttributes($product),
                        'category' => $category ? $this->extractModelAttributes($category) : null,
                    ];
                })
                ->values()
                ->all();
        });

        $products = [];

        foreach ($payload as $productItem) {
            if (! is_array($productItem) || ! isset($productItem['attributes'])) {
                continue;
            }

            /** @var Product $product */
            $product = (new Product)->newFromBuilder($productItem['attributes']);

            if (is_array($productItem['category'] ?? null)) {
                $product->setRelation('category', (new ProductCategory)->newFromBuilder($productItem['category']));
            } else {
                $product->setRelation('category', null);
            }

            $products[] = $product;
        }

        return new Collection($products);
    }

    /**
     * Statistik ringkas halaman depan (TTL 60 detik).
     *
     * @return array{categoriesCount: int, activeListingsCount: int, forumPostsCount: int}
     */
    public function homeStats(): array
    {
        /** @var array{categoriesCount: int, activeListingsCount: int, forumPostsCount: int} */
        return $this->rememberArray(self::KEY_HOME_STATS, self::STATS_TTL_SECONDS, function (): array {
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

    /**
     * Kunci cache jumlah produk tersimpan (wishlist) per pengguna.
     */
    public static function userWishlistCountKey(int $userId): string
    {
        return "mt:user:{$userId}:wishlist_count:v1";
    }

    /**
     * Bersihkan cache jumlah wishlist milik pengguna tertentu.
     */
    public function forgetUserWishlistCount(int $userId): void
    {
        Cache::forget(self::userWishlistCountKey($userId));
    }
}
