<?php

namespace Tests\Feature\MarketTrust;

use App\Jobs\ExportTransactionsJob;
use App\Models\Agreement;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\Settlement;
use App\Models\Transaction;
use App\Models\TransactionExport;
use App\Models\User;
use App\Services\TransactionExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use SimpleXMLElement;
use Tests\TestCase;
use ZipArchive;

class AdminTransactionExportTest extends TestCase
{
    use RefreshDatabase;

    protected function createAdmin(): User
    {
        return User::factory()->create([
            'account_type' => 'ADMIN',
            'account_status' => 'ACTIVE',
            'username' => 'admin_export',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createSampleTransaction(User $buyer, User $seller, ProductVariant $variant, array $overrides = []): Transaction
    {
        $agreement = Agreement::create([
            'created_by' => $buyer->user_id,
            'buyer_id' => $buyer->user_id,
            'seller_id' => $seller->user_id,
            'variant_id' => $variant->variant_id,
            'item_title' => $overrides['item_title'] ?? 'Akun Game Premium',
            'item_description' => 'Produk digital siap kirim',
            'quantity' => $overrides['quantity'] ?? 2,
            'base_price' => $overrides['base_price'] ?? 150000,
            'fee_type' => 'EXCLUDE',
            'fee_amount' => $overrides['fee_amount'] ?? 7500,
            'buyer_total' => $overrides['buyer_total'] ?? 157500,
            'seller_net' => $overrides['seller_net'] ?? 150000,
            'delivery_method' => 'DIRECT_CHAT',
            'delivery_within_minutes' => 60,
            'revision_no' => 1,
            'status' => 'FINALIZED',
            'buyer_accepted_at' => now(),
            'seller_accepted_at' => now(),
            'finalized_at' => now(),
        ]);

        $transaction = Transaction::create([
            'agreement_id' => $agreement->agreement_id,
            'source_type' => $overrides['source_type'] ?? 'MARKETPLACE',
            'status' => $overrides['status'] ?? 'COMPLETED',
            'payment_due_at' => now()->addHour(),
            'delivered_at' => now()->subHours(2),
            'confirmed_at' => now()->subHour(),
            'closed_at' => ($overrides['status'] ?? 'COMPLETED') === 'COMPLETED' ? now() : null,
        ]);

        if (isset($overrides['created_at'])) {
            Transaction::query()
                ->where('transaction_id', $transaction->transaction_id)
                ->update(['created_at' => $overrides['created_at']]);
            $transaction->refresh();
        }

        if ($overrides['with_payment'] ?? true) {
            Payment::create([
                'transaction_id' => $transaction->transaction_id,
                'gateway_order_id' => 'MT-ORD-'.$transaction->transaction_id,
                'payment_channel' => $overrides['payment_channel'] ?? 'bca_va',
                'amount' => $agreement->buyer_total,
                'gateway_fee_amount' => 4000,
                'status' => 'PAID',
                'paid_at' => now()->subHours(3),
            ]);
        }

        if ($overrides['with_settlement'] ?? false) {
            Settlement::create([
                'transaction_id' => $transaction->transaction_id,
                'settlement_type' => Settlement::TYPE_PAYOUT,
                'destination_type' => 'BANK',
                'destination_provider' => 'BCA',
                'destination_number' => '1234567890',
                'destination_holder' => $seller->username,
                'gross_amount' => $agreement->seller_net,
                'keep_deducted_amount' => 0,
                'amount' => $agreement->seller_net,
                'status' => Settlement::STATUS_COMPLETED,
                'reference_no' => 'TRF-EXP-'.$transaction->transaction_id,
                'completed_at' => now(),
            ]);
        }

        return $transaction;
    }

    /**
     * @return array{0: User, 1: User, 2: ProductVariant}
     */
    protected function createCatalogAndUsers(): array
    {
        $buyer = User::factory()->create([
            'username' => 'pembeli_uji',
            'email' => 'pembeli@markettrust.test',
        ]);
        $seller = User::factory()->create([
            'username' => 'penjual_uji',
            'email' => 'penjual@markettrust.test',
        ]);

        $category = ProductCategory::create([
            'category_name' => 'Voucher Digital',
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->category_id,
            'product_name' => 'Steam Wallet',
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->product_id,
            'variant_name' => 'Nominal 150K',
            'is_active' => true,
        ]);

        return [$buyer, $seller, $variant];
    }

    public function test_admin_can_queue_transaction_export_and_job_is_dispatched(): void
    {
        Queue::fake();
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->postJson(route('admin.transactions.exports.store'), [
            'format' => 'xlsx',
            'scope_mode' => 'filtered',
            'statuses' => ['COMPLETED'],
            'columns' => ['transaction_code', 'item_title', 'buyer_total'],
        ]);

        $response->assertStatus(202)
            ->assertJsonPath('export.status', TransactionExport::STATUS_QUEUED)
            ->assertJsonPath('export.format', 'xlsx')
            ->assertJsonPath('export.columns_count', 3);

        $export = TransactionExport::query()->firstOrFail();

        Queue::assertPushed(ExportTransactionsJob::class, function (ExportTransactionsJob $job) use ($export): bool {
            return $job->exportId === $export->export_id;
        });

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->user_id,
            'action' => 'TRANSACTION_EXPORT_REQUESTED',
            'entity_type' => 'transaction_export',
            'entity_id' => $export->export_id,
        ]);
    }

    public function test_export_validation_rejects_invalid_payloads(): void
    {
        Queue::fake();
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->postJson(route('admin.transactions.exports.store'), [
                'format' => 'pdf',
                'columns' => [],
                'date_from' => '2026-12-15',
                'date_to' => '2026-12-10',
                'scope_mode' => 'selected',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['format', 'columns', 'date_to', 'selected_ids']);

        $this->actingAs($admin)
            ->postJson(route('admin.transactions.exports.store'), [
                'format' => 'csv',
                'columns' => ['kolom_tidak_ada'],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['columns.0']);

        Queue::assertNothingPushed();
    }

    public function test_csv_export_job_respects_selected_columns_filters_and_prevents_formula_injection(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        [$buyer, $seller, $variant] = $this->createCatalogAndUsers();

        $matchingTx = $this->createSampleTransaction($buyer, $seller, $variant, [
            'item_title' => '=HYPERLINK("http://evil.test","Klik")',
            'status' => 'COMPLETED',
            'source_type' => 'MARKETPLACE',
            'buyer_total' => 250000,
            'payment_channel' => 'bca_va',
            'created_at' => '2026-12-10 10:00:00',
        ]);

        $this->createSampleTransaction($buyer, $seller, $variant, [
            'item_title' => 'Transaksi Forum Dibatalkan',
            'status' => 'CANCELLED',
            'source_type' => 'FORUM',
            'buyer_total' => 99000,
            'created_at' => '2026-12-10 11:00:00',
        ]);

        $this->createSampleTransaction($buyer, $seller, $variant, [
            'item_title' => 'Transaksi Bulan Lalu',
            'status' => 'COMPLETED',
            'source_type' => 'MARKETPLACE',
            'buyer_total' => 75000,
            'created_at' => '2026-11-01 09:00:00',
        ]);

        $export = TransactionExport::create([
            'requested_by' => $admin->user_id,
            'format' => TransactionExport::FORMAT_CSV,
            'status' => TransactionExport::STATUS_QUEUED,
            'filters' => [
                'scope_mode' => 'filtered',
                'selected_ids' => [],
                'statuses' => ['COMPLETED'],
                'source_type' => 'MARKETPLACE',
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-14',
                'search' => null,
            ],
            'selected_columns' => ['transaction_code', 'item_title', 'payment_channel', 'buyer_total'],
            'file_disk' => 'local',
        ]);

        (new ExportTransactionsJob($export->export_id))->handle(app(TransactionExportService::class));

        $export->refresh();
        $this->assertSame(TransactionExport::STATUS_COMPLETED, $export->status);
        $this->assertSame(1, $export->total_rows);
        $this->assertSame(1, $export->processed_rows);
        $this->assertTrue($export->hasStoredFile());

        $rawCsv = Storage::disk('local')->get((string) $export->file_path);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $rawCsv);

        $lines = preg_split('/\r\n|\r|\n/', trim(substr($rawCsv, 3)));
        $this->assertCount(2, $lines);

        $header = str_getcsv($lines[0], ',', '"', '');
        $dataRow = str_getcsv($lines[1], ',', '"', '');

        $this->assertSame(['ID Transaksi', 'Judul Item', 'Total Bayar Pembeli (Rp)', 'Kanal Pembayaran'], $header);
        $this->assertSame('#TX-'.$matchingTx->transaction_id, $dataRow[0]);
        $this->assertSame("'=HYPERLINK(\"http://evil.test\",\"Klik\")", $dataRow[1]);
        $this->assertSame('250000.00', $dataRow[2]);
        $this->assertSame('BCA Virtual Account', $dataRow[3]);

        $downloadResponse = $this->actingAs($admin)->get(route('admin.transactions.exports.download', $export));
        $downloadResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $downloadResponse->headers->get('Content-Type'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'TRANSACTION_EXPORT_COMPLETED',
            'entity_type' => 'transaction_export',
            'entity_id' => $export->export_id,
        ]);
    }

    public function test_xlsx_export_job_generates_valid_ooxml_for_manually_selected_rows(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        [$buyer, $seller, $variant] = $this->createCatalogAndUsers();

        $tx1 = $this->createSampleTransaction($buyer, $seller, $variant, [
            'item_title' => 'Item Terpilih Pertama',
            'quantity' => 3,
            'buyer_total' => 300000,
            'with_settlement' => true,
        ]);

        $this->createSampleTransaction($buyer, $seller, $variant, [
            'item_title' => 'Item Tidak Terpilih',
            'quantity' => 1,
            'buyer_total' => 50000,
        ]);

        $tx3 = $this->createSampleTransaction($buyer, $seller, $variant, [
            'item_title' => 'Item Terpilih Kedua',
            'quantity' => 1,
            'buyer_total' => 125000,
            'with_settlement' => true,
        ]);

        $export = TransactionExport::create([
            'requested_by' => $admin->user_id,
            'format' => TransactionExport::FORMAT_XLSX,
            'status' => TransactionExport::STATUS_QUEUED,
            'filters' => [
                'scope_mode' => 'selected',
                'selected_ids' => [$tx1->transaction_id, $tx3->transaction_id],
                'statuses' => [],
                'source_type' => null,
                'date_from' => null,
                'date_to' => null,
                'search' => null,
            ],
            'selected_columns' => ['transaction_code', 'catalog_category', 'item_title', 'quantity', 'buyer_total', 'settlement_reference_no'],
            'file_disk' => 'local',
        ]);

        (new ExportTransactionsJob($export->export_id))->handle(app(TransactionExportService::class));

        $export->refresh();
        $this->assertSame(TransactionExport::STATUS_COMPLETED, $export->status);
        $this->assertSame(2, $export->total_rows);
        $this->assertTrue($export->hasStoredFile());

        $binary = Storage::disk('local')->get((string) $export->file_path);
        $tempZipPath = tempnam(sys_get_temp_dir(), 'mt_xlsx_test_');
        file_put_contents($tempZipPath, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tempZipPath) === true);
        $this->assertNotFalse($zip->locateName('xl/workbook.xml'));
        $this->assertNotFalse($zip->locateName('xl/styles.xml'));
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tempZipPath);

        $this->assertIsString($sheetXml);
        $xml = new SimpleXMLElement($sheetXml);
        $rows = $xml->sheetData->row;

        // 1 header row + 2 selected data rows (urutan kolom mengikuti skema kanonis)
        $this->assertCount(3, $rows);
        $this->assertSame('ID Transaksi', (string) $rows[0]->c[0]->is->t);
        $this->assertSame('Judul Item', (string) $rows[0]->c[1]->is->t);
        $this->assertSame('Kategori Katalog', (string) $rows[0]->c[2]->is->t);
        $this->assertSame('#TX-'.$tx1->transaction_id, (string) $rows[1]->c[0]->is->t);
        $this->assertSame('Item Terpilih Pertama', (string) $rows[1]->c[1]->is->t);
        $this->assertSame('Voucher Digital', (string) $rows[1]->c[2]->is->t);
        $this->assertSame('n', (string) $rows[1]->c[3]['t']);
        $this->assertSame('3', (string) $rows[1]->c[3]->v);
        $this->assertSame('n', (string) $rows[1]->c[4]['t']);
        $this->assertSame('300000', (string) $rows[1]->c[4]->v);
        $this->assertSame('TRF-EXP-'.$tx1->transaction_id, (string) $rows[1]->c[5]->is->t);
        $this->assertSame('#TX-'.$tx3->transaction_id, (string) $rows[2]->c[0]->is->t);
        $this->assertStringNotContainsString('Item Tidak Terpilih', $sheetXml);

        $downloadResponse = $this->actingAs($admin)->get(route('admin.transactions.exports.download', $export));
        $downloadResponse->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $downloadResponse->headers->get('Content-Type'));
    }

    public function test_status_endpoint_and_destroy_lifecycle_work_and_block_active_processing(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();

        $processing = TransactionExport::factory()->processing(50, 20)->create([
            'requested_by' => $admin->user_id,
        ]);

        Storage::disk('local')->put('exports/transactions/done.csv', "ID\n#TX-1\n");
        $completed = TransactionExport::factory()->completed(1, 'csv')->create([
            'requested_by' => $admin->user_id,
            'file_path' => 'exports/transactions/done.csv',
            'file_name' => 'done.csv',
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.transactions.exports.status'))
            ->assertOk()
            ->assertJsonPath('has_active', true)
            ->assertJsonPath('active_count', 1)
            ->assertJsonCount(2, 'exports');

        $this->actingAs($admin)
            ->deleteJson(route('admin.transactions.exports.destroy', $processing))
            ->assertStatus(409);

        $this->actingAs($admin)
            ->deleteJson(route('admin.transactions.exports.destroy', $completed))
            ->assertOk();

        $this->assertDatabaseMissing('transaction_exports', ['export_id' => $completed->export_id]);
        $this->assertFalse(Storage::disk('local')->exists('exports/transactions/done.csv'));
    }

    public function test_failed_job_hook_updates_export_status_and_error_message(): void
    {
        $admin = $this->createAdmin();
        $export = TransactionExport::factory()->create([
            'requested_by' => $admin->user_id,
            'status' => TransactionExport::STATUS_PROCESSING,
        ]);

        (new ExportTransactionsJob($export->export_id))->failed(new RuntimeException('Penyimpanan sementara penuh'));

        $export->refresh();
        $this->assertSame(TransactionExport::STATUS_FAILED, $export->status);
        $this->assertSame('Penyimpanan sementara penuh', $export->error_message);
        $this->assertNotNull($export->failed_at);
    }

    public function test_non_admin_cannot_access_export_endpoints(): void
    {
        $user = User::factory()->create([
            'account_type' => 'USER',
            'account_status' => 'ACTIVE',
        ]);

        $export = TransactionExport::factory()->completed()->create([
            'requested_by' => $user->user_id,
        ]);

        $this->actingAs($user)
            ->postJson(route('admin.transactions.exports.store'), [
                'format' => 'csv',
                'columns' => ['transaction_code'],
            ])
            ->assertStatus(403);

        $this->actingAs($user)
            ->getJson(route('admin.transactions.exports.status'))
            ->assertStatus(403);

        $this->actingAs($user)
            ->get(route('admin.transactions.exports.download', $export))
            ->assertStatus(403);

        $this->actingAs($user)
            ->deleteJson(route('admin.transactions.exports.destroy', $export))
            ->assertStatus(403);
    }

    public function test_admin_transactions_page_renders_export_controls_and_column_groups(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.transactions.index'));

        $response->assertOk()
            ->assertSee('Ekspor Data', false)
            ->assertSee('modal-export-transactions', false)
            ->assertSee('Standar Operasional', false)
            ->assertSee('Rekonsiliasi Keuangan', false)
            ->assertSee('Audit Komplain', false);
    }
}
