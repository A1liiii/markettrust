<?php

namespace Tests\Feature\MarketTrust;

use App\Models\Listing;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceUiResponsivenessTest extends TestCase
{
    use RefreshDatabase;

    public function test_mtg_05_marketplace_detail_renders_high_contrast_category_and_product_badges(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::factory()->create([
            'category_name' => 'Voucher & Top Up',
            'is_active' => true,
        ]);
        $product = Product::factory()->create([
            'category_id' => $category->category_id,
            'product_name' => 'Valorant Points',
            'is_active' => true,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->product_id,
            'variant_name' => '2400 VP Instant',
            'is_active' => true,
        ]);
        $listing = Listing::factory()->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'title' => 'Top Up Valorant 2400 VP Resmi',
            'price' => 250000,
            'status' => 'ACTIVE',
        ]);

        $response = $this->get(route('marketplace.show', $listing));
        $response->assertOk();

        $html = (string) $response->getContent();

        $this->assertStringNotContainsString('absolute top-3 left-3 glass-badge glass-badge-primary', $html);
        $this->assertMatchesRegularExpression(
            '/<span[^>]*class="[^"]*bg-white\/95 text-indigo-700[^"]*"[^>]*data-cy="hero-category-badge"[^>]*>\s*Voucher &amp; Top Up\s*<\/span>/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<span[^>]*class="[^"]*bg-white\/95 text-slate-800[^"]*"[^>]*data-cy="hero-product-badge"[^>]*>\s*Valorant Points\s*<\/span>/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/<span[^>]*class="[^"]*bg-indigo-50 text-indigo-700[^"]*"[^>]*data-cy="detail-category-badge"[^>]*>\s*Voucher &amp; Top Up\s*<\/span>/s',
            $html
        );
    }

    public function test_mtg_06_authenticated_floating_pagination_avoids_chat_bubble_collision_and_card_badges_match_contrast(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $buyer = User::factory()->create(['account_status' => 'ACTIVE']);

        $category = ProductCategory::factory()->create([
            'category_name' => 'Akun Game',
            'is_active' => true,
        ]);
        $product = Product::factory()->create([
            'category_id' => $category->category_id,
            'product_name' => 'Mobile Legends',
            'is_active' => true,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->product_id,
            'variant_name' => 'Mythic Immortal',
            'is_active' => true,
        ]);

        Listing::factory()->count(14)->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'price' => 150000,
            'status' => 'ACTIVE',
        ]);

        $response = $this->actingAs($buyer)->get(route('marketplace.index'));
        $response->assertOk();

        $html = (string) $response->getContent();

        $this->assertMatchesRegularExpression(
            '/<div[^>]*class="[^"]*fixed bottom-5 left-1\/2 -translate-x-1\/2[^"]*bg-white\/95 p-1 border border-white\/90[^"]*max-w-\[calc\(100vw-10\.5rem\)\][^"]*"[^>]*data-cy="marketplace-pagination"/s',
            $html
        );
        $this->assertFloatingPaginationNotTrappedInBackdropAncestor($html, 'marketplace-pagination');
        $this->assertMatchesRegularExpression(
            '/<span[^>]*class="[^"]*bg-white\/95[^"]*text-indigo-700[^"]*"[^>]*data-cy="card-category-badge"/s',
            $html
        );
    }

    public function test_mtg_06_guest_floating_pagination_stays_centered_within_viewport(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['category_id' => $category->category_id, 'is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id, 'is_active' => true]);

        Listing::factory()->count(14)->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'price' => 100000,
            'status' => 'ACTIVE',
        ]);

        $response = $this->get(route('marketplace.index'));
        $response->assertOk();

        $html = (string) $response->getContent();

        $this->assertMatchesRegularExpression(
            '/<div[^>]*class="[^"]*fixed bottom-5 left-1\/2 -translate-x-1\/2[^"]*bg-white\/95 p-1 border border-white\/90[^"]*max-w-\[calc\(100vw-2rem\)\][^"]*"[^>]*data-cy="marketplace-pagination"/s',
            $html
        );
        $this->assertFloatingPaginationNotTrappedInBackdropAncestor($html, 'marketplace-pagination');
    }

    public function test_seller_listings_uses_forum_style_centered_floating_pagination(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['category_id' => $category->category_id, 'is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id, 'is_active' => true]);

        Listing::factory()->count(14)->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'price' => 120000,
            'status' => 'ACTIVE',
        ]);

        $response = $this->actingAs($seller)->get(route('seller.listings.index'));
        $response->assertOk();

        $html = (string) $response->getContent();

        $this->assertMatchesRegularExpression(
            '/<div[^>]*class="[^"]*fixed bottom-5 left-1\/2 -translate-x-1\/2[^"]*bg-white\/95 p-1 border border-white\/90[^"]*max-w-\[calc\(100vw-10\.5rem\)\][^"]*"[^>]*data-cy="seller-listings-pagination"/s',
            $html
        );
        $this->assertFloatingPaginationNotTrappedInBackdropAncestor($html, 'seller-listings-pagination');
    }

    private function assertFloatingPaginationNotTrappedInBackdropAncestor(string $html, string $dataCy): void
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);

        $paginationNodes = $xpath->query(sprintf('//*[@data-cy="%s"]', $dataCy));
        $this->assertNotFalse($paginationNodes);
        $this->assertSame(1, $paginationNodes->length);

        $trappingAncestors = $xpath->query(sprintf(
            '//*[@data-cy="%s"]/ancestor::*[contains(concat(" ", normalize-space(@class), " "), " glass-panel ") or contains(concat(" ", normalize-space(@class), " "), " glass-card ") or contains(concat(" ", normalize-space(@class), " "), " backdrop-blur")]',
            $dataCy
        ));
        $this->assertNotFalse($trappingAncestors);
        $this->assertSame(
            0,
            $trappingAncestors->length,
            sprintf('Floating pagination [%s] must not be nested inside a backdrop-filter/transform ancestor that breaks position:fixed viewport tracking.', $dataCy)
        );
    }
}
