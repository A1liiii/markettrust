<?php

namespace Tests\Feature\MarketTrust;

use App\Models\Agreement;
use App\Models\Conversation;
use App\Models\ForumComment;
use App\Models\ForumPost;
use App\Models\Listing;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\SellerPayoutAccount;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ForumService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class IdempotencySubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_middleware_prevents_duplicate_form_submission_within_lock_window(): void
    {
        $user = User::factory()->create([
            'account_status' => 'ACTIVE',
        ]);

        $payload = [
            'category_code' => 'GENERAL',
            'title' => 'Diskusi Topik Unik Anti Spam',
            'content' => 'Ini adalah konten diskusi untuk pengujian idempotensi form.',
        ];

        $response1 = $this->actingAs($user)->post(route('forum.store'), $payload);
        $response1->assertRedirect();
        $this->assertEquals(1, ForumPost::where('author_id', $user->user_id)->count());

        $response2 = $this->actingAs($user)->post(route('forum.store'), $payload);
        $response2->assertSessionHas('warning');

        $this->assertEquals(1, ForumPost::where('author_id', $user->user_id)->count());
    }

    public function test_middleware_returns_429_for_duplicate_json_requests(): void
    {
        $user = User::factory()->create([
            'account_status' => 'ACTIVE',
        ]);

        $payload = [
            'category_code' => 'GENERAL',
            'title' => 'Diskusi API Unik Anti Spam',
            'content' => 'Ini adalah konten diskusi API.',
        ];

        $response1 = $this->actingAs($user)->postJson(route('forum.store'), $payload);
        $response1->assertRedirect();

        $response2 = $this->actingAs($user)->postJson(route('forum.store'), $payload);
        $response2->assertStatus(429);
        $response2->assertJsonStructure(['message']);

        $this->assertEquals(1, ForumPost::where('author_id', $user->user_id)->count());
    }

    public function test_forum_service_deduplication_guard_returns_existing_post(): void
    {
        $user = User::factory()->create([
            'account_status' => 'ACTIVE',
        ]);

        $forumService = app(ForumService::class);

        $data = [
            'category_code' => 'GENERAL',
            'title' => 'Direct Service Deduplication Test',
            'content' => 'Konten langsung ke service layer.',
        ];

        $post1 = $forumService->createPost($user, $data);
        $this->assertNotNull($post1->post_id);

        $post2 = $forumService->createPost($user, $data);

        $this->assertEquals($post1->post_id, $post2->post_id);
        $this->assertEquals(1, ForumPost::where('author_id', $user->user_id)->count());
    }

    public function test_middleware_allows_identical_payload_on_different_resource_paths(): void
    {
        $author = User::factory()->create(['account_status' => 'ACTIVE']);
        $commenter = User::factory()->create(['account_status' => 'ACTIVE']);

        $postA = ForumPost::create([
            'author_id' => $author->user_id,
            'category_code' => 'GENERAL',
            'title' => 'Diskusi Pertama',
            'content' => 'Konten diskusi pertama yang cukup panjang.',
            'status' => 'ACTIVE',
        ]);

        $postB = ForumPost::create([
            'author_id' => $author->user_id,
            'category_code' => 'GENERAL',
            'title' => 'Diskusi Kedua',
            'content' => 'Konten diskusi kedua yang cukup panjang.',
            'status' => 'ACTIVE',
        ]);

        $sameComment = ['content' => 'Terima kasih atas informasinya!'];

        $resA = $this->actingAs($commenter)->postJson(route('forum.comments.store', $postA->post_id), $sameComment);
        $resA->assertOk();

        $resB = $this->actingAs($commenter)->postJson(route('forum.comments.store', $postB->post_id), $sameComment);
        $resB->assertOk();

        $resDuplicateA = $this->actingAs($commenter)->postJson(route('forum.comments.store', $postA->post_id), $sameComment);
        $resDuplicateA->assertStatus(429);

        $this->assertEquals(1, ForumComment::where('post_id', $postA->post_id)->count());
        $this->assertEquals(1, ForumComment::where('post_id', $postB->post_id)->count());
    }

    public function test_middleware_releases_lock_after_validation_failure(): void
    {
        $user = User::factory()->create(['account_status' => 'ACTIVE']);

        $invalidPayload = [
            'category_code' => 'GENERAL',
            'title' => '',
            'content' => '',
        ];

        $res1 = $this->actingAs($user)->post(route('forum.store'), $invalidPayload);
        $res1->assertSessionHasErrors(['title', 'content']);

        $res2 = $this->actingAs($user)->post(route('forum.store'), $invalidPayload);
        $res2->assertSessionHasErrors(['title', 'content']);
        $res2->assertSessionMissing('warning');
    }

    public function test_middleware_skips_read_only_fee_preview_endpoint(): void
    {
        $user = User::factory()->create(['account_status' => 'ACTIVE']);
        $payload = [
            'base_price' => 100000,
            'fee_type' => 'EXCLUDE',
        ];

        $res1 = $this->actingAs($user)->postJson(route('fee.preview'), $payload);
        $res1->assertOk();

        $res2 = $this->actingAs($user)->postJson(route('fee.preview'), $payload);
        $res2->assertOk();
    }

    public function test_forum_service_comment_deduplication_guard_returns_existing_comment(): void
    {
        $author = User::factory()->create(['account_status' => 'ACTIVE']);
        $commenter = User::factory()->create(['account_status' => 'ACTIVE']);

        $post = ForumPost::create([
            'author_id' => $author->user_id,
            'category_code' => 'GENERAL',
            'title' => 'Diskusi Service Comment Dedup',
            'content' => 'Konten untuk pengujian deduplikasi komentar di service.',
            'status' => 'ACTIVE',
        ]);

        $forumService = app(ForumService::class);

        $comment1 = $forumService->addComment($commenter, $post, 'Komentar identik dalam 10 detik');
        $comment2 = $forumService->addComment($commenter, $post, 'Komentar identik dalam 10 detik');

        $this->assertEquals($comment1->comment_id, $comment2->comment_id);
        $this->assertEquals(1, ForumComment::where('post_id', $post->post_id)->count());
    }

    public function test_duplicate_listing_and_checkout_submissions_create_only_one_record(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $buyer = User::factory()->create(['account_status' => 'ACTIVE']);

        $category = ProductCategory::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['category_id' => $category->category_id, 'is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id, 'is_active' => true]);

        $listingToken = (string) Str::uuid();
        $listingPayload = [
            'submission_token' => $listingToken,
            'variant_id' => $variant->variant_id,
            'title' => 'Listing Anti Duplikat Backend',
            'description' => 'Deskripsi lengkap listing anti duplikat backend.',
            'price' => 75000,
            'delivery_method' => 'Transfer Akun via Chat',
            'estimated_delivery_value' => 30,
            'estimated_delivery_unit' => 'MINUTE',
            'status' => 'ACTIVE',
        ];

        $listingRes1 = $this->actingAs($seller)->post(route('seller.listings.store'), $listingPayload);
        $listingRes1->assertRedirect(route('seller.listings.index'));

        $listingRes2 = $this->actingAs($seller)->post(route('seller.listings.store'), $listingPayload);
        $listingRes2->assertSessionHas('warning');
        $this->assertEquals(1, Listing::where('seller_id', $seller->user_id)->count());

        $listing = Listing::where('seller_id', $seller->user_id)->firstOrFail();
        $checkoutToken = (string) Str::uuid();
        $checkoutPayload = [
            'submission_token' => $checkoutToken,
            'expected_price' => 75000,
        ];

        $checkoutRes1 = $this->actingAs($buyer)->post(route('marketplace.checkout.confirm', $listing), $checkoutPayload);
        $checkoutRes1->assertRedirect();

        $checkoutRes2 = $this->actingAs($buyer)->post(route('marketplace.checkout.confirm', $listing), $checkoutPayload);
        $checkoutRes2->assertSessionHas('warning');
        $this->assertEquals(1, Transaction::where('listing_id', $listing->listing_id)->count());
    }

    public function test_triple_click_on_rendered_forum_form_across_slow_sequential_queue_creates_only_one_post(): void
    {
        $user = User::factory()->create(['account_status' => 'ACTIVE']);

        $createPage = $this->actingAs($user)->get(route('forum.create'));
        $createPage->assertOk();

        preg_match('/name="_idempotency_token"\s+value="([^"]+)"/', (string) $createPage->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $formToken = $matches[1];

        $payload = [
            '_idempotency_token' => $formToken,
            'category_code' => 'GENERAL',
            'title' => 'Tips sukses usia muda',
            'content' => 'Konten pengujian klik 3 kali pada antrean server lambat 14 detik.',
        ];

        $res1 = $this->actingAs($user)
            ->from(route('forum.create'))
            ->post(route('forum.store'), $payload);
        $res1->assertRedirect();
        $createdPost = ForumPost::where('author_id', $user->user_id)->firstOrFail();
        $expectedPostUrl = route('forum.show', $createdPost->post_id);
        $res1->assertRedirect($expectedPostUrl);

        $this->travel(14)->seconds();

        $res2 = $this->actingAs($user)
            ->from(route('forum.create'))
            ->post(route('forum.store'), $payload);
        $res2->assertRedirect($expectedPostUrl);
        $res2->assertSessionHas('warning');

        $this->travel(14)->seconds();

        $res3 = $this->actingAs($user)
            ->from(route('forum.create'))
            ->post(route('forum.store'), $payload);
        $res3->assertRedirect($expectedPostUrl);
        $res3->assertSessionHas('warning');

        $this->assertEquals(1, ForumPost::where('author_id', $user->user_id)->count());
    }

    public function test_mobile_navbar_hides_register_button_and_forms_omit_idempotency_spinners(): void
    {
        $homeRes = $this->get(route('home'));
        $homeRes->assertOk();
        $homeHtml = (string) $homeRes->getContent();

        $this->assertMatchesRegularExpression(
            '/<a[^>]*class="[^"]*hidden md:inline-flex[^"]*"[^>]*data-cy="nav-register"/s',
            $homeHtml
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<div id="mobile-menu"[^>]*>.*?data-cy="nav-register".*?<\/div>/s',
            $homeHtml
        );

        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $buyer = User::factory()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['category_id' => $category->category_id, 'is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id, 'is_active' => true]);
        $listing = Listing::factory()->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'price' => 50000,
            'status' => 'ACTIVE',
        ]);

        $createListingRes = $this->actingAs($seller)->get(route('seller.listings.create'));
        $createListingRes->assertOk();
        $createListingRes->assertDontSee('Menyimpan Penawaran...', false);

        $checkoutReviewRes = $this->actingAs($buyer)->get(route('marketplace.checkout.review', $listing));
        $checkoutReviewRes->assertOk();
        $checkoutReviewRes->assertDontSee('Memproses Kesepakatan Final...', false);

        $appJsContent = file_get_contents(resource_path('js/app.js'));
        $this->assertStringNotContainsString('initGlobalFormIdempotency', (string) $appJsContent);
        $this->assertStringNotContainsString('Memproses...', (string) $appJsContent);
    }

    public function test_listing_spam_with_different_tokens_and_tabs_creates_only_one_listing(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['category_id' => $category->category_id, 'is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id, 'is_active' => true]);

        // Simulasikan 2 tab berbeda atau reload form setelah warning (token berbeda, isi sama)
        $tab1 = $this->actingAs($seller)->get(route('seller.listings.create'));
        $tab1->assertOk();
        preg_match('/name="_idempotency_token"\s+value="([^"]+)"/', (string) $tab1->getContent(), $idem1);
        preg_match('/name="submission_token"\s+value="([^"]+)"/', (string) $tab1->getContent(), $sub1);

        $tab2 = $this->actingAs($seller)->get(route('seller.listings.create'));
        $tab2->assertOk();
        preg_match('/name="_idempotency_token"\s+value="([^"]+)"/', (string) $tab2->getContent(), $idem2);
        preg_match('/name="submission_token"\s+value="([^"]+)"/', (string) $tab2->getContent(), $sub2);

        $this->assertNotEquals($idem1[1], $idem2[1]);
        $this->assertNotEquals($sub1[1], $sub2[1]);

        $basePayload = [
            'variant_id' => $variant->variant_id,
            'title' => 'Akun Valorant Radiant Anti Spam Multi Tab',
            'description' => 'Deskripsi lengkap item digital untuk uji anti duplikasi lintas tab.',
            'price' => 125000,
            'delivery_method' => 'Kredensial Akun via Catatan Terenkripsi',
            'estimated_delivery_value' => 30,
            'estimated_delivery_unit' => 'MINUTE',
            'status' => 'ACTIVE',
        ];

        $res1 = $this->actingAs($seller)
            ->from(route('seller.listings.create'))
            ->post(route('seller.listings.store'), array_merge($basePayload, [
                '_idempotency_token' => $idem1[1],
                'submission_token' => $sub1[1],
            ]));
        $res1->assertRedirect(route('seller.listings.index'));

        $res2 = $this->actingAs($seller)
            ->from(route('seller.listings.create'))
            ->post(route('seller.listings.store'), array_merge($basePayload, [
                '_idempotency_token' => $idem2[1],
                'submission_token' => $sub2[1],
            ]));
        $res2->assertRedirect(route('seller.listings.index'));
        $res2->assertSessionHas('warning');

        $this->assertEquals(1, Listing::where('seller_id', $seller->user_id)->count());
    }

    public function test_listing_store_db_deduplication_prevents_duplicates_even_when_cache_is_cleared(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['category_id' => $category->category_id, 'is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id, 'is_active' => true]);

        $basePayload = [
            'variant_id' => $variant->variant_id,
            'title' => 'Listing Anti Duplikat Multi Instance',
            'description' => 'Pengujian deduplikasi tingkat database saat cache lokal tidak dibagi antar server.',
            'price' => 95000,
            'delivery_method' => 'Lisensi Key / Serial Token',
            'estimated_delivery_value' => 15,
            'estimated_delivery_unit' => 'MINUTE',
            'status' => 'ACTIVE',
        ];

        $res1 = $this->actingAs($seller)->post(route('seller.listings.store'), array_merge($basePayload, [
            '_idempotency_token' => (string) Str::uuid(),
            'submission_token' => (string) Str::uuid(),
        ]));
        $res1->assertRedirect(route('seller.listings.index'));

        // Simulasikan request kedua jatuh ke container/server lain tanpa shared file cache
        Cache::flush();

        $res2 = $this->actingAs($seller)->post(route('seller.listings.store'), array_merge($basePayload, [
            '_idempotency_token' => (string) Str::uuid(),
            'submission_token' => (string) Str::uuid(),
        ]));
        $res2->assertRedirect(route('seller.listings.index'));

        $this->assertEquals(1, Listing::where('seller_id', $seller->user_id)->count());
    }

    public function test_checkout_spam_with_different_tokens_and_cleared_cache_reuses_existing_waiting_payment_transaction(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $buyer = User::factory()->create(['account_status' => 'ACTIVE']);

        $category = ProductCategory::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['category_id' => $category->category_id, 'is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id, 'is_active' => true]);

        $listing = Listing::factory()->create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'price' => 80000,
            'status' => 'ACTIVE',
        ]);

        $res1 = $this->actingAs($buyer)
            ->from(route('marketplace.checkout.review', $listing))
            ->post(route('marketplace.checkout.confirm', $listing), [
                '_idempotency_token' => (string) Str::uuid(),
                'submission_token' => (string) Str::uuid(),
                'expected_price' => 80000,
            ]);

        $transaction = Transaction::where('listing_id', $listing->listing_id)->firstOrFail();
        $expectedTxUrl = route('transactions.show', $transaction);
        $res1->assertRedirect($expectedTxUrl);

        // 1. Spam checkout dengan token baru masih dalam window cache middleware -> langsung diarahkan ke transaksi pertama
        $res2 = $this->actingAs($buyer)
            ->from(route('marketplace.checkout.review', $listing))
            ->post(route('marketplace.checkout.confirm', $listing), [
                '_idempotency_token' => (string) Str::uuid(),
                'submission_token' => (string) Str::uuid(),
                'expected_price' => 80000,
            ]);
        $res2->assertRedirect($expectedTxUrl);
        $res2->assertSessionHas('warning');

        // 2. Simulasikan cache tidak dibagi antar container -> DB guard tetap mengembalikan transaksi WAITING_PAYMENT yang sama
        Cache::flush();

        $res3 = $this->actingAs($buyer)
            ->from(route('marketplace.checkout.review', $listing))
            ->post(route('marketplace.checkout.confirm', $listing), [
                '_idempotency_token' => (string) Str::uuid(),
                'submission_token' => (string) Str::uuid(),
                'expected_price' => 80000,
            ]);
        $res3->assertRedirect($expectedTxUrl);

        $this->assertEquals(1, Transaction::where('listing_id', $listing->listing_id)->count());
        $this->assertEquals(1, Agreement::where('buyer_id', $buyer->user_id)->count());
        $this->assertEquals(1, Conversation::count());
    }

    public function test_listing_validation_failure_releases_dual_key_locks_for_immediate_retry(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['category_id' => $category->category_id, 'is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id, 'is_active' => true]);

        $formToken = (string) Str::uuid();
        $submissionToken = (string) Str::uuid();

        $invalidPayload = [
            '_idempotency_token' => $formToken,
            'submission_token' => $submissionToken,
            'variant_id' => $variant->variant_id,
            'title' => 'Listing Uji Retry Validasi',
            'description' => 'Deskripsi lengkap uji retry setelah validasi harga gagal.',
            'price' => 1000, // di bawah minimum Rp 5.000
            'delivery_method' => 'Transfer Akun',
            'estimated_delivery_value' => 30,
            'estimated_delivery_unit' => 'MINUTE',
            'status' => 'ACTIVE',
        ];

        $resInvalid = $this->actingAs($seller)->post(route('seller.listings.store'), $invalidPayload);
        $resInvalid->assertSessionHasErrors(['price']);
        $this->assertEquals(0, Listing::where('seller_id', $seller->user_id)->count());

        $validPayload = array_merge($invalidPayload, ['price' => 50000]);
        $resValid = $this->actingAs($seller)->post(route('seller.listings.store'), $validPayload);
        $resValid->assertRedirect(route('seller.listings.index'));
        $resValid->assertSessionMissing('warning');

        $this->assertEquals(1, Listing::where('seller_id', $seller->user_id)->count());
    }

    public function test_payout_account_duplicate_submission_with_cleared_cache_creates_only_one_record(): void
    {
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);

        $payload = [
            'destination_type' => 'BANK',
            'destination_provider' => 'BCA',
            'destination_number' => '1234567890',
            'destination_holder' => 'Seller Anti Duplikat',
            'is_active' => '1',
        ];

        $res1 = $this->actingAs($seller)->post(route('seller.payout-accounts.store'), array_merge($payload, [
            '_idempotency_token' => (string) Str::uuid(),
        ]));
        $res1->assertRedirect(route('seller.payout-accounts.index'));

        Cache::flush();

        $res2 = $this->actingAs($seller)->post(route('seller.payout-accounts.store'), array_merge($payload, [
            '_idempotency_token' => (string) Str::uuid(),
        ]));
        $res2->assertRedirect(route('seller.payout-accounts.index'));

        $this->assertEquals(1, SellerPayoutAccount::where('seller_id', $seller->user_id)->count());
    }

    public function test_middleware_allows_immediate_relogin_after_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'relogin_tester@markettrust.local',
            'password_hash' => bcrypt('Password123!'),
            'account_status' => 'ACTIVE',
        ]);

        $login1 = $this->post(route('login'), [
            'login' => 'relogin_tester@markettrust.local',
            'password' => 'Password123!',
        ]);
        $login1->assertRedirect();
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect();
        $this->assertGuest();

        $login2 = $this->post(route('login'), [
            'login' => 'relogin_tester@markettrust.local',
            'password' => 'Password123!',
        ]);
        $login2->assertRedirect();
        $login2->assertSessionMissing('warning');
        $this->assertAuthenticatedAs($user);
    }
}
