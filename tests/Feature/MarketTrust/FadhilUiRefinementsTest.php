<?php

namespace Tests\Feature\MarketTrust;

use App\Models\Listing;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FadhilUiRefinementsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Memastikan user tanpa foto profil merender avatar default inisial berwarna deterministik pada profil, edit profil, dan navbar.
     */
    public function test_empty_profile_photo_renders_colored_initial_avatar_on_profile_and_navbar(): void
    {
        $fadhil = User::factory()->create([
            'username' => 'fadhil_tester',
            'avatar_url' => null,
            'account_status' => 'ACTIVE',
        ]);

        $cunzz = User::factory()->create([
            'username' => 'cunzz_tester',
            'avatar_url' => null,
            'account_status' => 'ACTIVE',
        ]);

        $profileResponse = $this->actingAs($fadhil)->get(route('profile.show', $fadhil->user_id));
        $profileResponse->assertOk();
        $profileResponse->assertSee('data-avatar-default="true"', false);
        $profileResponse->assertSee('data-avatar-initial="F"', false);
        $profileResponse->assertSee('data-avatar-color="violet"', false);
        $profileResponse->assertSee($fadhil->avatar_style, false);

        $editResponse = $this->actingAs($fadhil)->get(route('profile.edit'));
        $editResponse->assertOk();
        $editResponse->assertSee('data-avatar-initial="F"', false);
        $editResponse->assertSee('data-avatar-color="violet"', false);

        $otherProfileResponse = $this->actingAs($fadhil)->get(route('profile.show', $cunzz->user_id));
        $otherProfileResponse->assertOk();
        $otherProfileResponse->assertSee('data-avatar-initial="C"', false);
        $otherProfileResponse->assertSee('data-avatar-color="emerald"', false);
        $otherProfileResponse->assertSee($cunzz->avatar_style, false);
    }

    /**
     * Memastikan user yang memiliki foto profil tetap menampilkan elemen gambar dengan fallback avatar inisial berwarna.
     */
    public function test_user_with_avatar_url_renders_photo_with_colored_initial_fallback(): void
    {
        $user = User::factory()->create([
            'username' => 'kayee_photo',
            'avatar_url' => 'https://example.com/avatars/kayee.png',
            'account_status' => 'ACTIVE',
        ]);

        $response = $this->actingAs($user)->get(route('profile.show', $user->user_id));

        $response->assertOk();
        $response->assertSee('src="https://example.com/avatars/kayee.png"', false);
        $response->assertSee('data-avatar-initial="K"', false);
        $response->assertSee('data-avatar-color="cyan"', false);
    }

    /**
     * Memastikan tombol checkout pada halaman detail produk marketplace bertuliskan "Beli Sekarang" tanpa "(Rekber)" dan avatar penjual berwarna sesuai inisial.
     */
    public function test_marketplace_detail_renders_beli_sekarang_button_without_rekber_and_colored_seller_avatar(): void
    {
        $seller = User::factory()->create([
            'username' => 'kayee_seller',
            'avatar_url' => null,
            'account_status' => 'ACTIVE',
        ]);
        $buyer = User::factory()->create([
            'username' => 'ali_buyer',
            'avatar_url' => null,
            'account_status' => 'ACTIVE',
        ]);
        $variant = ProductVariant::factory()->create(['is_active' => true]);
        $listing = Listing::factory()->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'title' => 'Akun Game Digital Premium',
            'price' => 150000,
            'status' => 'ACTIVE',
        ]);

        $response = $this->actingAs($buyer)->get(route('marketplace.show', $listing));

        $response->assertOk();
        $response->assertSee('data-cy="btn-beli-sekarang"', false);
        $response->assertSee('<span>Beli Sekarang</span>', false);
        $response->assertDontSee('Beli Sekarang (Rekber)');
        $response->assertSee('data-avatar-initial="K"', false);
        $response->assertSee('data-avatar-color="cyan"', false);
    }

    /**
     * Memastikan endpoint pencarian user mengembalikan metadata avatar inisial dan warna untuk tampilan JS dinamis.
     */
    public function test_user_search_endpoint_returns_initial_avatar_metadata(): void
    {
        $requester = User::factory()->create([
            'username' => 'ali_requester',
            'account_status' => 'ACTIVE',
        ]);
        $target = User::factory()->create([
            'username' => 'zinky_target',
            'avatar_url' => null,
            'account_status' => 'ACTIVE',
        ]);

        $response = $this->actingAs($requester)->getJson(route('users.search', ['q' => 'zinky_target']));

        $response->assertOk();
        $response->assertJsonFragment([
            'user_id' => $target->user_id,
            'username' => 'zinky_target',
            'avatar_url' => null,
            'avatar_initial' => 'Z',
            'avatar_color' => 'amber',
            'avatar_style' => $target->avatar_style,
        ]);
    }

    /**
     * Memastikan footer publik memiliki struktur responsif yang rapi dengan teks dan badge yang tetap utuh.
     */
    public function test_public_footer_renders_responsive_layout_and_required_copy(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('flex-col lg:flex-row justify-between items-center', false);
        $response->assertSee('text-center lg:text-left text-xs sm:text-sm font-medium leading-relaxed', false);
        $response->assertSee('Platform Marketplace & Rekber Digital Terpercaya.', false);
        $response->assertSee('Transaksi Item Aman');
        $response->assertSee('Rekber Otomatis');
        $response->assertSee('Komplain');
    }
}
