<?php

namespace App\Support;

use App\Enums\TransactionStatus;

class AdminLabelFormatter
{
    /**
     * Format status transaksi ke label Bahasa Indonesia formal.
     */
    public static function transactionStatus(?string $status): string
    {
        $normalized = strtoupper(trim((string) $status));
        if ($normalized === '') {
            return '-';
        }

        $enum = TransactionStatus::tryFrom($normalized);
        if ($enum !== null) {
            return $enum->label();
        }

        return match ($normalized) {
            'PENDING_PAYMENT' => 'Menunggu Pembayaran',
            'IN_ESCROW', 'PAYMENT_VERIFIED' => 'Dana Tersimpan',
            'DELIVERY_SUBMITTED' => 'Produk Diserahkan',
            default => self::humanizeCode($status),
        };
    }

    /**
     * Format status komplain ke label Bahasa Indonesia formal.
     */
    public static function complaintStatus(?string $status): string
    {
        return match (strtoupper(trim((string) $status))) {
            'OPEN' => 'Menunggu Tanggapan Penjual',
            'REVIEWING' => 'Sedang Ditinjau',
            'RESOLVED' => 'Selesai',
            '' => '-',
            default => self::humanizeCode($status),
        };
    }

    /**
     * Format keputusan komplain ke label Bahasa Indonesia formal.
     */
    public static function complaintDecision(?string $decision): string
    {
        return match (strtoupper(trim((string) $decision))) {
            'PAYOUT' => 'Pencairan ke Penjual',
            'REFUND' => 'Pengembalian ke Pembeli',
            '' => '-',
            default => self::humanizeCode($decision),
        };
    }

    /**
     * Format status penyelesaian dana (settlement).
     */
    public static function settlementStatus(?string $status): string
    {
        return match (strtoupper(trim((string) $status))) {
            'PLANNED' => 'Direncanakan',
            'PENDING' => 'Menunggu Proses',
            'READY' => 'Siap Diproses',
            'PROCESSING' => 'Sedang Diproses',
            'COMPLETED', 'TRANSFERRED' => 'Selesai',
            'FAILED' => 'Gagal',
            '' => '-',
            default => self::humanizeCode($status),
        };
    }

    /**
     * Format tipe penyelesaian dana.
     */
    public static function settlementType(?string $type): string
    {
        return match (strtoupper(trim((string) $type))) {
            'PAYOUT' => 'Pencairan Dana (Payout)',
            'REFUND' => 'Pengembalian Dana (Refund)',
            '' => '-',
            default => self::humanizeCode($type),
        };
    }

    /**
     * Format status percobaan pencairan dana.
     */
    public static function settlementAttemptStatus(?string $status): string
    {
        return match (strtoupper(trim((string) $status))) {
            'SUCCESS' => 'Berhasil',
            'FAILED' => 'Gagal',
            'UNKNOWN' => 'Belum Terkonfirmasi',
            '' => '-',
            default => self::humanizeCode($status),
        };
    }

    /**
     * Format kategori penyebab kegagalan pencairan dana.
     */
    public static function failureCategory(?string $category): string
    {
        return match (strtoupper(trim((string) $category))) {
            'SYSTEM' => 'Gangguan Sistem / Saluran Transfer',
            'SELLER_DESTINATION' => 'Rekening Tujuan Penjual Tidak Valid',
            'GATEWAY_UNKNOWN' => 'Status Mutasi Belum Terkonfirmasi',
            'NONE' => 'Tidak Ada',
            '' => '-',
            default => self::humanizeCode($category),
        };
    }

    /**
     * Format status kewajiban KEEP.
     */
    public static function keepStatus(?string $status): string
    {
        return match (strtoupper(trim((string) $status))) {
            'OPEN' => 'Belum Lunas',
            'SETTLED' => 'Lunas',
            '' => '-',
            default => self::humanizeCode($status),
        };
    }

    /**
     * Format pihak bertanggung jawab pada pembatalan transaksi.
     */
    public static function responsibleParty(?string $party): string
    {
        return match (strtoupper(trim((string) $party))) {
            'SELLER' => 'Penjual',
            'BUYER' => 'Pembeli',
            'PLATFORM' => 'Platform',
            'UNDETERMINED' => 'Belum Ditentukan',
            '' => '-',
            default => self::humanizeCode($party),
        };
    }

    /**
     * Format tahap pembatalan transaksi.
     */
    public static function cancellationStage(?string $stage): string
    {
        return match (strtoupper(trim((string) $stage))) {
            'BEFORE_PAYMENT' => 'Sebelum Pembayaran',
            'AFTER_PAYMENT_BEFORE_DELIVERY' => 'Setelah Pembayaran (Sebelum Pengiriman)',
            '' => '-',
            default => self::humanizeCode($stage),
        };
    }

    /**
     * Format status pengajuan pembatalan.
     */
    public static function cancellationStatus(?string $status): string
    {
        return match (strtoupper(trim((string) $status))) {
            'REQUESTED' => 'Menunggu Tinjauan',
            'APPROVED' => 'Disetujui',
            'REJECTED' => 'Ditolak',
            '' => '-',
            default => self::humanizeCode($status),
        };
    }

    /**
     * Format metode tujuan pencairan atau pengembalian dana.
     */
    public static function destinationType(?string $type): string
    {
        return match (strtoupper(trim((string) $type))) {
            'BANK' => 'Transfer Bank',
            'EWALLET' => 'Dompet Digital',
            'QRIS' => 'QRIS',
            '' => '-',
            default => self::humanizeCode($type),
        };
    }

    /**
     * Format nama kanal pembayaran Midtrans / gateway ke teks rapi tanpa underscore.
     */
    public static function paymentChannel(?string $channel): string
    {
        $normalized = strtolower(trim((string) $channel));
        if ($normalized === '') {
            return '-';
        }

        return match ($normalized) {
            'bank_transfer' => 'Transfer Bank',
            'bca_va' => 'BCA Virtual Account',
            'bni_va' => 'BNI Virtual Account',
            'bri_va' => 'BRI Virtual Account',
            'mandiri_va', 'echannel' => 'Mandiri Bill / Virtual Account',
            'permata_va' => 'Permata Virtual Account',
            'cimb_va' => 'CIMB Virtual Account',
            'qris' => 'QRIS',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'dana' => 'DANA',
            'ovo' => 'OVO',
            'credit_card' => 'Kartu Kredit',
            'cstore', 'alfamart', 'indomaret' => 'Gerai Retail',
            default => self::humanizeCode($channel),
        };
    }

    /**
     * Format status akun pengguna.
     */
    public static function accountStatus(?string $status): string
    {
        return match (strtoupper(trim((string) $status))) {
            'ACTIVE' => 'Aktif',
            'SUSPENDED' => 'Ditangguhkan',
            '' => '-',
            default => self::humanizeCode($status),
        };
    }

    /**
     * Format status reputasi pengguna.
     */
    public static function reputationStatus(?string $status): string
    {
        return match (strtoupper(trim((string) $status))) {
            'LEGIT' => 'Terpercaya',
            'PROBLEMATIC' => 'Bermasalah',
            'UNREVIEWED' => 'Belum Dinilai',
            '' => '-',
            default => self::humanizeCode($status),
        };
    }

    /**
     * Format sumber laporan akun.
     */
    public static function reportSource(?string $source): string
    {
        return match (strtoupper(trim((string) $source))) {
            'USER' => 'Laporan Pengguna',
            'SYSTEM' => 'Deteksi Sistem',
            'ADMIN' => 'Tinjauan Admin',
            'PROFILE' => 'Halaman Profil',
            'TRANSACTION' => 'Halaman Transaksi',
            '' => '-',
            default => self::humanizeCode($source),
        };
    }

    /**
     * Format status laporan akun.
     */
    public static function reportStatus(?string $status): string
    {
        return match (strtoupper(trim((string) $status))) {
            'OPEN' => 'Menunggu Tinjauan',
            'REVIEWING' => 'Sedang Ditinjau',
            'RESOLVED' => 'Telah Diputuskan',
            'DISMISSED' => 'Ditolak / Tidak Terbukti',
            '' => '-',
            default => self::humanizeCode($status),
        };
    }

    /**
     * Format tipe peran akun.
     */
    public static function accountType(?string $type): string
    {
        return match (strtoupper(trim((string) $type))) {
            'ADMIN' => 'Administrator',
            'USER' => 'Pengguna',
            '' => 'Sistem Otomatis',
            default => self::humanizeCode($type),
        };
    }

    /**
     * Format nominal Rupiah secara konsisten.
     */
    public static function rupiah(float|int|string|null $amount): string
    {
        return 'Rp '.number_format((float) ($amount ?? 0), 0, ',', '.');
    }

    /**
     * Ubah kode snake_case / UPPER_SNAKE_CASE menjadi teks Title Case yang bersih.
     */
    public static function humanizeCode(?string $raw): string
    {
        $cleaned = trim((string) $raw);
        if ($cleaned === '') {
            return '-';
        }

        $replaced = preg_replace('/[_\-]+/', ' ', $cleaned) ?? $cleaned;
        $collapsed = preg_replace('/\s+/', ' ', trim($replaced)) ?? trim($replaced);

        return mb_convert_case(mb_strtolower($collapsed, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }
}
