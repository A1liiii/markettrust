<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\StoreVariantRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Requests\Admin\UpdateVariantRequest;
use App\Models\Agreement;
use App\Models\AuditLog;
use App\Models\Listing;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Services\CatalogCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(
        protected CatalogCacheService $catalogCache
    ) {}

    /**
     * Tampilkan halaman utama pengelolaan katalog digital (hanya memuat tabel tab yang aktif).
     */
    public function index(Request $request): View
    {
        $currentTab = $request->query('tab', 'categories');
        if (! in_array($currentTab, ['categories', 'products', 'variants'], true)) {
            $currentTab = 'categories';
        }

        $search = trim((string) $request->query('q', ''));

        // Ringkasan KPI & badge tab dalam 1 query skalar tunggal
        $countsRow = DB::selectOne('
            SELECT
                (SELECT COUNT(*) FROM product_categories) as categories_total,
                (SELECT COUNT(*) FROM product_categories WHERE is_active = true) as active_categories_count,
                (SELECT COUNT(*) FROM products) as products_total,
                (SELECT COUNT(*) FROM products WHERE is_active = true) as active_products_count,
                (SELECT COUNT(*) FROM product_variants) as variants_total
        ');

        $catalogCounts = [
            'categories_total' => (int) ($countsRow->categories_total ?? 0),
            'active_categories_count' => (int) ($countsRow->active_categories_count ?? 0),
            'products_total' => (int) ($countsRow->products_total ?? 0),
            'active_products_count' => (int) ($countsRow->active_products_count ?? 0),
            'variants_total' => (int) ($countsRow->variants_total ?? 0),
        ];

        $categories = collect();
        $categoryRelationCounts = [];
        $products = collect();
        $productRelationCounts = [];
        $variants = collect();

        // 1. Data Kategori (hanya saat tab categories aktif)
        if ($currentTab === 'categories') {
            $categoriesQuery = ProductCategory::withCount('products')->orderBy('category_name');
            if ($search !== '') {
                $categoriesQuery->where(function ($query) use ($search): void {
                    $query->where('category_name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }
            $categories = $categoriesQuery->paginate(15, ['*'], 'cat_page')->withQueryString();

            $categoryIds = $categories->pluck('category_id')->all();
            if (! empty($categoryIds)) {
                $variantsByCat = ProductVariant::query()
                    ->join('products', 'products.product_id', '=', 'product_variants.product_id')
                    ->whereIn('products.category_id', $categoryIds)
                    ->selectRaw('products.category_id, COUNT(*) as total')
                    ->groupBy('products.category_id')
                    ->pluck('total', 'category_id');

                $listingsByCat = Listing::query()
                    ->join('product_variants', 'product_variants.variant_id', '=', 'listings.variant_id')
                    ->join('products', 'products.product_id', '=', 'product_variants.product_id')
                    ->whereIn('products.category_id', $categoryIds)
                    ->selectRaw('products.category_id, COUNT(*) as total')
                    ->groupBy('products.category_id')
                    ->pluck('total', 'category_id');

                $agreementsByCat = Agreement::query()
                    ->join('product_variants', 'product_variants.variant_id', '=', 'agreements.variant_id')
                    ->join('products', 'products.product_id', '=', 'product_variants.product_id')
                    ->whereIn('products.category_id', $categoryIds)
                    ->selectRaw('products.category_id, COUNT(*) as total')
                    ->groupBy('products.category_id')
                    ->pluck('total', 'category_id');

                foreach ($categoryIds as $catId) {
                    $categoryRelationCounts[$catId] = [
                        'variants' => (int) ($variantsByCat[$catId] ?? 0),
                        'listings' => (int) ($listingsByCat[$catId] ?? 0),
                        'agreements' => (int) ($agreementsByCat[$catId] ?? 0),
                    ];
                }
            }
        }

        // 2. Data Produk (hanya saat tab products aktif)
        if ($currentTab === 'products') {
            $productsQuery = Product::with('category')->withCount('variants')->orderBy('product_name');
            if ($search !== '') {
                $productsQuery->where(function ($query) use ($search): void {
                    $query->where('product_name', 'like', "%{$search}%")
                        ->orWhereHas('category', fn ($q) => $q->where('category_name', 'like', "%{$search}%"));
                });
            }
            $products = $productsQuery->paginate(15, ['*'], 'prod_page')->withQueryString();

            $productIds = $products->pluck('product_id')->all();
            if (! empty($productIds)) {
                $listingsByProd = Listing::query()
                    ->join('product_variants', 'product_variants.variant_id', '=', 'listings.variant_id')
                    ->whereIn('product_variants.product_id', $productIds)
                    ->selectRaw('product_variants.product_id, COUNT(*) as total')
                    ->groupBy('product_variants.product_id')
                    ->pluck('total', 'product_id');

                $agreementsByProd = Agreement::query()
                    ->join('product_variants', 'product_variants.variant_id', '=', 'agreements.variant_id')
                    ->whereIn('product_variants.product_id', $productIds)
                    ->selectRaw('product_variants.product_id, COUNT(*) as total')
                    ->groupBy('product_variants.product_id')
                    ->pluck('total', 'product_id');

                foreach ($productIds as $prodId) {
                    $productRelationCounts[$prodId] = [
                        'listings' => (int) ($listingsByProd[$prodId] ?? 0),
                        'agreements' => (int) ($agreementsByProd[$prodId] ?? 0),
                    ];
                }
            }
        }

        // 3. Data Varian (hanya saat tab variants aktif)
        if ($currentTab === 'variants') {
            $variantsQuery = ProductVariant::with(['product.category'])
                ->withCount(['listings', 'agreements'])
                ->orderBy('variant_name');
            if ($search !== '') {
                $variantsQuery->where(function ($query) use ($search): void {
                    $query->where('variant_name', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($q) => $q->where('product_name', 'like', "%{$search}%"));
                });
            }
            $variants = $variantsQuery->paginate(15, ['*'], 'var_page')->withQueryString();
        }

        // Dropdown modal diambil dari cache terpusat hanya saat tab terkait membutuhkan
        $allActiveCategories = $currentTab === 'products' ? $this->catalogCache->activeCategoriesList() : collect();
        $allActiveProducts = $currentTab === 'variants' ? $this->catalogCache->activeProductsWithCategory() : collect();

        return view('admin.catalog.index', [
            'currentTab' => $currentTab,
            'search' => $search,
            'catalogCounts' => $catalogCounts,
            'categories' => $categories,
            'categoryRelationCounts' => $categoryRelationCounts,
            'products' => $products,
            'productRelationCounts' => $productRelationCounts,
            'variants' => $variants,
            'allActiveCategories' => $allActiveCategories,
            'allActiveProducts' => $allActiveProducts,
        ]);
    }

    /**
     * Simpan kategori produk baru.
     */
    public function storeCategory(StoreCategoryRequest $request): RedirectResponse
    {
        ProductCategory::create($request->validated());
        $this->catalogCache->forgetCatalog();

        return redirect()->route('admin.catalog.index', ['tab' => 'categories'])
            ->with('success', 'Kategori baru berhasil ditambahkan.');
    }

    /**
     * Perbarui data kategori produk.
     */
    public function updateCategory(UpdateCategoryRequest $request, ProductCategory $category): RedirectResponse
    {
        $category->update($request->validated());
        $this->catalogCache->forgetCatalog();

        return redirect()->route('admin.catalog.index', ['tab' => 'categories'])
            ->with('success', 'Data kategori berhasil diperbarui.');
    }

    /**
     * Ubah status aktif/nonaktif kategori produk.
     */
    public function toggleCategoryStatus(ProductCategory $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);
        $this->catalogCache->forgetCatalog();

        $statusLabel = $category->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.catalog.index', ['tab' => 'categories'])
            ->with('success', "Kategori '{$category->category_name}' berhasil {$statusLabel}.");
    }

    /**
     * Hapus kategori katalog beserta produk/varian terhubung bila dikonfirmasi (dilindungi bila ada transaksi).
     */
    public function destroyCategory(Request $request, ProductCategory $category): RedirectResponse
    {
        $productsCount = $category->products()->count();
        $variantsCount = ProductVariant::whereHas('product', fn ($q) => $q->where('category_id', $category->category_id))->count();
        $listingsCount = Listing::whereHas('variant.product', fn ($q) => $q->where('category_id', $category->category_id))->count();
        $agreementsCount = Agreement::whereHas('variant.product', fn ($q) => $q->where('category_id', $category->category_id))->count();

        if ($agreementsCount > 0) {
            return redirect()->route('admin.catalog.index', ['tab' => 'categories'])
                ->with('error', "Kategori '{$category->category_name}' tidak dapat dihapus karena masih terhubung dengan {$agreementsCount} riwayat kesepakatan transaksi. Gunakan opsi Nonaktifkan agar tidak lagi tampil di katalog.");
        }

        if (($productsCount > 0 || $variantsCount > 0 || $listingsCount > 0) && ! $request->boolean('confirm_cascade')) {
            return redirect()->route('admin.catalog.index', ['tab' => 'categories'])
                ->with('error', "Kategori '{$category->category_name}' masih memiliki {$productsCount} produk terhubung. Harap konfirmasi penghapusan melalui dialog konfirmasi terlebih dahulu.");
        }

        $categoryName = $category->category_name;
        $categoryId = $category->category_id;

        DB::transaction(function () use ($request, $category, $categoryId, $categoryName, $productsCount, $variantsCount, $listingsCount): void {
            $category->delete();

            AuditLog::create([
                'actor_id' => $request->user()?->user_id,
                'action' => 'CATALOG_CATEGORY_DELETED',
                'entity_type' => 'product_category',
                'entity_id' => $categoryId,
                'old_value' => [
                    'category_name' => $categoryName,
                ],
                'new_value' => [
                    'deleted_products_count' => $productsCount,
                    'deleted_variants_count' => $variantsCount,
                    'deleted_listings_count' => $listingsCount,
                ],
                'created_at' => now(),
            ]);
        });

        $this->catalogCache->forgetCatalog();

        $suffix = $productsCount > 0 ? " beserta {$productsCount} produk terhubung" : '';

        return redirect()->route('admin.catalog.index', ['tab' => 'categories'])
            ->with('success', "Kategori '{$categoryName}' berhasil dihapus{$suffix}.");
    }

    /**
     * Simpan produk baru.
     */
    public function storeProduct(StoreProductRequest $request): RedirectResponse
    {
        Product::create($request->validated());
        $this->catalogCache->forgetCatalog();

        return redirect()->route('admin.catalog.index', ['tab' => 'products'])
            ->with('success', 'Produk baru berhasil ditambahkan.');
    }

    /**
     * Perbarui data produk.
     */
    public function updateProduct(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());
        $this->catalogCache->forgetCatalog();

        return redirect()->route('admin.catalog.index', ['tab' => 'products'])
            ->with('success', 'Data produk berhasil diperbarui.');
    }

    /**
     * Ubah status aktif/nonaktif produk.
     */
    public function toggleProductStatus(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);
        $this->catalogCache->forgetCatalog();

        $statusLabel = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.catalog.index', ['tab' => 'products'])
            ->with('success', "Produk '{$product->product_name}' berhasil {$statusLabel}.");
    }

    /**
     * Hapus produk beserta varian/listing terhubung bila dikonfirmasi (dilindungi bila ada transaksi).
     */
    public function destroyProduct(Request $request, Product $product): RedirectResponse
    {
        $variantsCount = $product->variants()->count();
        $listingsCount = Listing::whereHas('variant', fn ($q) => $q->where('product_id', $product->product_id))->count();
        $agreementsCount = Agreement::whereHas('variant', fn ($q) => $q->where('product_id', $product->product_id))->count();

        if ($agreementsCount > 0) {
            return redirect()->route('admin.catalog.index', ['tab' => 'products'])
                ->with('error', "Produk '{$product->product_name}' tidak dapat dihapus karena masih terhubung dengan {$agreementsCount} riwayat kesepakatan transaksi. Gunakan opsi Nonaktifkan agar tidak lagi tampil di katalog.");
        }

        if (($variantsCount > 0 || $listingsCount > 0) && ! $request->boolean('confirm_cascade')) {
            return redirect()->route('admin.catalog.index', ['tab' => 'products'])
                ->with('error', "Produk '{$product->product_name}' masih memiliki {$variantsCount} varian terhubung. Harap konfirmasi penghapusan melalui dialog konfirmasi terlebih dahulu.");
        }

        $productName = $product->product_name;
        $productId = $product->product_id;

        DB::transaction(function () use ($request, $product, $productId, $productName, $variantsCount, $listingsCount): void {
            $product->delete();

            AuditLog::create([
                'actor_id' => $request->user()?->user_id,
                'action' => 'CATALOG_PRODUCT_DELETED',
                'entity_type' => 'product',
                'entity_id' => $productId,
                'old_value' => [
                    'product_name' => $productName,
                ],
                'new_value' => [
                    'deleted_variants_count' => $variantsCount,
                    'deleted_listings_count' => $listingsCount,
                ],
                'created_at' => now(),
            ]);
        });

        $this->catalogCache->forgetCatalog();

        $suffix = $variantsCount > 0 ? " beserta {$variantsCount} varian terhubung" : '';

        return redirect()->route('admin.catalog.index', ['tab' => 'products'])
            ->with('success', "Produk '{$productName}' berhasil dihapus{$suffix}.");
    }

    /**
     * Simpan varian produk baru.
     */
    public function storeVariant(StoreVariantRequest $request): RedirectResponse
    {
        ProductVariant::create($request->validated());
        $this->catalogCache->forgetCatalog();

        return redirect()->route('admin.catalog.index', ['tab' => 'variants'])
            ->with('success', 'Varian produk baru berhasil ditambahkan.');
    }

    /**
     * Perbarui data varian produk.
     */
    public function updateVariant(UpdateVariantRequest $request, ProductVariant $variant): RedirectResponse
    {
        $variant->update($request->validated());
        $this->catalogCache->forgetCatalog();

        return redirect()->route('admin.catalog.index', ['tab' => 'variants'])
            ->with('success', 'Data varian produk berhasil diperbarui.');
    }

    /**
     * Ubah status aktif/nonaktif varian produk.
     */
    public function toggleVariantStatus(ProductVariant $variant): RedirectResponse
    {
        $variant->update(['is_active' => ! $variant->is_active]);
        $this->catalogCache->forgetCatalog();

        $statusLabel = $variant->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.catalog.index', ['tab' => 'variants'])
            ->with('success', "Varian '{$variant->variant_name}' berhasil {$statusLabel}.");
    }

    /**
     * Hapus varian beserta listing terhubung bila dikonfirmasi (dilindungi bila ada transaksi).
     */
    public function destroyVariant(Request $request, ProductVariant $variant): RedirectResponse
    {
        $listingsCount = $variant->listings()->count();
        $agreementsCount = $variant->agreements()->count();

        if ($agreementsCount > 0) {
            return redirect()->route('admin.catalog.index', ['tab' => 'variants'])
                ->with('error', "Varian '{$variant->variant_name}' tidak dapat dihapus karena masih terhubung dengan {$agreementsCount} riwayat kesepakatan transaksi. Gunakan opsi Nonaktifkan agar tidak lagi tampil di katalog.");
        }

        if ($listingsCount > 0 && ! $request->boolean('confirm_cascade')) {
            return redirect()->route('admin.catalog.index', ['tab' => 'variants'])
                ->with('error', "Varian '{$variant->variant_name}' masih digunakan pada {$listingsCount} penawaran listing. Harap konfirmasi penghapusan melalui dialog konfirmasi terlebih dahulu.");
        }

        $variantName = $variant->variant_name;
        $variantId = $variant->variant_id;

        DB::transaction(function () use ($request, $variant, $variantId, $variantName, $listingsCount): void {
            $variant->delete();

            AuditLog::create([
                'actor_id' => $request->user()?->user_id,
                'action' => 'CATALOG_VARIANT_DELETED',
                'entity_type' => 'product_variant',
                'entity_id' => $variantId,
                'old_value' => [
                    'variant_name' => $variantName,
                ],
                'new_value' => [
                    'deleted_listings_count' => $listingsCount,
                ],
                'created_at' => now(),
            ]);
        });

        $this->catalogCache->forgetCatalog();

        $suffix = $listingsCount > 0 ? " beserta {$listingsCount} listing terhubung" : '';

        return redirect()->route('admin.catalog.index', ['tab' => 'variants'])
            ->with('success', "Varian '{$variantName}' berhasil dihapus{$suffix}.");
    }
}
