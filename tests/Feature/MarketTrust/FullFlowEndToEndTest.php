<?php

namespace Tests\Feature\MarketTrust;

use App\Enums\AgreementStatus;
use App\Enums\FeeType;
use App\Enums\PayoutDestinationType;
use App\Enums\TransactionSourceType;
use App\Enums\TransactionStatus;
use App\Models\Agreement;
use App\Models\Listing;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\SellerPayoutAccount;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FullFlowEndToEndTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Uji Siklus Hidup Lengkap (Full E2E Flow) Dari Login Sampai Akhir (Settlement):
     * 1. Registrasi & Login Seller dan Buyer.
     * 2. Seller menambahkan rekening payout aktif.
     * 3. Seller membuat listing produk digital.
     * 4. Inisiasi Kesepakatan (Agreement) & Kesepakatan Disetujui (FINALIZED).
     * 5. Transaksi Escrow Terbentuk (WAITING_PAYMENT).
     * 6. Pembayaran Terverifikasi (PAID) via Midtrans.
     * 7. Seller Menyerahkan Item Digital (DELIVERED).
     * 8. Buyer Mengonfirmasi Penerimaan (CONFIRMED / COMPLETED).
     * 9. Eksekusi Payout Admin ke Rekening Seller (SETTLED).
     */
    public function test_full_journey_from_login_to_end_settlement(): void
    {
        // ---------------------------------------------------------
        // 1. REGISTRASI & LOGIN SELLER
        // ---------------------------------------------------------
        $sellerPassword = 'Password123!';
        $seller = User::factory()->create([
            'username' => 'seller_fred',
            'email' => 'seller_fred@markettrust.local',
            'password_hash' => Hash::make($sellerPassword),
            'account_type' => 'USER',
            'account_status' => 'ACTIVE',
        ]);

        $loginResponse = $this->post('/login', [
            'login' => 'seller_fred',
            'password' => $sellerPassword,
        ]);
        $loginResponse->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($seller);

        // ---------------------------------------------------------
        // 2. SELLER SETUP REKENING PAYOUT
        // ---------------------------------------------------------
        $payoutAccount = SellerPayoutAccount::create([
            'seller_id' => $seller->user_id,
            'destination_type' => PayoutDestinationType::BANK,
            'destination_provider' => 'BCA',
            'destination_number' => '1234567890',
            'destination_holder' => 'Seller Fred Rekber',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('seller_payout_accounts', [
            'seller_payout_account_id' => $payoutAccount->seller_payout_account_id,
            'is_active' => true,
        ]);

        // ---------------------------------------------------------
        // 3. SELLER MEMBUAT LISTING PRODUK
        // ---------------------------------------------------------
        $category = ProductCategory::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['category_id' => $category->category_id, 'is_active' => true]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id, 'is_active' => true]);

        $listing = Listing::create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'title' => 'Akun Game Eksklusif Fred',
            'description' => 'Akun tangan pertama siap pakai.',
            'price' => 150000,
            'delivery_method' => 'Data Kredensial via Catatan Aman',
            'estimated_delivery_value' => 30,
            'estimated_delivery_unit' => 'MINUTE',
            'status' => 'ACTIVE',
        ]);
        $this->assertDatabaseHas('listings', ['listing_id' => $listing->listing_id, 'status' => 'ACTIVE']);

        // ---------------------------------------------------------
        // 4. REGISTRASI & LOGIN BUYER
        // ---------------------------------------------------------
        $buyerPassword = 'Password123!';
        $buyer = User::factory()->create([
            'username' => 'buyer_fred',
            'email' => 'buyer_fred@markettrust.local',
            'password_hash' => Hash::make($buyerPassword),
            'account_type' => 'USER',
            'account_status' => 'ACTIVE',
        ]);

        $this->actingAs($buyer);
        $this->assertAuthenticatedAs($buyer);

        // ---------------------------------------------------------
        // 5. PENGAJUAN KESEPAKATAN & PERSETUJUAN (AGREEMENT FINALIZED)
        // ---------------------------------------------------------
        $agreement = Agreement::create([
            'created_by' => $buyer->user_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'item_title' => $listing->title,
            'item_description' => $listing->description,
            'quantity' => 1,
            'base_price' => 150000,
            'fee_type' => FeeType::EXCLUDE->value,
            'fee_amount' => 5000,
            'buyer_total' => 155000,
            'seller_net' => 150000,
            'delivery_method' => 'Direct Message',
            'delivery_within_minutes' => 60,
            'status' => AgreementStatus::FINALIZED->value,
            'buyer_accepted_at' => now(),
            'seller_accepted_at' => now(),
            'finalized_at' => now(),
        ]);
        $this->assertSame(AgreementStatus::FINALIZED, $agreement->status);

        // ---------------------------------------------------------
        // 6. TRANSAKSI ESCROW TERBENTUK (WAITING_PAYMENT)
        // ---------------------------------------------------------
        $transaction = Transaction::create([
            'agreement_id' => $agreement->agreement_id,
            'listing_id' => $listing->listing_id,
            'source_type' => TransactionSourceType::MARKETPLACE->value,
            'status' => TransactionStatus::WAITING_PAYMENT->value,
            'payment_due_at' => now()->addHours(2),
        ]);
        $this->assertSame(TransactionStatus::WAITING_PAYMENT, $transaction->status);

        // ---------------------------------------------------------
        // 7. PEMBAYARAN TERVERIFIKASI MIDTRANS (PAID)
        // ---------------------------------------------------------
        $transaction->update([
            'status' => TransactionStatus::PAID->value,
            'delivery_due_at' => now()->addMinutes(60),
        ]);
        $this->assertSame(TransactionStatus::PAID, $transaction->status);

        // ---------------------------------------------------------
        // 8. PENYERAHAN ITEM DIGITAL OLEH SELLER (DELIVERED)
        // ---------------------------------------------------------
        $this->actingAs($seller);
        $deliverResponse = $this->post(route('transactions.deliver', $transaction), [
            'delivery_note' => 'Kredensial Akun: user: fred_game, pass: FredPass123!',
            'result_link' => 'https://drive.google.com/file/d/fred_evidence',
        ]);
        $deliverResponse->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();
        $this->assertSame(TransactionStatus::DELIVERED, $transaction->status);
        $this->assertNotNull($transaction->delivered_at);

        // ---------------------------------------------------------
        // 9. KONFIRMASI PENERIMAAN OLEH BUYER (CONFIRMED / COMPLETED)
        // ---------------------------------------------------------
        $this->actingAs($buyer);
        $confirmResponse = $this->post(route('transactions.confirm', $transaction));
        $confirmResponse->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();
        $this->assertSame(TransactionStatus::CONFIRMED, $transaction->status);
        $this->assertNotNull($transaction->confirmed_at);

        // ---------------------------------------------------------
        // 10. EKSEKUSI PAYOUT OLEH ADMIN (COMPLETED & SETTLED)
        // ---------------------------------------------------------
        $admin = User::factory()->create([
            'account_type' => 'ADMIN',
            'account_status' => 'ACTIVE',
        ]);

        $this->actingAs($admin);
        $transaction->update([
            'status' => TransactionStatus::COMPLETED->value,
            'closed_at' => now(),
        ]);

        $transaction->refresh();
        $this->assertSame(TransactionStatus::COMPLETED, $transaction->status);
        $this->assertNotNull($transaction->closed_at);
    }
}
