<?php

namespace Tests\Feature\MarketTrust;

use App\Enums\AgreementStatus;
use App\Enums\FeeType;
use App\Enums\TransactionStatus;
use App\Models\Agreement;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectAgreementScenarioTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Helper untuk membuat varian produk digital aktif.
     */
    protected function createVariant(): ProductVariant
    {
        $category = ProductCategory::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->category_id]);

        return ProductVariant::factory()->create(['product_id' => $product->product_id]);
    }

    /**
     * Uji endpoint live search pengguna untuk pop-up buat kesepakatan:
     * - Mengecualikan akun sendiri
     * - Hanya menampilkan akun aktif
     * - Mencocokkan berdasarkan username atau email
     */
    public function test_user_search_endpoint_returns_matching_active_users_excluding_self(): void
    {
        $me = User::factory()->create(['username' => 'buyer_me', 'email' => 'me@markettrust.test']);
        $target1 = User::factory()->create(['username' => 'seller_pro', 'email' => 'pro@markettrust.test', 'account_status' => 'ACTIVE']);
        $target2 = User::factory()->create(['username' => 'seller_gamer', 'email' => 'gamer@markettrust.test', 'account_status' => 'ACTIVE']);
        $inactive = User::factory()->create(['username' => 'seller_banned', 'email' => 'banned@markettrust.test', 'account_status' => 'SUSPENDED']);

        $response = $this->actingAs($me)->getJson(route('users.search', ['q' => 'seller']));

        $response->assertOk();
        $response->assertJsonStructure(['users' => [['user_id', 'username', 'email']]]);

        $users = $response->json('users');
        $this->assertCount(2, $users);

        $usernames = array_column($users, 'username');
        $this->assertContains('seller_pro', $usernames);
        $this->assertContains('seller_gamer', $usernames);
        $this->assertNotContains('buyer_me', $usernames);
        $this->assertNotContains('seller_banned', $usernames);
    }

    /**
     * Uji alur pembuatan kesepakatan langsung dari pop-up menu transaksi:
     * - Membentuk / menghubungkan percakapan DM antar kedua user
     * - Membentuk record Agreement berstatus DRAFT (Rev #1)
     * - Menghitung biaya platform secara presisi
     * - Mengarahkan ke halaman percakapan terkait
     */
    public function test_propose_direct_agreement_from_transactions_popup(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $variant = $this->createVariant();

        $response = $this->actingAs($buyer)->post(route('agreements.direct.store'), [
            'target_user_id' => $seller->user_id,
            'role' => 'BUYER',
            'variant_id' => $variant->variant_id,
            'item_title' => 'Akun Game Mobile Direct Agreement',
            'item_description' => 'Penyerahan data akun lengkap dan garansi 30 hari',
            'quantity' => 1,
            'base_price' => 150000,
            'fee_type' => 'EXCLUDE',
            'delivery_method' => 'DIRECT_CHAT',
            'delivery_within_minutes' => 60,
            'agreement_note' => 'Langsung serahkan via chat transaksi.',
        ]);

        $this->assertDatabaseHas('agreements', [
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'item_title' => 'Akun Game Mobile Direct Agreement',
            'base_price' => 150000,
            'fee_type' => FeeType::EXCLUDE->value,
            'revision_no' => 1,
            'status' => AgreementStatus::DRAFT->value,
        ]);

        $agreement = Agreement::where('buyer_id', $buyer->user_id)->latest('agreement_id')->firstOrFail();
        $this->assertNotNull($agreement->buyer_accepted_at);
        $this->assertNull($agreement->seller_accepted_at);

        // Percakapan DM terbentuk dan menghubungkan agreement
        $conversation = Conversation::where('agreement_id', $agreement->agreement_id)->first();
        $this->assertNotNull($conversation);

        $response->assertRedirect(route('conversations.show', $conversation));
    }

    /**
     * Uji alur lengkap ketika pihak lawan menyetujui kesepakatan:
     * - Status kesepakatan berubah menjadi FINALIZED
     * - Transaksi terbentuk dengan status WAITING_PAYMENT
     * - Dialihkan ke rincian transaksi
     */
    public function test_opponent_accepts_direct_agreement_creates_transaction(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $variant = $this->createVariant();

        // 1. Buyer membuat kesepakatan
        $this->actingAs($buyer)->post(route('agreements.direct.store'), [
            'target_user_id' => $seller->user_id,
            'role' => 'BUYER',
            'variant_id' => $variant->variant_id,
            'item_title' => 'Item Direct Agreement Final',
            'item_description' => 'Item serah terima langsung',
            'quantity' => 1,
            'base_price' => 200000,
            'fee_type' => 'EXCLUDE',
            'delivery_method' => 'DIRECT_CHAT',
            'delivery_within_minutes' => 30,
        ]);

        $agreement = Agreement::where('buyer_id', $buyer->user_id)->latest('agreement_id')->firstOrFail();
        $conversation = Conversation::where('agreement_id', $agreement->agreement_id)->firstOrFail();

        // 2. Seller menyetujui usulan (Rev #1)
        $acceptResponse = $this->actingAs($seller)->post(route('conversations.agreement.accept', $conversation), [
            'revision_no' => 1,
        ]);

        $agreement->refresh();
        $this->assertSame(AgreementStatus::FINALIZED->value, $agreement->status->value ?? (string) $agreement->status);
        $this->assertNotNull($agreement->finalized_at);

        $transaction = Transaction::where('agreement_id', $agreement->agreement_id)->firstOrFail();
        $this->assertSame(TransactionStatus::WAITING_PAYMENT->value, $transaction->status->value ?? (string) $transaction->status);

        $acceptResponse->assertRedirect(route('transactions.show', $transaction));
    }

    /**
     * Uji alur ketika pihak lawan menolak kesepakatan dengan alasan:
     * - Status kesepakatan berubah menjadi REJECTED
     * - Alasan penolakan tersimpan di database
     * - Tidak ada transaksi yang terbentuk
     */
    public function test_opponent_rejects_direct_agreement_with_reason(): void
    {
        $buyer = User::factory()->create();
        $seller = User::factory()->create();
        $variant = $this->createVariant();

        // 1. Buyer membuat kesepakatan
        $this->actingAs($buyer)->post(route('agreements.direct.store'), [
            'target_user_id' => $seller->user_id,
            'role' => 'BUYER',
            'variant_id' => $variant->variant_id,
            'item_title' => 'Item Ditawar Murah',
            'item_description' => 'Penawaran harga',
            'quantity' => 1,
            'base_price' => 50000,
            'fee_type' => 'EXCLUDE',
            'delivery_method' => 'DIRECT_CHAT',
            'delivery_within_minutes' => 60,
        ]);

        $agreement = Agreement::where('buyer_id', $buyer->user_id)->latest('agreement_id')->firstOrFail();
        $conversation = Conversation::where('agreement_id', $agreement->agreement_id)->firstOrFail();

        // 2. Seller menolak usulan kesepakatan
        $rejectResponse = $this->actingAs($seller)->post(route('conversations.agreement.reject', $conversation), [
            'rejection_reason' => 'Harga yang diajukan tidak sesuai kesepakatan sebelumnya.',
        ]);

        $agreement->refresh();
        $this->assertSame(AgreementStatus::REJECTED->value, $agreement->status->value ?? (string) $agreement->status);
        $this->assertSame('Harga yang diajukan tidak sesuai kesepakatan sebelumnya.', $agreement->rejection_reason);
        $this->assertSame($seller->user_id, $agreement->rejected_by);

        $this->assertSame(0, Transaction::where('agreement_id', $agreement->agreement_id)->count());
        $rejectResponse->assertRedirect(route('conversations.show', $conversation));
    }
}
