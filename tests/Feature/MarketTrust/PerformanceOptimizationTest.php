<?php

namespace Tests\Feature\MarketTrust;

use App\Models\Agreement;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CatalogCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdmin(): User
    {
        return User::factory()->create([
            'account_type' => 'ADMIN',
            'account_status' => 'ACTIVE',
            'username' => 'admin_perf',
        ]);
    }

    public function test_catalog_variants_json_endpoint_returns_active_variants_and_requires_auth(): void
    {
        $category = ProductCategory::create([
            'category_name' => 'Game Topup',
            'is_active' => true,
        ]);
        $activeProduct = Product::create([
            'category_id' => $category->category_id,
            'product_name' => 'Valorant Points',
            'is_active' => true,
        ]);
        $inactiveProduct = Product::create([
            'category_id' => $category->category_id,
            'product_name' => 'Produk Nonaktif',
            'is_active' => false,
        ]);

        $activeVariant = ProductVariant::create([
            'product_id' => $activeProduct->product_id,
            'variant_name' => '1120 VP',
            'is_active' => true,
        ]);
        ProductVariant::create([
            'product_id' => $activeProduct->product_id,
            'variant_name' => 'Varian Nonaktif',
            'is_active' => false,
        ]);
        ProductVariant::create([
            'product_id' => $inactiveProduct->product_id,
            'variant_name' => 'Varian Produk Nonaktif',
            'is_active' => true,
        ]);

        // Guest dialihkan ke login
        $this->get(route('catalog.variants.json'))->assertRedirect(route('login'));

        $user = User::factory()->create(['account_status' => 'ACTIVE']);

        $this->actingAs($user)
            ->getJson(route('catalog.variants.json'))
            ->assertOk()
            ->assertJsonCount(1, 'variants')
            ->assertJsonPath('variants.0.variant_id', $activeVariant->variant_id)
            ->assertJsonPath('variants.0.product_name', 'Valorant Points')
            ->assertJsonPath('variants.0.label', '1120 VP (Valorant Points)');
    }

    public function test_catalog_cache_automatically_invalidates_when_admin_mutates_catalog(): void
    {
        $admin = $this->createAdmin();
        $cacheService = app(CatalogCacheService::class);

        ProductCategory::create([
            'category_name' => 'Kategori Lama',
            'is_active' => true,
        ]);

        // Hangatkan cache
        $initialTree = $cacheService->activeCategoryTree();
        $this->assertCount(1, $initialTree);
        $this->assertTrue(Cache::has(CatalogCacheService::KEY_ACTIVE_CATEGORY_TREE));

        // Mutasi lewat Admin CatalogController harus langsung menghapus cache
        $this->actingAs($admin)
            ->post(route('admin.catalog.categories.store'), [
                'category_name' => 'Kategori Baru Segar',
                'description' => 'Deskripsi kategori baru',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.catalog.index', ['tab' => 'categories']));

        $this->assertFalse(Cache::has(CatalogCacheService::KEY_ACTIVE_CATEGORY_TREE));

        $refreshedTree = $cacheService->activeCategoryTree();
        $this->assertCount(2, $refreshedTree);
        $this->assertTrue($refreshedTree->pluck('category_name')->contains('Kategori Baru Segar'));
    }

    public function test_admin_dashboard_and_analytics_stay_within_strict_query_budget(): void
    {
        $admin = $this->createAdmin();
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $category = ProductCategory::create(['category_name' => 'Digital', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->category_id, 'product_name' => 'Voucher', 'is_active' => true]);
        $variant = ProductVariant::create(['product_id' => $product->product_id, 'variant_name' => '100K', 'is_active' => true]);

        $agreement = Agreement::create([
            'created_by' => $buyer->user_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'item_title' => 'Voucher 100K',
            'item_description' => 'Cepat',
            'quantity' => 1,
            'base_price' => 100000,
            'fee_type' => 'EXCLUDE',
            'fee_amount' => 1500,
            'buyer_total' => 101500,
            'seller_net' => 100000,
            'delivery_method' => 'DIRECT_CHAT',
            'delivery_within_minutes' => 60,
            'revision_no' => 1,
            'status' => 'FINALIZED',
            'buyer_accepted_at' => now(),
            'seller_accepted_at' => now(),
            'finalized_at' => now(),
        ]);

        Transaction::create([
            'agreement_id' => $agreement->agreement_id,
            'source_type' => 'MARKETPLACE',
            'status' => 'COMPLETED',
            'payment_due_at' => now()->addHour(),
        ]);

        // 1. Initial HTML load /admin (cold cache) harus jauh di bawah 25 query (sebelumnya 80-160+ query)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $dashboardColdQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(25, $dashboardColdQueries, "Dashboard cold load ran {$dashboardColdQueries} queries.");

        // 2. Analytics 365 hari (all) harus <= 6 query (sebelumnya 155+ query!)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $analyticsResponse = $this->actingAs($admin)->getJson(route('admin.dashboard.analytics', ['period' => 'all']));
        $analyticsQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $analyticsResponse->assertOk()
            ->assertJsonPath('period', 'all')
            ->assertJsonPath('statusComposition.total', 1);
        $this->assertLessThanOrEqual(6, $analyticsQueries, "Analytics (all) ran {$analyticsQueries} queries.");

        // 3. Panggilan kedua pada periode sama disajikan dari cache (0 query bisnis)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->getJson(route('admin.dashboard.analytics', ['period' => 'all']))->assertOk();
        $analyticsWarmQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(2, $analyticsWarmQueries);
    }

    public function test_admin_tabbed_modules_only_load_active_tab_within_query_budget(): void
    {
        $admin = $this->createAdmin();

        // Admin Transaksi (tab=all) <= 15 query
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('admin.transactions.index', ['tab' => 'all']))->assertOk();
        $txQueries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(15, $txQueries, "Admin transactions tab=all ran {$txQueries} queries.");

        // Admin Katalog (tab=categories) <= 10 query
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('admin.catalog.index', ['tab' => 'categories']))->assertOk();
        $catalogQueries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(10, $catalogQueries, "Admin catalog tab=categories ran {$catalogQueries} queries.");

        // Admin Pengguna (tab=users) <= 10 query
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->get(route('admin.users.index', ['tab' => 'users']))->assertOk();
        $usersQueries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(10, $usersQueries, "Admin users tab=users ran {$usersQueries} queries.");

        // Semua tab lain tetap dirender dengan baik tanpa error
        $this->actingAs($admin)->get(route('admin.catalog.index', ['tab' => 'products']))->assertOk();
        $this->actingAs($admin)->get(route('admin.catalog.index', ['tab' => 'variants']))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index', ['tab' => 'reports']))->assertOk();
        $this->actingAs($admin)->get(route('admin.disputes.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.audit-logs.index'))->assertOk();
    }

    public function test_authenticated_marketplace_avoids_global_drawer_variant_query_and_duplicate_has_listings(): void
    {
        $user = User::factory()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::create(['category_name' => 'Software', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->category_id, 'product_name' => 'Lisensi', 'is_active' => true]);
        ProductVariant::create(['product_id' => $product->product_id, 'variant_name' => 'Pro 1 Tahun', 'is_active' => true]);

        // Hangatkan cache katalog terlebih dahulu
        app(CatalogCacheService::class)->activeCategoryTree();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($user)->get(route('marketplace.index'))->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $sqlStrings = array_map(static fn (array $entry): string => strtolower((string) $entry['query']), $queries);

        // Tidak ada query product_variants sama sekali saat katalog sudah ter-cache & global drawer lazy-load
        $variantQueries = array_filter($sqlStrings, static fn (string $sql): bool => str_contains($sql, 'product_variants'));
        $this->assertCount(0, $variantQueries, 'Global drawer should not query product_variants on page load.');

        // Query hasListings() (SELECT EXISTS ... FROM listings WHERE seller_id = ?) maksimal 1x (tidak 2x untuk desktop + mobile)
        $hasListingsQueries = array_filter($sqlStrings, static fn (string $sql): bool => str_contains($sql, 'exists') && str_contains($sql, 'listings'));
        $this->assertLessThanOrEqual(1, count($hasListingsQueries), 'hasListings() should be memoized and not queried twice per page load.');
    }

    public function test_catalog_cache_works_safely_with_serialized_database_cache_and_serializable_classes_disabled(): void
    {
        config()->set('cache.default', 'database');
        config()->set('cache.serializable_classes', false);
        Cache::setDefaultDriver('database');
        Cache::flush();

        $category = ProductCategory::create(['category_name' => 'Akun Game', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->category_id, 'product_name' => 'Mobile Legends', 'is_active' => true]);
        ProductVariant::create(['product_id' => $product->product_id, 'variant_name' => 'Mythic Glory', 'is_active' => true]);

        $cacheService = app(CatalogCacheService::class);

        // Panggilan pertama mengisi database cache; panggilan kedua membaca hasil unserialize dengan allowed_classes=false
        $cacheService->activeCategoryTree();
        $tree = $cacheService->activeCategoryTree();
        $this->assertCount(1, $tree);
        $this->assertSame('Akun Game', $tree->first()->category_name);
        $this->assertSame('Mobile Legends', $tree->first()->products->first()->product_name);
        $this->assertSame('Mythic Glory', $tree->first()->products->first()->variants->first()->variant_name);

        $cacheService->activeVariantsWithProduct();
        $variants = $cacheService->activeVariantsWithProduct();
        $this->assertCount(1, $variants);
        $this->assertSame('Mobile Legends', $variants->first()->product->product_name);
        $this->assertSame('Akun Game', $variants->first()->product->category->category_name);

        $cacheService->activeCategoriesList();
        $this->assertCount(1, $cacheService->activeCategoriesList());

        $cacheService->activeProductsWithCategory();
        $products = $cacheService->activeProductsWithCategory();
        $this->assertCount(1, $products);
        $this->assertSame('Akun Game', $products->first()->category->category_name);

        // Pastikan halaman marketplace & admin audit logs juga normal saat dibaca berulang kali dengan database cache
        $this->get(route('marketplace.index'))->assertOk();
        $this->get(route('marketplace.index'))->assertOk();

        $admin = $this->createAdmin();
        $this->actingAs($admin)->get(route('admin.audit-logs.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.audit-logs.index'))->assertOk();
    }
}
