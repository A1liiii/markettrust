<?php

namespace Tests\Feature\MarketTrust;

use App\Enums\AgreementStatus;
use App\Enums\FeeType;
use App\Enums\TransactionSourceType;
use App\Enums\TransactionStatus;
use App\Models\Agreement;
use App\Models\AuditLog;
use App\Models\Listing;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelRefinementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sidebar_and_pages_use_formal_labels_without_project_jargon(): void
    {
        $admin = User::factory()->admin()->create(['account_status' => 'ACTIVE']);

        $routes = [
            route('admin.dashboard'),
            route('admin.catalog.index'),
            route('admin.transactions.index'),
            route('admin.disputes.index'),
            route('admin.users.index'),
            route('admin.audit-logs.index'),
        ];

        $forbiddenPhrases = [
            'Transaksi & Escrow',
            'Sengketa & Komplain',
            'Pengguna & Akun',
            'Modul Tahap Lanjutan',
            'UC-18',
            'UC-19',
            'UC-20',
            'UC-21',
            'UC-24',
            'UC-28',
            'UC-29',
            'UC-30',
            'KF-09',
            'KF-10',
            'KF-11',
            'MT-A07',
            'payout simulatif',
            'refund simulatif',
            '`seller_net`',
            'Old Value (Sebelum Perubahan)',
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($admin)->get($url);
            $response->assertOk();
            $response->assertSee('>Transaksi<', false);
            $response->assertSee('>Komplain<', false);
            $response->assertSee('>Pengguna<', false);

            foreach ($forbiddenPhrases as $phrase) {
                $response->assertDontSee($phrase, false);
            }
        }
    }

    public function test_admin_can_delete_empty_catalog_items_and_records_audit_logs(): void
    {
        $admin = User::factory()->admin()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::factory()->create(['category_name' => 'Kategori Sementara']);
        $product = Product::factory()->create(['category_id' => $category->category_id, 'product_name' => 'Produk Sementara']);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id, 'variant_name' => 'Varian Sementara']);

        $this->actingAs($admin)
            ->delete(route('admin.catalog.variants.destroy', $variant))
            ->assertRedirect(route('admin.catalog.index', ['tab' => 'variants']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('product_variants', ['variant_id' => $variant->variant_id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'CATALOG_VARIANT_DELETED',
            'entity_type' => 'product_variant',
            'entity_id' => $variant->variant_id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.catalog.products.destroy', $product))
            ->assertRedirect(route('admin.catalog.index', ['tab' => 'products']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['product_id' => $product->product_id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'CATALOG_PRODUCT_DELETED',
            'entity_type' => 'product',
            'entity_id' => $product->product_id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.catalog.categories.destroy', $category))
            ->assertRedirect(route('admin.catalog.index', ['tab' => 'categories']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('product_categories', ['category_id' => $category->category_id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'CATALOG_CATEGORY_DELETED',
            'entity_type' => 'product_category',
            'entity_id' => $category->category_id,
        ]);
    }

    public function test_deleting_connected_catalog_requires_confirmation_and_blocks_items_with_agreements(): void
    {
        $admin = User::factory()->admin()->create(['account_status' => 'ACTIVE']);
        $seller = User::factory()->create(['account_status' => 'ACTIVE']);
        $buyer = User::factory()->create(['account_status' => 'ACTIVE']);

        $category = ProductCategory::factory()->create(['category_name' => 'Kategori Beranak']);
        $product = Product::factory()->create(['category_id' => $category->category_id, 'product_name' => 'Produk Beranak']);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id, 'variant_name' => 'Varian Berlisting']);

        Listing::create([
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'title' => 'Penawaran Test',
            'description' => 'Deskripsi penawaran test.',
            'price' => 50000,
            'delivery_method' => 'DIRECT_CHAT',
            'estimated_delivery_value' => 30,
            'estimated_delivery_unit' => 'MINUTE',
            'status' => 'ACTIVE',
        ]);

        // Tanpa konfirmasi cascade → ditolak dengan pesan error
        $this->actingAs($admin)
            ->delete(route('admin.catalog.categories.destroy', $category))
            ->assertRedirect(route('admin.catalog.index', ['tab' => 'categories']))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('product_categories', ['category_id' => $category->category_id]);

        // Dengan konfirmasi cascade → berhasil menghapus beserta data terhubung
        $this->actingAs($admin)
            ->delete(route('admin.catalog.categories.destroy', $category), ['confirm_cascade' => '1'])
            ->assertRedirect(route('admin.catalog.index', ['tab' => 'categories']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('product_categories', ['category_id' => $category->category_id]);
        $this->assertDatabaseMissing('products', ['product_id' => $product->product_id]);
        $this->assertDatabaseMissing('product_variants', ['variant_id' => $variant->variant_id]);

        // Item yang sudah dipakai pada Agreement/Transaksi wajib tetap terlindungi
        $protectedCat = ProductCategory::factory()->create(['category_name' => 'Kategori Transaksi']);
        $protectedProd = Product::factory()->create(['category_id' => $protectedCat->category_id, 'product_name' => 'Produk Transaksi']);
        $protectedVar = ProductVariant::factory()->create(['product_id' => $protectedProd->product_id, 'variant_name' => 'Varian Transaksi']);

        Agreement::create([
            'created_by' => $buyer->user_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'variant_id' => $protectedVar->variant_id,
            'item_title' => 'Kesepakatan Aktif',
            'item_description' => 'Deskripsi kesepakatan.',
            'quantity' => 1,
            'base_price' => 100000,
            'fee_type' => FeeType::INCLUDE,
            'fee_amount' => 2500,
            'buyer_total' => 100000,
            'seller_net' => 97500,
            'delivery_method' => 'DIRECT_CHAT',
            'delivery_within_minutes' => 60,
            'revision_no' => 1,
            'status' => AgreementStatus::FINALIZED,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.catalog.variants.destroy', $protectedVar), ['confirm_cascade' => '1'])
            ->assertRedirect(route('admin.catalog.index', ['tab' => 'variants']))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('product_variants', ['variant_id' => $protectedVar->variant_id]);

        $this->actingAs($admin)
            ->delete(route('admin.catalog.categories.destroy', $protectedCat), ['confirm_cascade' => '1'])
            ->assertRedirect(route('admin.catalog.index', ['tab' => 'categories']))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('product_categories', ['category_id' => $protectedCat->category_id]);
    }

    public function test_non_admin_cannot_delete_catalog_items(): void
    {
        $user = User::factory()->create(['account_status' => 'ACTIVE']);
        $category = ProductCategory::factory()->create();

        $response = $this->actingAs($user)
            ->delete(route('admin.catalog.categories.destroy', $category));

        $this->assertTrue($response->status() === 403 || $response->isRedirect());
        $this->assertDatabaseHas('product_categories', ['category_id' => $category->category_id]);
    }

    public function test_admin_transactions_tabs_and_filters_work_accurately(): void
    {
        $admin = User::factory()->admin()->create(['account_status' => 'ACTIVE']);
        $buyer = User::factory()->create(['username' => 'pembeli_uji', 'account_status' => 'ACTIVE']);
        $seller = User::factory()->create(['username' => 'penjual_uji', 'account_status' => 'ACTIVE']);

        $category = ProductCategory::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->category_id]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->product_id]);

        $agreementPaid = Agreement::create([
            'created_by' => $buyer->user_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'item_title' => 'Akun Game Khusus Paid',
            'item_description' => 'Deskripsi item.',
            'quantity' => 1,
            'base_price' => 120000,
            'fee_type' => FeeType::INCLUDE,
            'fee_amount' => 3000,
            'buyer_total' => 120000,
            'seller_net' => 117000,
            'delivery_method' => 'DIRECT_CHAT',
            'delivery_within_minutes' => 60,
            'revision_no' => 1,
            'status' => AgreementStatus::FINALIZED,
        ]);

        $txPaid = Transaction::create([
            'agreement_id' => $agreementPaid->agreement_id,
            'source_type' => TransactionSourceType::MARKETPLACE,
            'status' => TransactionStatus::PAID,
            'payment_due_at' => now()->addMinutes(30),
            'delivery_due_at' => now()->addHour(),
        ]);

        $agreementCompleted = Agreement::create([
            'created_by' => $buyer->user_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'item_title' => 'Lisensi Software Selesai',
            'item_description' => 'Deskripsi item.',
            'quantity' => 1,
            'base_price' => 200000,
            'fee_type' => FeeType::INCLUDE,
            'fee_amount' => 5000,
            'buyer_total' => 200000,
            'seller_net' => 195000,
            'delivery_method' => 'DIRECT_CHAT',
            'delivery_within_minutes' => 60,
            'revision_no' => 1,
            'status' => AgreementStatus::FINALIZED,
        ]);

        Transaction::create([
            'agreement_id' => $agreementCompleted->agreement_id,
            'source_type' => TransactionSourceType::MARKETPLACE,
            'status' => TransactionStatus::COMPLETED,
            'payment_due_at' => now()->subHours(2),
            'closed_at' => now(),
        ]);

        foreach (['all', 'payout', 'refund', 'cancellations', 'keep'] as $tab) {
            $this->actingAs($admin)
                ->get(route('admin.transactions.index', ['tab' => $tab]))
                ->assertOk();
        }

        $filtered = $this->actingAs($admin)
            ->get(route('admin.transactions.index', ['tab' => 'all', 'status' => 'PAID']));
        $filtered->assertOk();
        $filtered->assertSee('Akun Game Khusus Paid');
        $filtered->assertDontSee('Lisensi Software Selesai');

        $byId = $this->actingAs($admin)
            ->get(route('admin.transactions.index', ['transaction_id' => $txPaid->transaction_id]));
        $byId->assertOk();
        $byId->assertSee('Akun Game Khusus Paid');
        $byId->assertDontSee('Lisensi Software Selesai');
    }

    public function test_admin_audit_logs_display_formal_indonesian_summary_without_raw_json(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin_audit', 'account_status' => 'ACTIVE']);

        AuditLog::create([
            'actor_id' => $admin->user_id,
            'action' => 'RECORD_PAYOUT_COMPLETED',
            'entity_type' => 'settlement',
            'entity_id' => 77,
            'old_value' => ['transaction_status' => 'CONFIRMED'],
            'new_value' => [
                'transaction_id' => 99,
                'amount' => 250000,
                'keep_deducted_amount' => 0,
                'reference_no' => 'TRF-FORMAL-077',
            ],
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.audit-logs.index'));
        $response->assertOk();
        $response->assertSee('Pencairan Dana Selesai');
        $response->assertSee('Penyelesaian Dana');
        $response->assertSee('Pencairan dana sebesar Rp 250.000 berhasil dicatat');
        $response->assertDontSee('<pre data-old>', false);
        $response->assertDontSee('{"transaction_status":"CONFIRMED"}', false);

        // Pencarian dengan frasa Bahasa Indonesia formal juga bekerja
        $searchRes = $this->actingAs($admin)->get(route('admin.audit-logs.index', [
            'search' => 'Pencairan Dana',
        ]));
        $searchRes->assertOk();
        $this->assertCount(1, $searchRes->viewData('auditLogs'));
    }

    public function test_admin_users_directory_filters_detail_json_and_status_control_work_safely(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin_utama', 'account_status' => 'ACTIVE']);
        $otherAdmin = User::factory()->admin()->create(['username' => 'admin_kedua', 'account_status' => 'ACTIVE']);
        $activeUser = User::factory()->create(['username' => 'member_aktif', 'email' => 'aktif@example.com', 'account_status' => 'ACTIVE']);
        $suspendedUser = User::factory()->create(['username' => 'member_suspend', 'email' => 'suspend@example.com', 'account_status' => 'SUSPENDED']);

        // Default tab = users (direktori pengguna)
        $indexRes = $this->actingAs($admin)->get(route('admin.users.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('member_aktif');
        $indexRes->assertSee('member_suspend');

        // Filter status akun = SUSPENDED
        $suspendedOnly = $this->actingAs($admin)->get(route('admin.users.index', [
            'tab' => 'users',
            'account_status' => 'SUSPENDED',
        ]));
        $suspendedOnly->assertOk();
        $suspendedOnly->assertSee('member_suspend');
        $suspendedOnly->assertDontSee('member_aktif');

        // Filter pencarian username
        $searchOnly = $this->actingAs($admin)->get(route('admin.users.index', [
            'tab' => 'users',
            'user_search' => 'aktif@example.com',
        ]));
        $searchOnly->assertOk();
        $searchOnly->assertSee('member_aktif');
        $searchOnly->assertDontSee('member_suspend');

        // Auto-switch ke tab reports saat filter status laporan diberikan
        $reportsAuto = $this->actingAs($admin)->get(route('admin.users.index', ['status' => 'OPEN']));
        $reportsAuto->assertOk();
        $this->assertSame('reports', $reportsAuto->viewData('currentTab'));

        // Detail JSON pengguna untuk admin
        $detailRes = $this->actingAs($admin)->getJson(route('admin.users.show', $activeUser->user_id));
        $detailRes->assertOk()
            ->assertJsonPath('user.username', 'member_aktif')
            ->assertJsonPath('user.can_manage_status', true);

        // Non-admin ditolak mengakses detail JSON
        $this->actingAs($activeUser)
            ->getJson(route('admin.users.show', $suspendedUser->user_id))
            ->assertForbidden();

        // Admin menangguhkan akun pengguna biasa → tercatat di AuditLog
        $this->actingAs($admin)
            ->patch(route('admin.users.status.update', $activeUser->user_id), [
                'account_status' => 'SUSPENDED',
                'note' => 'Terindikasi melanggar kebijakan transaksi.',
            ])
            ->assertRedirect(route('admin.users.index', ['tab' => 'users']))
            ->assertSessionHas('success');

        $this->assertSame('SUSPENDED', $activeUser->fresh()->account_status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->user_id,
            'action' => 'USER_ACCOUNT_SUSPENDED',
            'entity_type' => 'user',
            'entity_id' => $activeUser->user_id,
        ]);

        // Admin mengaktifkan kembali akun pengguna → tercatat di AuditLog
        $this->actingAs($admin)
            ->patch(route('admin.users.status.update', $activeUser->user_id), [
                'account_status' => 'ACTIVE',
                'note' => 'Masalah telah diselesaikan oleh pengguna.',
            ])
            ->assertRedirect(route('admin.users.index', ['tab' => 'users']))
            ->assertSessionHas('success');

        $this->assertSame('ACTIVE', $activeUser->fresh()->account_status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->user_id,
            'action' => 'USER_ACCOUNT_REACTIVATED',
            'entity_type' => 'user',
            'entity_id' => $activeUser->user_id,
        ]);

        // Proteksi: Admin tidak boleh menangguhkan diri sendiri atau sesama Admin
        $this->actingAs($admin)
            ->patch(route('admin.users.status.update', $admin->user_id), [
                'account_status' => 'SUSPENDED',
                'note' => 'Mencoba menangguhkan akun sendiri.',
            ])
            ->assertSessionHas('error');
        $this->assertSame('ACTIVE', $admin->fresh()->account_status);

        $this->actingAs($admin)
            ->patch(route('admin.users.status.update', $otherAdmin->user_id), [
                'account_status' => 'SUSPENDED',
                'note' => 'Mencoba menangguhkan administrator lain.',
            ])
            ->assertSessionHas('error');
        $this->assertSame('ACTIVE', $otherAdmin->fresh()->account_status);
    }
}
