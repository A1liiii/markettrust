<?php

namespace Tests\Feature\MarketTrust;

use App\Models\Listing;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\WishlistService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistFeatureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Buat paket listing aktif siap uji beserta seller-nya.
     *
     * @return array{seller: User, listing: Listing, variant: ProductVariant}
     */
    protected function createActiveListing(string $title = 'Akun Game Premium Digital'): array
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::factory()->create(['is_active' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->category_id,
            'is_active' => true,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->product_id,
            'is_active' => true,
        ]);

        $listing = Listing::factory()->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'title' => $title,
            'price' => 120000,
            'status' => 'ACTIVE',
        ]);

        return [
            'seller' => $seller,
            'listing' => $listing,
            'variant' => $variant,
        ];
    }

    public function test_guest_cannot_access_wishlist_or_toggle_endpoints(): void
    {
        ['listing' => $listing] = $this->createActiveListing();

        $this->get(route('wishlist.index'))->assertRedirect(route('login'));
        $this->post(route('wishlist.toggle', $listing))->assertRedirect(route('login'));
        $this->delete(route('wishlist.destroy', $listing))->assertRedirect(route('login'));

        $this->postJson(route('wishlist.toggle', $listing))->assertUnauthorized();
        $this->deleteJson(route('wishlist.destroy', $listing))->assertUnauthorized();
    }

    public function test_user_can_save_view_and_toggle_listing_in_wishlist_via_html_and_json(): void
    {
        ['listing' => $listing] = $this->createActiveListing('Akun Valorant Immortal Wishlist');
        $buyer = User::factory()->create(['account_status' => 'ACTIVE']);

        // 1. Simpan melalui endpoint JSON toggle
        $saveRes = $this->actingAs($buyer)->postJson(route('wishlist.toggle', $listing));
        $saveRes->assertOk()
            ->assertJson([
                'saved' => true,
                'wishlist_count' => 1,
            ]);

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $buyer->user_id,
            'listing_id' => $listing->listing_id,
        ]);

        // 2. Produk tampil di halaman /wishlist
        $pageRes = $this->actingAs($buyer)->get(route('wishlist.index'));
        $pageRes->assertOk();
        $pageRes->assertSee('Akun Valorant Immortal Wishlist');
        $pageRes->assertSee('1 Produk Tersimpan');

        // 3. Toggle ulang melalui JSON -> terhapus dari wishlist
        $unsaveRes = $this->actingAs($buyer)->postJson(route('wishlist.toggle', $listing));
        $unsaveRes->assertOk()
            ->assertJson([
                'saved' => false,
                'wishlist_count' => 0,
            ]);

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $buyer->user_id,
            'listing_id' => $listing->listing_id,
        ]);

        // 4. Fallback HTML form POST juga berfungsi normal
        $htmlSaveRes = $this->actingAs($buyer)
            ->from(route('marketplace.show', $listing))
            ->post(route('wishlist.toggle', $listing));
        $htmlSaveRes->assertRedirect(route('marketplace.show', $listing));
        $htmlSaveRes->assertSessionHas('success');

        $this->assertSame(1, Wishlist::where('user_id', $buyer->user_id)->count());
    }

    public function test_duplicate_wishlist_save_is_prevented_at_service_and_database_level(): void
    {
        ['listing' => $listing] = $this->createActiveListing('Voucher Steam Anti Duplikat');
        $buyer = User::factory()->create(['account_status' => 'ACTIVE']);
        $service = app(WishlistService::class);

        $first = $service->save($buyer, $listing);
        $this->assertTrue($first['saved']);
        $this->assertFalse($first['already_saved']);
        $this->assertSame(1, $first['wishlist_count']);

        $second = $service->save($buyer, $listing);
        $this->assertTrue($second['saved']);
        $this->assertTrue($second['already_saved']);
        $this->assertSame(1, $second['wishlist_count']);
        $this->assertSame(1, Wishlist::where('user_id', $buyer->user_id)->where('listing_id', $listing->listing_id)->count());

        // Constraint unik pada tabel wishlists wajib menolak penyisipan ganda secara langsung
        $this->expectException(UniqueConstraintViolationException::class);
        Wishlist::create([
            'user_id' => $buyer->user_id,
            'listing_id' => $listing->listing_id,
        ]);
    }

    public function test_user_cannot_save_own_listing_or_non_active_listing(): void
    {
        ['seller' => $seller, 'listing' => $activeListing, 'variant' => $variant] = $this->createActiveListing('Listing Milik Sendiri');
        $buyer = User::factory()->create(['account_status' => 'ACTIVE']);

        // 1. Seller tidak boleh menyimpan listing miliknya sendiri
        $ownRes = $this->actingAs($seller)->postJson(route('wishlist.toggle', $activeListing));
        $ownRes->assertStatus(422);
        $this->assertSame(0, Wishlist::count());

        // 2. Listing DRAFT / CLOSED tidak boleh disimpan baru
        $closedListing = Listing::factory()->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'title' => 'Listing Sudah Ditutup',
            'price' => 50000,
            'status' => 'CLOSED',
        ]);

        $closedRes = $this->actingAs($buyer)->postJson(route('wishlist.toggle', $closedListing));
        $closedRes->assertStatus(422);
        $this->assertSame(0, Wishlist::count());
    }

    public function test_user_can_remove_saved_listing_including_closed_listing_and_filter_by_availability(): void
    {
        ['seller' => $seller, 'listing' => $activeListing, 'variant' => $variant] = $this->createActiveListing('Produk Aktif Tersedia');
        $closedLaterListing = Listing::factory()->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'title' => 'Produk Kemudian Ditutup',
            'price' => 85000,
            'status' => 'ACTIVE',
        ]);

        $buyer = User::factory()->create(['account_status' => 'ACTIVE']);

        $this->actingAs($buyer)->postJson(route('wishlist.toggle', $activeListing))->assertOk();
        $this->actingAs($buyer)->postJson(route('wishlist.toggle', $closedLaterListing))->assertOk();

        // Penjual menutup salah satu listing setelah disimpan buyer
        $closedLaterListing->update(['status' => 'CLOSED']);

        // Filter Tersedia hanya menampilkan listing ACTIVE
        $availableRes = $this->actingAs($buyer)->get(route('wishlist.index', ['status' => 'available']));
        $availableRes->assertOk();
        $availableRes->assertSee('Produk Aktif Tersedia');
        $availableRes->assertDontSee('Produk Kemudian Ditutup');

        // Filter Tidak Tersedia hanya menampilkan listing CLOSED dengan badge status
        $unavailableRes = $this->actingAs($buyer)->get(route('wishlist.index', ['status' => 'unavailable']));
        $unavailableRes->assertOk();
        $unavailableRes->assertSee('Produk Kemudian Ditutup');
        $unavailableRes->assertSee('Tidak Tersedia');
        $unavailableRes->assertDontSee('Produk Aktif Tersedia');

        // Buyer tetap dapat menghapus listing yang sudah CLOSED melalui DELETE /wishlist/{listing}
        $deleteRes = $this->actingAs($buyer)->deleteJson(route('wishlist.destroy', $closedLaterListing));
        $deleteRes->assertOk()
            ->assertJson([
                'removed' => true,
                'wishlist_count' => 1,
            ]);

        $this->assertDatabaseMissing('wishlists', [
            'user_id' => $buyer->user_id,
            'listing_id' => $closedLaterListing->listing_id,
        ]);
        $this->assertDatabaseHas('wishlists', [
            'user_id' => $buyer->user_id,
            'listing_id' => $activeListing->listing_id,
        ]);
    }

    public function test_wishlist_data_is_strictly_isolated_per_user(): void
    {
        ['listing' => $listing] = $this->createActiveListing('Item Rahasia User A');
        $userA = User::factory()->create(['account_status' => 'ACTIVE']);
        $userB = User::factory()->create(['account_status' => 'ACTIVE']);

        $this->actingAs($userA)->postJson(route('wishlist.toggle', $listing))->assertOk();

        // User B tidak melihat wishlist milik User A
        $userBIndex = $this->actingAs($userB)->get(route('wishlist.index'));
        $userBIndex->assertOk();
        $userBIndex->assertDontSee('Item Rahasia User A');
        $userBIndex->assertSee('Daftar Produk Tersimpan Masih Kosong');

        // User B memanggil DELETE tidak menghapus wishlist milik User A
        $this->actingAs($userB)->deleteJson(route('wishlist.destroy', $listing))
            ->assertOk()
            ->assertJson(['removed' => false, 'wishlist_count' => 0]);

        $this->assertDatabaseHas('wishlists', [
            'user_id' => $userA->user_id,
            'listing_id' => $listing->listing_id,
        ]);
    }

    public function test_marketplace_pages_and_navbar_render_wishlist_controls_and_sync_cache_count(): void
    {
        ['seller' => $seller, 'listing' => $listing] = $this->createActiveListing('Lisensi Canva Pro Tahunan');
        $buyer = User::factory()->create(['account_status' => 'ACTIVE']);

        // Sebelum simpan: tombol simpan muncul di Marketplace & Detail, counter navbar 0
        $indexBefore = $this->actingAs($buyer)->get(route('marketplace.index'));
        $indexBefore->assertOk();
        $indexBefore->assertSee('data-cy="btn-wishlist-toggle-'.$listing->listing_id.'"', false);
        $indexBefore->assertSee('data-cy="nav-wishlist"', false);
        $indexBefore->assertSee('data-cy="nav-wishlist-mobile"', false);

        $detailBefore = $this->actingAs($buyer)->get(route('marketplace.show', $listing));
        $detailBefore->assertOk();
        $detailBefore->assertSee('Simpan ke Wishlist');

        // Simpan listing -> cache wishlistCount otomatis ter-invalidasi
        $this->actingAs($buyer)->postJson(route('wishlist.toggle', $listing))->assertOk();
        $this->assertSame(1, $buyer->fresh()->wishlistCount());

        // Sesudah simpan: detail menampilkan "Tersimpan di Wishlist"
        $detailAfter = $this->actingAs($buyer->fresh())->get(route('marketplace.show', $listing));
        $detailAfter->assertOk();
        $detailAfter->assertSee('Tersimpan di Wishlist');

        // Seller sendiri tidak melihat tombol simpan pada listing miliknya di Marketplace
        $sellerIndex = $this->actingAs($seller)->get(route('marketplace.index'));
        $sellerIndex->assertOk();
        $sellerIndex->assertDontSee('data-cy="btn-wishlist-toggle-'.$listing->listing_id.'"', false);
    }
}
