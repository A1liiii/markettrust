<?php

namespace Tests\Feature\MarketTrust;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Services\CatalogCacheService;
use Database\Seeders\DigitalCatalogExpansionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DigitalCatalogExpansionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_digital_catalog_expansion_seeder_populates_non_redundant_digital_catalog_and_is_idempotent(): void
    {
        // Pre-populate salah satu kategori eksisting agar terbukti tidak terjadi duplikasi
        $existingCurrency = ProductCategory::create([
            'category_name' => 'Game Currency',
            'description' => 'Kategori mata uang game eksisting',
            'is_active' => true,
        ]);

        // Hangatkan cache sebelum seeding untuk memverifikasi invalidasi otomatis
        $cacheService = app(CatalogCacheService::class);
        $this->assertCount(1, $cacheService->activeCategoryTree());
        $this->assertTrue(Cache::has(CatalogCacheService::KEY_ACTIVE_CATEGORY_TREE));

        $this->seed(DigitalCatalogExpansionSeeder::class);

        $this->assertFalse(Cache::has(CatalogCacheService::KEY_ACTIVE_CATEGORY_TREE));

        // Kategori eksisting tidak diduplikasi
        $this->assertSame(1, ProductCategory::where('category_name', 'Game Currency')->count());
        $this->assertSame(
            $existingCurrency->category_id,
            ProductCategory::where('category_name', 'Game Currency')->value('category_id')
        );

        // 10 kategori digital terstruktur tersedia (termasuk 2 kategori baru)
        $this->assertSame(10, ProductCategory::count());
        $this->assertDatabaseHas('product_categories', ['category_name' => 'Game Accounts', 'is_active' => true]);
        $this->assertDatabaseHas('product_categories', ['category_name' => 'Digital Creative Services', 'is_active' => true]);
        $this->assertDatabaseHas('products', ['product_name' => 'Valorant — Valorant Points', 'is_active' => true]);
        $this->assertDatabaseHas('products', ['product_name' => 'AI Tools Subscription', 'is_active' => true]);

        $categoriesCountAfterFirstRun = ProductCategory::count();
        $productsCountAfterFirstRun = Product::count();
        $variantsCountAfterFirstRun = ProductVariant::count();

        $this->assertGreaterThanOrEqual(25, $productsCountAfterFirstRun);
        $this->assertGreaterThanOrEqual(75, $variantsCountAfterFirstRun);

        // Jalankan seeder kedua kali: harus 100% idempoten tanpa tambahan duplikat
        $this->seed(DigitalCatalogExpansionSeeder::class);

        $this->assertSame($categoriesCountAfterFirstRun, ProductCategory::count());
        $this->assertSame($productsCountAfterFirstRun, Product::count());
        $this->assertSame($variantsCountAfterFirstRun, ProductVariant::count());

        // Terlihat langsung di Marketplace filter dropdown
        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('Game Accounts')
            ->assertSee('Digital Creative Services')
            ->assertSee('Valorant — Valorant Points');
    }
}
