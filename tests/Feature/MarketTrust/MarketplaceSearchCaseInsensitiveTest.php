<?php

namespace Tests\Feature\MarketTrust;

use App\Models\Listing;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceSearchCaseInsensitiveTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pencarian Marketplace dengan huruf kecil, kapital, dan campuran mengembalikan hasil konsisten
     * di kolom judul, deskripsi, nama varian, dan nama produk.
     */
    public function test_marketplace_search_is_case_insensitive_across_fields(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::factory()->create([
            'category_name' => 'Game Accounts',
            'is_active' => true,
        ]);
        $product = Product::factory()->create([
            'category_id' => $category->category_id,
            'product_name' => 'Valorant Asia',
            'is_active' => true,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->product_id,
            'variant_name' => 'Immortal Radiant',
            'is_active' => true,
        ]);

        $listing = Listing::factory()->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'title' => 'Akun Sultan Vandal Reaver',
            'description' => 'Full skin bundle eksklusif siap pakai',
            'price' => 250000,
            'status' => 'ACTIVE',
        ]);

        // Listing lain sebagai pembanding agar tidak lolos begitu saja
        $otherProduct = Product::factory()->create([
            'category_id' => $category->category_id,
            'product_name' => 'Genshin Impact',
            'is_active' => true,
        ]);
        $otherVariant = ProductVariant::factory()->create([
            'product_id' => $otherProduct->product_id,
            'variant_name' => 'AR 60',
            'is_active' => true,
        ]);
        $otherListing = Listing::factory()->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $otherVariant->variant_id,
            'title' => 'Akun Starter Biasa',
            'description' => 'Kosongan tanpa bundle',
            'price' => 50000,
            'status' => 'ACTIVE',
        ]);

        $queriesByField = [
            // Title match
            ['vandal', 'VANDAL', 'VaNdAl'],
            // Description match
            ['eksklusif', 'EKSKLUSIF', 'EkSkLuSiF'],
            // Variant match
            ['radiant', 'RADIANT', 'RaDiAnT'],
            // Product match
            ['valorant', 'VALORANT', 'VaLoRaNt'],
        ];

        foreach ($queriesByField as $variants) {
            foreach ($variants as $keyword) {
                $response = $this->get(route('marketplace.index', ['q' => "  {$keyword}  "]));
                $response->assertOk();

                $listings = $response->viewData('listings');
                $ids = $listings->pluck('listing_id')->all();

                $this->assertContains($listing->listing_id, $ids, "Keyword '{$keyword}' seharusnya menemukan listing target.");
                $this->assertNotContains($otherListing->listing_id, $ids, "Keyword '{$keyword}' tidak boleh mencocokkan listing lain.");
            }
        }
    }

    /**
     * Pencarian case-insensitive tetap kompatibel dengan filter kategori, sorting, dan pagination withQueryString().
     */
    public function test_marketplace_case_insensitive_search_works_with_filters_sorting_and_pagination(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $catGame = ProductCategory::factory()->create(['category_name' => 'Game', 'is_active' => true]);
        $catSoftware = ProductCategory::factory()->create(['category_name' => 'Software', 'is_active' => true]);

        $prodGame = Product::factory()->create(['category_id' => $catGame->category_id, 'product_name' => 'Steam', 'is_active' => true]);
        $varGame = ProductVariant::factory()->create(['product_id' => $prodGame->product_id, 'variant_name' => 'Wallet', 'is_active' => true]);

        $prodSoftware = Product::factory()->create(['category_id' => $catSoftware->category_id, 'product_name' => 'Adobe', 'is_active' => true]);
        $varSoftware = ProductVariant::factory()->create(['product_id' => $prodSoftware->product_id, 'variant_name' => 'Creative Cloud', 'is_active' => true]);

        // Buat 13 listing di kategori Game yang mengandung kata "Premium" untuk memicu halaman 2 (perPage = 12)
        for ($i = 1; $i <= 13; $i++) {
            Listing::factory()->create([
                'seller_id' => $seller->user_id,
                'variant_id' => $varGame->variant_id,
                'title' => "Voucher Premium #{$i}",
                'description' => 'Produk game resmi',
                'price' => 10000 * $i,
                'status' => 'ACTIVE',
            ]);
        }

        // 1 listing di kategori Software dengan kata "Premium" (harus tersaring oleh category_id)
        $softwareListing = Listing::factory()->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $varSoftware->variant_id,
            'title' => 'Lisensi Premium Tahunan',
            'description' => 'Produk software',
            'price' => 500000,
            'status' => 'ACTIVE',
        ]);

        $response = $this->get(route('marketplace.index', [
            'q' => 'PrEmIuM',
            'category_id' => $catGame->category_id,
            'sort' => 'price_asc',
        ]));

        $response->assertOk();
        $listings = $response->viewData('listings');
        $this->assertSame(13, $listings->total());
        $this->assertCount(12, $listings->items());
        $this->assertNotContains($softwareListing->listing_id, $listings->pluck('listing_id')->all());

        // Pastikan harga terurut menaik dan query string tetap terbawa pada link halaman 2
        $prices = $listings->pluck('price')->map(fn ($p) => (float) $p)->all();
        $sortedPrices = $prices;
        sort($sortedPrices);
        $this->assertSame($sortedPrices, $prices);

        $nextPageUrl = $listings->nextPageUrl();
        $this->assertNotNull($nextPageUrl);
        $this->assertStringContainsString('q=PrEmIuM', $nextPageUrl);
        $this->assertStringContainsString('category_id='.$catGame->category_id, $nextPageUrl);
        $this->assertStringContainsString('sort=price_asc', $nextPageUrl);
    }

    /**
     * Pencarian listing pada halaman seller juga bersifat case-insensitive.
     */
    public function test_seller_listing_search_is_case_insensitive(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['category_id' => $category->category_id, 'product_name' => 'Discord Nitro', 'is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id, 'variant_name' => 'Boost 1 Bulan', 'is_active' => true]);

        $listing = Listing::factory()->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'title' => 'Langganan Nitro Resmi',
            'status' => 'ACTIVE',
        ]);

        foreach (['nitro', 'NITRO', 'NiTrO'] as $keyword) {
            $response = $this->actingAs($seller)->get(route('seller.listings.index', ['q' => $keyword]));
            $response->assertOk();
            $listings = $response->viewData('listings');
            $this->assertContains($listing->listing_id, $listings->pluck('listing_id')->all());
        }
    }

    /**
     * MTG-02 & MTG-04:
     * - Halaman Marketplace menampilkan tombol '+ Buat Listing' (tidak lagi 'Ingin Berjualan?') yang mudah diakses di mobile & desktop.
     * - Panel dropdown filter kategori menggunakan struktur responsif grid-cols-1 md:grid-cols-3 tanpa overflow di mobile.
     */
    public function test_marketplace_displays_buat_listing_cta_and_responsive_category_filter_panel(): void
    {
        $response = $this->get(route('marketplace.index'));
        $response->assertOk();

        $response->assertSee('+ Buat Listing');
        $response->assertDontSee('Ingin Berjualan?');
        $response->assertSee('data-cy="btn-buat-listing"', false);
        $response->assertSee('grid-cols-1 md:grid-cols-3', false);
        $response->assertSee('max-h-[70vh]', false);
        $response->assertSee('max-w-[calc(100vw-2rem)]', false);
    }
}
