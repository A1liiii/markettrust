<?php

namespace Tests\Feature\MarketTrust;

use App\Contracts\Services\NotificationServiceInterface;
use App\Enums\AgreementStatus;
use App\Enums\FeeType;
use App\Enums\NotificationEventType;
use App\Enums\TransactionSourceType;
use App\Enums\TransactionStatus;
use App\Mail\TransactionalNotificationMail;
use App\Models\Agreement;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationEmailTest extends TestCase
{
    use RefreshDatabase;

    protected NotificationServiceInterface $notificationService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->notificationService = app(NotificationServiceInterface::class);
    }

    /**
     * Helper untuk membuat varian produk digital.
     */
    protected function createVariant(): ProductVariant
    {
        $category = ProductCategory::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->category_id]);

        return ProductVariant::factory()->create(['product_id' => $product->product_id, 'is_active' => true]);
    }

    public function test_notification_dispatches_event_and_sends_email_to_recipient(): void
    {
        Mail::fake();

        $seller = User::factory()->create([
            'email' => 'seller@example.com',
            'username' => 'seller_trust',
        ]);
        $buyer = User::factory()->create([
            'email' => 'buyer@example.com',
            'username' => 'buyer_trust',
        ]);
        $variant = $this->createVariant();

        $agreement = Agreement::create([
            'created_by' => $seller->user_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'item_title' => 'Akun Valorant Radiant Full Skin',
            'item_description' => 'Email first hand, no cheat',
            'quantity' => 1,
            'base_price' => 500000,
            'fee_type' => FeeType::EXCLUDE->value,
            'fee_amount' => 15000,
            'buyer_total' => 515000,
            'seller_net' => 500000,
            'delivery_method' => 'Direct Message',
            'delivery_within_minutes' => 60,
            'status' => AgreementStatus::FINALIZED->value,
            'finalized_at' => now(),
        ]);

        $transaction = Transaction::create([
            'agreement_id' => $agreement->agreement_id,
            'source_type' => TransactionSourceType::MARKETPLACE->value,
            'status' => TransactionStatus::WAITING_PAYMENT->value,
            'payment_due_at' => now()->addHour(),
        ]);

        $this->notificationService->notifyPaymentSuccess(
            $seller->user_id,
            $transaction->transaction_id,
            $agreement->item_title
        );

        Mail::assertSent(TransactionalNotificationMail::class, function (TransactionalNotificationMail $mail) use ($seller, $transaction) {
            $envelope = $mail->envelope();

            return $mail->hasTo($seller->email)
                && str_contains($envelope->subject, 'Pembayaran Berhasil')
                && str_contains($envelope->subject, (string) $transaction->transaction_id)
                && $mail->notification->user_id === $seller->user_id;
        });
    }

    public function test_deduplicated_notification_does_not_send_duplicate_email(): void
    {
        Mail::fake();

        $seller = User::factory()->create([
            'email' => 'recipient@example.com',
        ]);
        $buyer = User::factory()->create();
        $variant = $this->createVariant();

        $agreement = Agreement::create([
            'created_by' => $seller->user_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'item_title' => 'Digital Assets Package',
            'item_description' => 'Paket aset digital lengkap',
            'quantity' => 1,
            'base_price' => 100000,
            'fee_type' => FeeType::INCLUDE->value,
            'fee_amount' => 5000,
            'buyer_total' => 100000,
            'seller_net' => 95000,
            'delivery_method' => 'Direct Message',
            'delivery_within_minutes' => 30,
            'status' => AgreementStatus::FINALIZED->value,
            'finalized_at' => now(),
        ]);

        $transaction = Transaction::create([
            'agreement_id' => $agreement->agreement_id,
            'source_type' => TransactionSourceType::MARKETPLACE->value,
            'status' => TransactionStatus::PAID->value,
            'payment_due_at' => now()->addHour(),
        ]);

        // Panggilan pertama: terkirim
        $this->notificationService->notify(
            $seller->user_id,
            $transaction->transaction_id,
            NotificationEventType::SELLER_DELIVERY_WARNING,
            'Segera serahkan pesanan',
            null,
            true
        );

        // Panggilan kedua identik (idempotent / deduplication check): tidak boleh membuat notifikasi baru ataupun email baru
        $this->notificationService->notify(
            $seller->user_id,
            $transaction->transaction_id,
            NotificationEventType::SELLER_DELIVERY_WARNING,
            'Segera serahkan pesanan',
            null,
            true
        );

        Mail::assertSent(TransactionalNotificationMail::class, 1);
    }

    public function test_email_view_renders_correctly(): void
    {
        $user = User::factory()->create([
            'email' => 'buyer@example.com',
            'username' => 'buyer_pro',
        ]);

        $notification = Notification::create([
            'user_id' => $user->user_id,
            'transaction_id' => null,
            'event_type' => NotificationEventType::PAYMENT_SUCCESS->value,
            'message' => 'Pembayaran pesanan #1234 berhasil diverifikasi.',
            'created_at' => now(),
        ]);

        $mailable = new TransactionalNotificationMail(
            notification: $notification,
            actionUrl: 'http://localhost:8000/transactions/1234',
            actionText: 'Lihat Detail Transaksi',
            itemTitle: 'Voucher Game 1000 Diamond',
            amountFormatted: 'Rp 250.000'
        );

        $html = $mailable->render();

        $this->assertStringContainsString('MarketTrust', $html);
        $this->assertStringContainsString('Pembayaran Berhasil', $html);
        $this->assertStringContainsString('buyer_pro', $html);
        $this->assertStringContainsString('Voucher Game 1000 Diamond', $html);
        $this->assertStringContainsString('Rp 250.000', $html);
        $this->assertStringContainsString('http://localhost:8000/transactions/1234', $html);
        $this->assertStringContainsString('Escrow Protected', $html);
    }

    public function test_non_deliverable_test_domains_are_skipped_to_prevent_smtp_bounces(): void
    {
        Mail::fake();

        $fakeDomainEmails = [
            'adm_rio_123@markettrust.test',
            'cy_settle_admin@markettrust.local',
            'bot@demo.invalid',
            'local@localhost',
        ];

        foreach ($fakeDomainEmails as $index => $email) {
            $dummyUser = User::factory()->create([
                'email' => $email,
                'username' => 'dummy_mail_'.$index,
            ]);

            $this->notificationService->notify(
                $dummyUser->user_id,
                null,
                NotificationEventType::PAYOUT_READY,
                'Notifikasi uji ke domain non-routable '.$index,
                null,
                true
            );
        }

        Mail::assertNothingSent();

        // Pada konfigurasi smtp (live), domain RFC 2606 example.com juga dilewati
        config()->set('mail.default', 'smtp');

        $exampleUser = User::factory()->create([
            'email' => 'dummy@example.com',
            'username' => 'dummy_example_smtp',
        ]);

        $this->notificationService->notify(
            $exampleUser->user_id,
            null,
            NotificationEventType::PAYOUT_READY,
            'Notifikasi uji ke example.com saat smtp aktif',
            null,
            true
        );

        Mail::assertNothingSent();

        // Email domain nyata tetap terkirim saat smtp aktif
        $realUser = User::factory()->create([
            'email' => 'pembeli@markettrust.store',
            'username' => 'pembeli_asli',
        ]);

        $this->notificationService->notify(
            $realUser->user_id,
            null,
            NotificationEventType::PAYOUT_READY,
            'Notifikasi ke email valid',
            null,
            true
        );

        Mail::assertSent(TransactionalNotificationMail::class, function (TransactionalNotificationMail $mail) use ($realUser): bool {
            return $mail->hasTo($realUser->email);
        });
    }
}
