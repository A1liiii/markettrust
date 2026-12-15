<?php

namespace Tests\Unit\MarketTrust;

use App\Models\AuditLog;
use App\Models\TransactionDeadlineEvent;
use App\Support\AdminLabelFormatter;
use PHPUnit\Framework\TestCase;

class AdminLabelAndAuditPresenterTest extends TestCase
{
    public function test_admin_label_formatter_maps_known_codes_and_humanizes_snake_case(): void
    {
        $this->assertSame('Menunggu Pembayaran', AdminLabelFormatter::transactionStatus('WAITING_PAYMENT'));
        $this->assertSame('Menunggu Tanggapan Penjual', AdminLabelFormatter::complaintStatus('OPEN'));
        $this->assertSame('Pencairan ke Penjual', AdminLabelFormatter::complaintDecision('PAYOUT'));
        $this->assertSame('Pengembalian ke Pembeli', AdminLabelFormatter::complaintDecision('REFUND'));
        $this->assertSame('Belum Lunas', AdminLabelFormatter::keepStatus('OPEN'));
        $this->assertSame('Lunas', AdminLabelFormatter::keepStatus('SETTLED'));
        $this->assertSame('BCA Virtual Account', AdminLabelFormatter::paymentChannel('bca_va'));
        $this->assertSame('Setelah Pembayaran (Sebelum Pengiriman)', AdminLabelFormatter::cancellationStage('AFTER_PAYMENT_BEFORE_DELIVERY'));
        $this->assertSame('Ditangguhkan', AdminLabelFormatter::accountStatus('SUSPENDED'));
        $this->assertSame('Bermasalah', AdminLabelFormatter::reputationStatus('PROBLEMATIC'));
        $this->assertSame('Cek Cek', AdminLabelFormatter::humanizeCode('cek_cek'));
    }

    public function test_audit_log_presenter_builds_formal_summary_and_structured_changes(): void
    {
        $log = new AuditLog([
            'action' => 'RECORD_PAYOUT_COMPLETED',
            'entity_type' => 'settlement',
            'entity_id' => 12,
            'old_value' => [
                'transaction_status' => 'CONFIRMED',
            ],
            'new_value' => [
                'transaction_id' => 45,
                'amount' => 146000,
                'keep_deducted_amount' => 4000,
                'reference_no' => 'TRF-20261214-01',
            ],
        ]);

        $this->assertSame('Pencairan Dana Selesai', $log->actionLabel());
        $this->assertSame('Penyelesaian Dana', $log->entityTypeLabel());
        $this->assertSame('Penyelesaian Dana #12', $log->entityReferenceLabel());
        $this->assertStringContainsString('Rp 146.000', $log->humanSummary());
        $this->assertStringContainsString('TRF-20261214-01', $log->humanSummary());
        $this->assertStringContainsString('Potongan KEEP: Rp 4.000', $log->humanSummary());

        $changes = $log->formattedChanges();
        $fields = array_column($changes, 'field');
        $this->assertContains('Status Transaksi', $fields);
        $this->assertContains('Nominal Bersih', $fields);
        $this->assertContains('Nomor Referensi', $fields);

        $statusChange = collect($changes)->firstWhere('field', 'Status Transaksi');
        $this->assertSame('Dikonfirmasi Pembeli', $statusChange['before']);
    }

    public function test_deadline_event_formats_formal_event_type_label(): void
    {
        $event = new TransactionDeadlineEvent([
            'event_type' => 'SELLER_COMPLAINT_RESPONSE_DUE',
        ]);

        $this->assertSame('Batas Waktu Tanggapan Penjual', $event->eventTypeLabel());

        $unknown = new TransactionDeadlineEvent([
            'event_type' => 'cek_cek',
        ]);

        $this->assertSame('Cek Cek', $unknown->eventTypeLabel());
    }

    public function test_audit_log_presenter_formats_user_account_suspension_and_reactivation(): void
    {
        $suspendedLog = new AuditLog([
            'action' => 'USER_ACCOUNT_SUSPENDED',
            'entity_type' => 'user',
            'entity_id' => 15,
            'old_value' => ['username' => 'budi_seller', 'account_status' => 'ACTIVE'],
            'new_value' => ['username' => 'budi_seller', 'account_status' => 'SUSPENDED', 'note' => 'Melanggar aturan transaksi'],
        ]);

        $this->assertSame('Penangguhan Akun Pengguna', $suspendedLog->actionLabel());
        $this->assertSame('Pengguna', $suspendedLog->entityTypeLabel());
        $this->assertStringContainsString('@budi_seller ditangguhkan', $suspendedLog->humanSummary());

        $reactivatedLog = new AuditLog([
            'action' => 'USER_ACCOUNT_REACTIVATED',
            'entity_type' => 'user',
            'entity_id' => 15,
            'old_value' => ['username' => 'budi_seller', 'account_status' => 'SUSPENDED'],
            'new_value' => ['username' => 'budi_seller', 'account_status' => 'ACTIVE', 'note' => 'Kewajiban sudah selesai'],
        ]);

        $this->assertSame('Pengaktifan Kembali Akun', $reactivatedLog->actionLabel());
        $this->assertStringContainsString('@budi_seller diaktifkan kembali', $reactivatedLog->humanSummary());
    }

    public function test_audit_log_presenter_formats_transaction_export_entries(): void
    {
        $requested = new AuditLog([
            'action' => 'TRANSACTION_EXPORT_REQUESTED',
            'entity_type' => 'transaction_export',
            'entity_id' => 7,
            'new_value' => [
                'format' => 'XLSX',
                'columns_count' => 14,
                'scope_summary' => 'Status: Pesanan Selesai',
            ],
        ]);

        $this->assertSame('Permintaan Ekspor Data Transaksi', $requested->actionLabel());
        $this->assertSame('Ekspor Data Transaksi', $requested->entityTypeLabel());
        $this->assertStringContainsString('14 kolom', $requested->humanSummary());

        $completed = new AuditLog([
            'action' => 'TRANSACTION_EXPORT_COMPLETED',
            'entity_type' => 'transaction_export',
            'entity_id' => 7,
            'new_value' => [
                'format' => 'XLSX',
                'columns_count' => 14,
                'total_rows' => 1250,
                'file_name' => 'transaksi-markettrust-20261214.xlsx',
            ],
        ]);

        $this->assertSame('Ekspor Data Transaksi Selesai', $completed->actionLabel());
        $this->assertStringContainsString('1.250 baris data', $completed->humanSummary());
    }
}
