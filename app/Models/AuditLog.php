<?php

namespace App\Models;

use App\Support\AdminLabelFormatter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_logs';

    protected $primaryKey = 'log_id';

    public $timestamps = false;

    protected $fillable = [
        'actor_id',
        'action',
        'entity_type',
        'entity_id',
        'old_value',
        'new_value',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'entity_id' => 'integer',
            'old_value' => 'array',
            'new_value' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id', 'user_id');
    }

    /**
     * Daftar kamus label formal untuk kode aksi audit.
     *
     * @return array<string, string>
     */
    public static function actionLabelMap(): array
    {
        return [
            'ACCOUNT_REPORT_REVIEWING' => 'Peninjauan Laporan Akun',
            'ACCOUNT_REPORT_DISMISSED' => 'Penolakan Laporan Akun',
            'ACCOUNT_REPORT_RESOLVED' => 'Keputusan Moderasi Akun',
            'TRANSACTION_CANCEL_APPROVED' => 'Persetujuan Pembatalan Transaksi',
            'TRANSACTION_CANCEL_REJECTED' => 'Penolakan Pembatalan Transaksi',
            'SYNC_PAYOUT_DESTINATION' => 'Sinkronisasi Rekening Pencairan',
            'RECORD_PAYOUT_COMPLETED' => 'Pencairan Dana Selesai',
            'PAYOUT_TRANSFERRED' => 'Pencairan Dana Selesai',
            'RECORD_PAYOUT_ATTEMPT_FAILED' => 'Percobaan Pencairan Gagal',
            'RECORD_PAYOUT_ATTEMPT_UNKNOWN' => 'Percobaan Pencairan Belum Terkonfirmasi',
            'ANNOUNCE_SETTLEMENT_SYSTEM_DISRUPTION' => 'Pengumuman Gangguan Pencairan',
            'RECORD_REFUND_COMPLETED' => 'Pengembalian Dana Selesai',
            'DELIVERY_DEADLINE_EXTENDED' => 'Perpanjangan Batas Pengiriman',
            'TRANSACTION_AUTO_CONFIRMED' => 'Konfirmasi Otomatis Transaksi',
            'CATALOG_CATEGORY_DELETED' => 'Penghapusan Kategori Katalog',
            'CATALOG_PRODUCT_DELETED' => 'Penghapusan Produk Katalog',
            'CATALOG_VARIANT_DELETED' => 'Penghapusan Varian Katalog',
            'USER_ACCOUNT_SUSPENDED' => 'Penangguhan Akun Pengguna',
            'USER_ACCOUNT_REACTIVATED' => 'Pengaktifan Kembali Akun',
            'TRANSACTION_EXPORT_REQUESTED' => 'Permintaan Ekspor Data Transaksi',
            'TRANSACTION_EXPORT_COMPLETED' => 'Ekspor Data Transaksi Selesai',
        ];
    }

    /**
     * Daftar kamus label formal untuk tipe entitas audit.
     *
     * @return array<string, string>
     */
    public static function entityTypeLabelMap(): array
    {
        return [
            'account_reports' => 'Laporan Akun',
            'account_report' => 'Laporan Akun',
            'transaction_cancellation' => 'Pembatalan Transaksi',
            'transaction_cancellations' => 'Pembatalan Transaksi',
            'settlement' => 'Penyelesaian Dana',
            'settlements' => 'Penyelesaian Dana',
            'settlement_attempt' => 'Percobaan Pencairan',
            'transaction' => 'Transaksi',
            'transactions' => 'Transaksi',
            'product_category' => 'Kategori Katalog',
            'product_categories' => 'Kategori Katalog',
            'product' => 'Produk Katalog',
            'products' => 'Produk Katalog',
            'product_variant' => 'Varian Katalog',
            'product_variants' => 'Varian Katalog',
            'complaint' => 'Komplain',
            'complaints' => 'Komplain',
            'user' => 'Pengguna',
            'users' => 'Pengguna',
            'transaction_export' => 'Ekspor Data Transaksi',
            'transaction_exports' => 'Ekspor Data Transaksi',
        ];
    }

    /**
     * Format label aksi audit untuk ditampilkan secara formal.
     */
    public static function labelForAction(?string $action): string
    {
        $key = strtoupper(trim((string) $action));
        if ($key === '') {
            return 'Aktivitas Sistem';
        }

        $map = self::actionLabelMap();

        return $map[$key] ?? AdminLabelFormatter::humanizeCode($action);
    }

    /**
     * Format label tipe entitas audit secara formal.
     */
    public static function labelForEntityType(?string $entityType): string
    {
        $key = strtolower(trim((string) $entityType));
        if ($key === '') {
            return 'Data Sistem';
        }

        $map = self::entityTypeLabelMap();

        return $map[$key] ?? AdminLabelFormatter::humanizeCode($entityType);
    }

    /**
     * Label formal aksi audit untuk entri ini.
     */
    public function actionLabel(): string
    {
        return self::labelForAction($this->action);
    }

    /**
     * Label formal tipe entitas untuk entri ini.
     */
    public function entityTypeLabel(): string
    {
        return self::labelForEntityType($this->entity_type);
    }

    /**
     * Label formal referensi objek target.
     */
    public function entityReferenceLabel(): string
    {
        $label = $this->entityTypeLabel();

        if ((int) $this->entity_id > 0) {
            return "{$label} #{$this->entity_id}";
        }

        return $label;
    }

    /**
     * Label peran pelaksana aktivitas.
     */
    public function actorRoleLabel(): string
    {
        if (! $this->actor) {
            return 'Otomasi Sistem';
        }

        return AdminLabelFormatter::accountType($this->actor->account_type);
    }

    /**
     * Kelas warna badge sesuai kategori aktivitas.
     */
    public function actionBadgeClass(): string
    {
        $action = strtoupper((string) $this->action);

        return match (true) {
            str_contains($action, 'PAYOUT_COMPLETED'), str_contains($action, 'PAYOUT_TRANSFERRED'), str_contains($action, 'REACTIVATED'), str_contains($action, 'EXPORT_COMPLETED') => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            str_contains($action, 'REFUND') => 'bg-sky-50 text-sky-800 border-sky-200',
            str_contains($action, 'FAILED'), str_contains($action, 'REJECTED'), str_contains($action, 'DISMISSED'), str_contains($action, 'DELETED'), str_contains($action, 'SUSPENDED') => 'bg-rose-50 text-rose-800 border-rose-200',
            str_contains($action, 'CANCEL'), str_contains($action, 'DISRUPTION'), str_contains($action, 'UNKNOWN') => 'bg-amber-50 text-amber-800 border-amber-200',
            str_contains($action, 'AUTO_CONFIRMED'), str_contains($action, 'SYSTEM') => 'bg-purple-50 text-purple-800 border-purple-200',
            str_contains($action, 'REPORT'), str_contains($action, 'SYNC'), str_contains($action, 'DEADLINE'), str_contains($action, 'EXPORT_REQUESTED') => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            default => 'bg-slate-50 text-slate-700 border-slate-200',
        };
    }

    /**
     * Ringkasan kalimat formal yang mudah dibaca oleh admin/manajemen.
     */
    public function humanSummary(): string
    {
        $action = strtoupper((string) $this->action);
        $old = is_array($this->old_value) ? $this->old_value : [];
        $new = is_array($this->new_value) ? $this->new_value : [];

        return match ($action) {
            'RECORD_PAYOUT_COMPLETED', 'PAYOUT_TRANSFERRED' => $this->buildPayoutCompletedSummary($new),
            'RECORD_REFUND_COMPLETED' => $this->buildRefundCompletedSummary($new),
            'RECORD_PAYOUT_ATTEMPT_FAILED' => sprintf(
                'Percobaan pencairan #%s gagal (%s).',
                $new['attempt_no'] ?? '-',
                $new['failure_reason'] ?? AdminLabelFormatter::failureCategory($new['failure_category'] ?? null)
            ),
            'RECORD_PAYOUT_ATTEMPT_UNKNOWN' => sprintf(
                'Percobaan pencairan #%s berstatus belum terkonfirmasi (%s).',
                $new['attempt_no'] ?? '-',
                $new['failure_reason'] ?? 'Menunggu verifikasi mutasi'
            ),
            'SYNC_PAYOUT_DESTINATION' => sprintf(
                'Rekening tujuan pencairan disinkronkan ke %s a.n. %s.',
                AdminLabelFormatter::destinationType($new['destination_type'] ?? null),
                $new['destination_holder'] ?? '-'
            ),
            'ANNOUNCE_SETTLEMENT_SYSTEM_DISRUPTION' => sprintf(
                'Pengumuman gangguan pencairan dikirimkan: "%s"',
                (string) ($new['message'] ?? '-')
            ),
            'TRANSACTION_CANCEL_APPROVED' => sprintf(
                'Pembatalan Transaksi #%s disetujui dengan pihak bertanggung jawab: %s.',
                $new['transaction_id'] ?? $this->entity_id,
                AdminLabelFormatter::responsibleParty($new['responsible_party'] ?? null)
            ),
            'TRANSACTION_CANCEL_REJECTED' => sprintf(
                'Pengajuan pembatalan Transaksi #%s ditolak dan transaksi tetap dilanjutkan.',
                $new['transaction_id'] ?? $this->entity_id
            ),
            'ACCOUNT_REPORT_REVIEWING' => 'Laporan akun ditandai sedang ditinjau'.(! empty($new['review_note']) ? ': '.$new['review_note'] : '.'),
            'ACCOUNT_REPORT_DISMISSED' => 'Laporan akun ditolak tanpa sanksi'.(! empty($new['review_note']) ? ': '.$new['review_note'] : '.'),
            'ACCOUNT_REPORT_RESOLVED' => $this->buildAccountReportResolvedSummary($old, $new),
            'DELIVERY_DEADLINE_EXTENDED' => sprintf(
                'Batas waktu pengiriman Transaksi #%s diperpanjang.',
                $this->entity_id
            ),
            'TRANSACTION_AUTO_CONFIRMED' => sprintf(
                'Transaksi #%s dikonfirmasi otomatis oleh sistem setelah melewati masa tenggang.',
                $this->entity_id
            ),
            'CATALOG_CATEGORY_DELETED' => sprintf(
                'Kategori "%s" dihapus dari katalog%s.',
                $old['category_name'] ?? ('#'.$this->entity_id),
                ! empty($new['deleted_products_count']) ? ' beserta '.$new['deleted_products_count'].' produk terhubung' : ''
            ),
            'CATALOG_PRODUCT_DELETED' => sprintf(
                'Produk "%s" dihapus dari katalog%s.',
                $old['product_name'] ?? ('#'.$this->entity_id),
                ! empty($new['deleted_variants_count']) ? ' beserta '.$new['deleted_variants_count'].' varian terhubung' : ''
            ),
            'CATALOG_VARIANT_DELETED' => sprintf(
                'Varian "%s" dihapus dari katalog%s.',
                $old['variant_name'] ?? ('#'.$this->entity_id),
                ! empty($new['deleted_listings_count']) ? ' beserta '.$new['deleted_listings_count'].' listing terhubung' : ''
            ),
            'USER_ACCOUNT_SUSPENDED' => sprintf(
                'Akun @%s ditangguhkan%s.',
                $new['username'] ?? ($old['username'] ?? $this->entity_id),
                ! empty($new['note']) ? ': '.$new['note'] : ''
            ),
            'USER_ACCOUNT_REACTIVATED' => sprintf(
                'Akun @%s diaktifkan kembali%s.',
                $new['username'] ?? ($old['username'] ?? $this->entity_id),
                ! empty($new['note']) ? ': '.$new['note'] : ''
            ),
            'TRANSACTION_EXPORT_REQUESTED' => sprintf(
                'Permintaan ekspor transaksi (%s, %s kolom) dijadwalkan ke antrean (%s).',
                $new['format'] ?? 'XLSX',
                $new['columns_count'] ?? '-',
                $new['scope_summary'] ?? 'Seluruh transaksi'
            ),
            'TRANSACTION_EXPORT_COMPLETED' => sprintf(
                'Ekspor transaksi (%s) selesai memproses %s baris data (%s).',
                $new['format'] ?? 'XLSX',
                number_format((int) ($new['total_rows'] ?? 0), 0, ',', '.'),
                $new['file_name'] ?? '-'
            ),
            default => $this->buildGenericSummary($old, $new),
        };
    }

    /**
     * Daftar perubahan atribut yang sudah diformat ke Bahasa Indonesia formal untuk modal detail.
     *
     * @return list<array{field: string, before: string, after: string}>
     */
    public function formattedChanges(): array
    {
        $old = is_array($this->old_value) ? $this->old_value : [];
        $new = is_array($this->new_value) ? $this->new_value : [];

        $keys = array_values(array_unique(array_merge(array_keys($old), array_keys($new))));
        $rows = [];

        foreach ($keys as $key) {
            $hasOld = array_key_exists($key, $old);
            $hasNew = array_key_exists($key, $new);

            $rows[] = [
                'field' => self::formatFieldName((string) $key),
                'before' => $hasOld ? self::formatFieldValue((string) $key, $old[$key]) : '—',
                'after' => $hasNew ? self::formatFieldValue((string) $key, $new[$key]) : '—',
            ];
        }

        return $rows;
    }

    /**
     * Format nama field payload ke label formal Bahasa Indonesia.
     */
    protected static function formatFieldName(string $key): string
    {
        return match ($key) {
            'status' => 'Status',
            'transaction_status' => 'Status Transaksi',
            'transaction_id' => 'ID Transaksi',
            'settlement_id' => 'ID Penyelesaian',
            'settlement_type' => 'Jenis Penyelesaian',
            'gross_amount' => 'Nominal Kotor',
            'keep_deducted_amount' => 'Potongan KEEP',
            'amount' => 'Nominal Bersih',
            'reference_no' => 'Nomor Referensi',
            'note' => 'Catatan',
            'decision_note' => 'Catatan Keputusan',
            'review_note' => 'Catatan Peninjauan',
            'reviewed_by' => 'Ditinjau Oleh (ID Admin)',
            'responsible_party' => 'Pihak Bertanggung Jawab',
            'account_status' => 'Status Akun',
            'reputation_status' => 'Status Reputasi',
            'reputation_points' => 'Poin Reputasi',
            'points_delta' => 'Perubahan Poin Reputasi',
            'attempt_no' => 'Percobaan Ke',
            'failure_category' => 'Kategori Kendala',
            'failure_reason' => 'Penyebab Kendala',
            'follow_up_action' => 'Tindak Lanjut',
            'destination_type' => 'Metode Tujuan',
            'destination_provider' => 'Bank / Penyedia',
            'destination_number' => 'Nomor Rekening / Tujuan',
            'destination_holder' => 'Nama Pemilik Rekening',
            'message' => 'Isi Pesan',
            'notified_users' => 'Jumlah Pengguna Diberitahu',
            'affected_users_count' => 'Jumlah Pengguna Terdampak',
            'delivery_due_at' => 'Batas Waktu Pengiriman',
            'previous_deadline' => 'Tenggat Sebelumnya',
            'new_deadline' => 'Tenggat Baru',
            'extension_minutes' => 'Tambahan Waktu (Menit)',
            'category_name' => 'Nama Kategori',
            'product_name' => 'Nama Produk',
            'variant_name' => 'Nama Varian',
            'deleted_products_count' => 'Produk Terhubung Dihapus',
            'deleted_variants_count' => 'Varian Terhubung Dihapus',
            'deleted_listings_count' => 'Listing Terhubung Dihapus',
            'username' => 'Username',
            'format' => 'Format Berkas',
            'columns_count' => 'Jumlah Kolom Diekstrak',
            'total_rows' => 'Total Baris Data',
            'file_name' => 'Nama Berkas',
            'scope_summary' => 'Cakupan Data',
            default => AdminLabelFormatter::humanizeCode($key),
        };
    }

    /**
     * Format nilai field payload ke representasi formal yang mudah dipahami.
     */
    protected static function formatFieldValue(string $key, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value)) {
            $parts = [];
            foreach ($value as $k => $v) {
                $formatted = is_scalar($v) ? (string) $v : 'Tersimpan';
                $parts[] = is_string($k)
                    ? self::formatFieldName($k).': '.$formatted
                    : $formatted;
            }

            return implode(', ', $parts) ?: '—';
        }

        $stringVal = (string) $value;

        return match ($key) {
            'gross_amount', 'keep_deducted_amount', 'amount' => AdminLabelFormatter::rupiah($value),
            'transaction_status' => AdminLabelFormatter::transactionStatus($stringVal),
            'account_status' => AdminLabelFormatter::accountStatus($stringVal),
            'reputation_status' => AdminLabelFormatter::reputationStatus($stringVal),
            'responsible_party' => AdminLabelFormatter::responsibleParty($stringVal),
            'settlement_type' => AdminLabelFormatter::settlementType($stringVal),
            'destination_type' => AdminLabelFormatter::destinationType($stringVal),
            'failure_category' => AdminLabelFormatter::failureCategory($stringVal),
            'transaction_id' => '#TX-'.$stringVal,
            'settlement_id' => '#STL-'.$stringVal,
            'status' => self::formatContextualStatus($stringVal),
            default => $stringVal,
        };
    }

    /**
     * Format nilai kolom `status` berdasarkan kemungkinan nilai enum di berbagai modul.
     */
    protected static function formatContextualStatus(string $status): string
    {
        return match (strtoupper(trim($status))) {
            'OPEN' => 'Menunggu Tinjauan',
            'REVIEWING' => 'Sedang Ditinjau',
            'RESOLVED' => 'Telah Diputuskan',
            'DISMISSED' => 'Ditolak',
            'REQUESTED' => 'Menunggu Tinjauan',
            'APPROVED' => 'Disetujui',
            'REJECTED' => 'Ditolak',
            'PENDING' => 'Menunggu Proses',
            'PLANNED' => 'Direncanakan',
            'READY' => 'Siap Diproses',
            'PROCESSING' => 'Sedang Diproses',
            'COMPLETED', 'TRANSFERRED' => 'Selesai',
            'FAILED' => 'Gagal',
            'UNKNOWN' => 'Belum Terkonfirmasi',
            'SUCCESS' => 'Berhasil',
            default => AdminLabelFormatter::transactionStatus($status),
        };
    }

    /**
     * @param  array<string, mixed>  $new
     */
    protected function buildPayoutCompletedSummary(array $new): string
    {
        $parts = [];
        if (isset($new['amount'])) {
            $parts[] = 'Pencairan dana sebesar '.AdminLabelFormatter::rupiah($new['amount']).' berhasil dicatat';
        } else {
            $parts[] = 'Pencairan dana penjual berhasil diselesaikan';
        }

        if (! empty($new['reference_no'])) {
            $parts[] = 'Ref: '.$new['reference_no'];
        }

        if (! empty($new['keep_deducted_amount']) && (float) $new['keep_deducted_amount'] > 0) {
            $parts[] = 'Potongan KEEP: '.AdminLabelFormatter::rupiah($new['keep_deducted_amount']);
        }

        return implode(' • ', $parts).'.';
    }

    /**
     * @param  array<string, mixed>  $new
     */
    protected function buildRefundCompletedSummary(array $new): string
    {
        $amount = isset($new['amount']) ? AdminLabelFormatter::rupiah($new['amount']) : null;
        $ref = ! empty($new['reference_no']) ? ' (Ref: '.$new['reference_no'].')' : '';

        return $amount
            ? "Pengembalian dana pembeli sebesar {$amount} berhasil dicatat{$ref}."
            : "Pengembalian dana pembeli berhasil diselesaikan{$ref}.";
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    protected function buildAccountReportResolvedSummary(array $old, array $new): string
    {
        $details = ['Keputusan moderasi ditetapkan'];

        if (! empty($new['account_status']) && ($old['account_status'] ?? null) !== $new['account_status']) {
            $details[] = 'status akun menjadi '.AdminLabelFormatter::accountStatus((string) $new['account_status']);
        }

        if (! empty($new['reputation_status']) && ($old['reputation_status'] ?? null) !== $new['reputation_status']) {
            $details[] = 'reputasi menjadi '.AdminLabelFormatter::reputationStatus((string) $new['reputation_status']);
        }

        return implode('; ', $details).'.';
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    protected function buildGenericSummary(array $old, array $new): string
    {
        if (isset($old['status']) && isset($new['status'])) {
            return sprintf(
                'Status berubah dari %s menjadi %s.',
                self::formatContextualStatus((string) $old['status']),
                self::formatContextualStatus((string) $new['status'])
            );
        }

        $changes = $this->formattedChanges();
        if (empty($changes)) {
            return $this->actionLabel().' pada '.$this->entityReferenceLabel().'.';
        }

        $preview = array_slice($changes, 0, 2);
        $segments = array_map(
            fn (array $row): string => $row['before'] !== '—' && $row['after'] !== '—'
                ? "{$row['field']}: {$row['before']} → {$row['after']}"
                : "{$row['field']}: ".($row['after'] !== '—' ? $row['after'] : $row['before']),
            $preview
        );

        return implode(' • ', $segments);
    }
}
