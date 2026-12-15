<?php

namespace Tests\Feature\MarketTrust;

use App\Models\Listing;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Mtg11Mtg12UploadAndGoogleTrustTest extends TestCase
{
    use RefreshDatabase;

    /**
     * MTG-11: Halaman create listing menampilkan live preview multiple foto beserta tombol hapus sebelum submit.
     */
    public function test_mtg_11_create_listing_view_renders_live_multiple_photo_preview_and_removal_controls(): void
    {
        $seller = User::factory()->create([
            'account_type' => 'USER',
            'account_status' => 'ACTIVE',
        ]);
        ProductVariant::factory()->create(['is_active' => true]);

        $response = $this->actingAs($seller)->get(route('seller.listings.create'));

        $response->assertOk();
        $response->assertSee('name="images[]"', false);
        $response->assertSee('data-cy="image-preview-container"', false);
        $response->assertSee('data-cy="images-preview-grid"', false);
        $response->assertSee('data-cy="btn-clear-all-preview-images"', false);
        $response->assertSee('data-cy="image-preview-feedback"', false);
        $response->assertSee('btn-remove-preview-image', false);
        $response->assertSee('new DataTransfer()', false);
    }

    /**
     * MTG-11: Halaman edit listing menampilkan kontrol foto lama, sisa slot, dan live preview multiple foto baru.
     */
    public function test_mtg_11_edit_listing_view_renders_existing_photos_slot_summary_and_live_preview_controls(): void
    {
        $seller = User::factory()->create([
            'account_type' => 'USER',
            'account_status' => 'ACTIVE',
        ]);
        $variant = ProductVariant::factory()->create(['is_active' => true]);
        $listing = Listing::factory()->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'image_urls' => [
                '/storage/listings/existing-1.png',
                '/storage/listings/existing-2.png',
            ],
        ]);

        $response = $this->actingAs($seller)->get(route('seller.listings.edit', $listing));

        $response->assertOk();
        $response->assertSee('name="keep_images[]"', false);
        $response->assertSee('data-keep-image-card', false);
        $response->assertSee('data-cy="images-slot-summary"', false);
        $response->assertSee('data-cy="image-preview-container"', false);
        $response->assertSee('data-cy="images-preview-grid"', false);
        $response->assertSee('data-cy="btn-clear-all-preview-images"', false);
        $response->assertSee('btn-remove-preview-image', false);
        $response->assertSee('new DataTransfer()', false);
    }

    /**
     * MTG-11: Upload multiple foto saat create dan edit (kombinasi foto lama + baru maks. 4) berfungsi sesuai validasi.
     */
    public function test_mtg_11_seller_can_store_and_update_multiple_images_and_respects_max_four_limit(): void
    {
        Storage::fake('public');
        config()->set('services.supabase.url', null);
        config()->set('services.supabase.secret_key', null);

        $seller = User::factory()->create([
            'account_type' => 'USER',
            'account_status' => 'ACTIVE',
        ]);
        $variant = ProductVariant::factory()->create(['is_active' => true]);

        $photo1 = UploadedFile::fake()->image('bukti-1.png', 400, 300);
        $photo2 = UploadedFile::fake()->image('bukti-2.jpg', 400, 300);

        $createResponse = $this->actingAs($seller)->post(route('seller.listings.store'), [
            'variant_id' => $variant->variant_id,
            'title' => 'Listing Multi Foto MTG-11',
            'description' => 'Pengujian upload beberapa foto sekaligus.',
            'price' => 120000,
            'delivery_method' => 'Data Akun via Chat Aman',
            'estimated_delivery_value' => 15,
            'estimated_delivery_unit' => 'MINUTE',
            'status' => 'ACTIVE',
            'images' => [$photo1, $photo2],
        ]);

        $createResponse->assertRedirect(route('seller.listings.index'));

        $listing = Listing::where('title', 'Listing Multi Foto MTG-11')->firstOrFail();
        $this->assertCount(2, $listing->all_image_urls);

        $keptFirstImage = $listing->all_image_urls[0];
        $newPhoto3 = UploadedFile::fake()->image('bukti-3.png', 400, 300);
        $newPhoto4 = UploadedFile::fake()->image('bukti-4.webp', 400, 300);

        $updateResponse = $this->actingAs($seller)->put(route('seller.listings.update', $listing), [
            'variant_id' => $variant->variant_id,
            'title' => 'Listing Multi Foto MTG-11 Updated',
            'description' => 'Mempertahankan 1 foto lama dan menambah 2 foto baru.',
            'price' => 130000,
            'delivery_method' => 'Data Akun via Chat Aman',
            'estimated_delivery_value' => 15,
            'estimated_delivery_unit' => 'MINUTE',
            'status' => 'ACTIVE',
            'keep_images' => [$keptFirstImage],
            'images' => [$newPhoto3, $newPhoto4],
        ]);

        $updateResponse->assertRedirect(route('seller.listings.index'));

        $listing->refresh();
        $this->assertCount(3, $listing->all_image_urls);
        $this->assertSame($keptFirstImage, $listing->all_image_urls[0]);

        // Kombinasi 3 foto lama + 2 foto baru (total 5 > 4) wajib ditolak
        $exceedResponse = $this->actingAs($seller)->put(route('seller.listings.update', $listing), [
            'variant_id' => $variant->variant_id,
            'title' => 'Listing Melebihi Batas Foto',
            'description' => 'Harus gagal karena total 5 foto.',
            'price' => 130000,
            'delivery_method' => 'Data Akun via Chat Aman',
            'estimated_delivery_value' => 15,
            'estimated_delivery_unit' => 'MINUTE',
            'status' => 'ACTIVE',
            'keep_images' => $listing->all_image_urls,
            'images' => [
                UploadedFile::fake()->image('extra-1.png', 400, 300),
                UploadedFile::fake()->image('extra-2.png', 400, 300),
            ],
        ]);

        $exceedResponse->assertSessionHasErrors('images');
    }

    /**
     * MTG-12: Halaman login dan registrasi menampilkan informasi kepercayaan Google OAuth yang akurat dan ringkas.
     */
    public function test_mtg_12_login_and_register_views_display_google_oauth_trust_and_privacy_info(): void
    {
        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();
        $loginResponse->assertSee('data-cy="google-oauth-trust-info"', false);
        $loginResponse->assertSee('nama, email, dan foto profil');
        $loginResponse->assertSee('openid, profile, email');
        $loginResponse->assertSee('tidak mengakses kata sandi');
        $loginResponse->assertSee('min-h-[calc(100vh-4.5rem)]', false);

        $registerResponse = $this->get(route('register'));
        $registerResponse->assertOk();
        $registerResponse->assertSee('data-cy="google-oauth-trust-info"', false);
        $registerResponse->assertSee('nama, email, dan foto profil');
        $registerResponse->assertSee('openid, profile, email');
        $registerResponse->assertSee('tidak mengakses kata sandi');
        $registerResponse->assertSee('grid grid-cols-1 sm:grid-cols-2 gap-3', false);
    }

    /**
     * MTG-12: Redirect Google OAuth hanya meminta scope minimal non-sensitif (openid, profile, email) sesuai informasi di UI.
     */
    public function test_mtg_12_google_oauth_redirect_requests_only_minimal_openid_profile_email_scopes(): void
    {
        config()->set('services.google.client_id', 'test-google-client-id.apps.googleusercontent.com');
        config()->set('services.google.client_secret', 'test-google-client-secret');
        config()->set('services.google.redirect', 'https://markettrust.store/auth/google/callback');

        $response = $this->get(route('auth.google'));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $queryParams);

        $this->assertSame('https://markettrust.store/auth/google/callback', $queryParams['redirect_uri'] ?? null);

        $scopes = preg_split('/\s+/', trim((string) ($queryParams['scope'] ?? ''))) ?: [];
        sort($scopes);

        $this->assertSame(['email', 'openid', 'profile'], $scopes);
    }
}
