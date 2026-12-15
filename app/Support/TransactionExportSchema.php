<?php

namespace App\Support;

use App\Enums\TransactionSourceType;
use App\Enums\TransactionStatus;
use App\Models\Transaction;

class TransactionExportSchema
{
    /**
     * Daftar grup kolom yang dapat dipilih oleh admin pada modal ekspor.
     *
     * @return array<string, array{
     *     label: string,
     *     description: string,
     *     columns: array<string, array{
     *         label: string,
     *         type: 'string'|'currency'|'integer'|'datetime',
     *         default: bool,
     *         width: int,
     *         relations: list<string>
     *     }>
     * }>
     */
    public static function groups(): array
    {
        return [
            'identity' => [
                'label' => 'Identitas & Status Transaksi',
                'description' => 'Nomor transaksi, kanal asal, status terkini, dan lini masa utama.',
                'columns' => [
                    'transaction_code' => [
                        'label' => 'ID Transaksi',
                        'type' => 'string',
                        'default' => true,
                        'width' => 16,
                        'relations' => [],
                    ],
                    'source_type' => [
                        'label' => 'Sumber Transaksi',
                        'type' => 'string',
                        'default' => true,
                        'width' => 18,
                        'relations' => [],
                    ],
                    'status' => [
                        'label' => 'Status Transaksi',
                        'type' => 'string',
                        'default' => true,
                        'width' => 28,
                        'relations' => [],
                    ],
                    'created_at' => [
                        'label' => 'Tanggal Dibuat',
                        'type' => 'datetime',
                        'default' => true,
                        'width' => 20,
                        'relations' => [],
                    ],
                    'delivered_at' => [
                        'label' => 'Tanggal Diserahkan',
                        'type' => 'datetime',
                        'default' => false,
                        'width' => 20,
                        'relations' => [],
                    ],
                    'confirmed_at' => [
                        'label' => 'Tanggal Dikonfirmasi',
                        'type' => 'datetime',
                        'default' => false,
                        'width' => 20,
                        'relations' => [],
                    ],
                    'closed_at' => [
                        'label' => 'Tanggal Ditutup',
                        'type' => 'datetime',
                        'default' => false,
                        'width' => 20,
                        'relations' => [],
                    ],
                ],
            ],
            'item' => [
                'label' => 'Item & Kesepakatan',
                'description' => 'Rincian produk digital, katalog terhubung, kuantitas, dan metode pengiriman.',
                'columns' => [
                    'item_title' => [
                        'label' => 'Judul Item',
                        'type' => 'string',
                        'default' => true,
                        'width' => 34,
                        'relations' => ['agreement'],
                    ],
                    'catalog_category' => [
                        'label' => 'Kategori Katalog',
                        'type' => 'string',
                        'default' => false,
                        'width' => 22,
                        'relations' => ['agreement.variant.product.category'],
                    ],
                    'catalog_product' => [
                        'label' => 'Produk Katalog',
                        'type' => 'string',
                        'default' => false,
                        'width' => 24,
                        'relations' => ['agreement.variant.product'],
                    ],
                    'catalog_variant' => [
                        'label' => 'Varian Katalog',
                        'type' => 'string',
                        'default' => false,
                        'width' => 24,
                        'relations' => ['agreement.variant'],
                    ],
                    'quantity' => [
                        'label' => 'Jumlah',
                        'type' => 'integer',
                        'default' => true,
                        'width' => 12,
                        'relations' => ['agreement'],
                    ],
                    'delivery_method' => [
                        'label' => 'Metode Pengiriman',
                        'type' => 'string',
                        'default' => false,
                        'width' => 26,
                        'relations' => ['agreement'],
                    ],
                ],
            ],
            'parties' => [
                'label' => 'Pihak Terlibat',
                'description' => 'Identitas pembeli dan penjual pada transaksi terkait.',
                'columns' => [
                    'buyer_username' => [
                        'label' => 'Username Pembeli',
                        'type' => 'string',
                        'default' => true,
                        'width' => 20,
                        'relations' => ['agreement.buyer'],
                    ],
                    'buyer_email' => [
                        'label' => 'Email Pembeli',
                        'type' => 'string',
                        'default' => false,
                        'width' => 28,
                        'relations' => ['agreement.buyer'],
                    ],
                    'seller_username' => [
                        'label' => 'Username Penjual',
                        'type' => 'string',
                        'default' => true,
                        'width' => 20,
                        'relations' => ['agreement.seller'],
                    ],
                    'seller_email' => [
                        'label' => 'Email Penjual',
                        'type' => 'string',
                        'default' => false,
                        'width' => 28,
                        'relations' => ['agreement.seller'],
                    ],
                ],
            ],
            'financial' => [
                'label' => 'Rincian Keuangan',
                'description' => 'Harga dasar, biaya layanan platform, total pembayaran, dan hak bersih penjual.',
                'columns' => [
                    'base_price' => [
                        'label' => 'Harga Dasar (Rp)',
                        'type' => 'currency',
                        'default' => true,
                        'width' => 20,
                        'relations' => ['agreement'],
                    ],
                    'fee_amount' => [
                        'label' => 'Biaya Layanan (Rp)',
                        'type' => 'currency',
                        'default' => true,
                        'width' => 20,
                        'relations' => ['agreement'],
                    ],
                    'buyer_total' => [
                        'label' => 'Total Bayar Pembeli (Rp)',
                        'type' => 'currency',
                        'default' => true,
                        'width' => 24,
                        'relations' => ['agreement'],
                    ],
                    'seller_net' => [
                        'label' => 'Hak Bersih Penjual (Rp)',
                        'type' => 'currency',
                        'default' => true,
                        'width' => 24,
                        'relations' => ['agreement'],
                    ],
                ],
            ],
            'payment' => [
                'label' => 'Pembayaran Gateway',
                'description' => 'Informasi transaksi Midtrans/gateway, kanal pembayaran, dan biaya gateway.',
                'columns' => [
                    'gateway_order_id' => [
                        'label' => 'ID Order Pembayaran',
                        'type' => 'string',
                        'default' => false,
                        'width' => 28,
                        'relations' => ['payment'],
                    ],
                    'payment_channel' => [
                        'label' => 'Kanal Pembayaran',
                        'type' => 'string',
                        'default' => true,
                        'width' => 24,
                        'relations' => ['payment'],
                    ],
                    'payment_status' => [
                        'label' => 'Status Pembayaran',
                        'type' => 'string',
                        'default' => false,
                        'width' => 22,
                        'relations' => ['payment'],
                    ],
                    'gateway_fee_amount' => [
                        'label' => 'Biaya Gateway (Rp)',
                        'type' => 'currency',
                        'default' => false,
                        'width' => 20,
                        'relations' => ['payment'],
                    ],
                    'paid_at' => [
                        'label' => 'Waktu Pembayaran',
                        'type' => 'datetime',
                        'default' => true,
                        'width' => 20,
                        'relations' => ['payment'],
                    ],
                ],
            ],
            'settlement' => [
                'label' => 'Penyelesaian Dana (Payout / Refund)',
                'description' => 'Detail pencairan ke penjual atau pengembalian dana ke pembeli termasuk potongan KEEP.',
                'columns' => [
                    'settlement_type' => [
                        'label' => 'Jenis Penyelesaian',
                        'type' => 'string',
                        'default' => false,
                        'width' => 26,
                        'relations' => ['settlement'],
                    ],
                    'settlement_status' => [
                        'label' => 'Status Penyelesaian',
                        'type' => 'string',
                        'default' => false,
                        'width' => 22,
                        'relations' => ['settlement'],
                    ],
                    'settlement_gross_amount' => [
                        'label' => 'Nominal Kotor Penyelesaian (Rp)',
                        'type' => 'currency',
                        'default' => false,
                        'width' => 28,
                        'relations' => ['settlement'],
                    ],
                    'settlement_keep_deducted' => [
                        'label' => 'Potongan KEEP (Rp)',
                        'type' => 'currency',
                        'default' => false,
                        'width' => 22,
                        'relations' => ['settlement'],
                    ],
                    'settlement_net_amount' => [
                        'label' => 'Nominal Bersih Penyelesaian (Rp)',
                        'type' => 'currency',
                        'default' => false,
                        'width' => 28,
                        'relations' => ['settlement'],
                    ],
                    'settlement_reference_no' => [
                        'label' => 'Nomor Referensi Transfer',
                        'type' => 'string',
                        'default' => false,
                        'width' => 28,
                        'relations' => ['settlement'],
                    ],
                    'settlement_completed_at' => [
                        'label' => 'Waktu Penyelesaian Selesai',
                        'type' => 'datetime',
                        'default' => false,
                        'width' => 24,
                        'relations' => ['settlement'],
                    ],
                ],
            ],
            'dispute_cancellation' => [
                'label' => 'Komplain, Pembatalan & KEEP',
                'description' => 'Status komplain, putusan mediasi, pembatalan transaksi, dan kewajiban KEEP penjual.',
                'columns' => [
                    'complaint_status' => [
                        'label' => 'Status Komplain',
                        'type' => 'string',
                        'default' => false,
                        'width' => 24,
                        'relations' => ['complaint'],
                    ],
                    'complaint_decision' => [
                        'label' => 'Putusan Komplain',
                        'type' => 'string',
                        'default' => false,
                        'width' => 24,
                        'relations' => ['complaint'],
                    ],
                    'cancellation_status' => [
                        'label' => 'Status Pembatalan',
                        'type' => 'string',
                        'default' => false,
                        'width' => 22,
                        'relations' => ['latestCancellation'],
                    ],
                    'cancellation_responsible_party' => [
                        'label' => 'Pihak Bertanggung Jawab',
                        'type' => 'string',
                        'default' => false,
                        'width' => 24,
                        'relations' => ['latestCancellation'],
                    ],
                    'keep_obligation_amount' => [
                        'label' => 'Nominal Kewajiban KEEP (Rp)',
                        'type' => 'currency',
                        'default' => false,
                        'width' => 26,
                        'relations' => ['latestCancellation.keepObligation'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Peta datar seluruh definisi kolom berdasarkan key.
     *
     * @return array<string, array{
     *     key: string,
     *     group: string,
     *     label: string,
     *     type: 'string'|'currency'|'integer'|'datetime',
     *     default: bool,
     *     width: int,
     *     relations: list<string>
     * }>
     */
    public static function columns(): array
    {
        $flat = [];

        foreach (self::groups() as $groupKey => $group) {
            foreach ($group['columns'] as $columnKey => $definition) {
                $flat[$columnKey] = array_merge($definition, [
                    'key' => $columnKey,
                    'group' => $groupKey,
                ]);
            }
        }

        return $flat;
    }

    /**
     * Daftar seluruh key kolom yang diizinkan.
     *
     * @return list<string>
     */
    public static function allColumnKeys(): array
    {
        return array_keys(self::columns());
    }

    /**
     * Daftar key kolom bawaan (preset standar operasional).
     *
     * @return list<string>
     */
    public static function defaultColumnKeys(): array
    {
        $defaults = [];

        foreach (self::columns() as $key => $column) {
            if ($column['default']) {
                $defaults[] = $key;
            }
        }

        return $defaults;
    }

    /**
     * Preset pemilihan kolom 1-klik untuk mempercepat operasional admin.
     *
     * @return array<string, array{label: string, columns: list<string>}>
     */
    public static function presets(): array
    {
        return [
            'operational' => [
                'label' => 'Standar Operasional',
                'columns' => self::defaultColumnKeys(),
            ],
            'financial' => [
                'label' => 'Rekonsiliasi Keuangan',
                'columns' => [
                    'transaction_code',
                    'status',
                    'created_at',
                    'item_title',
                    'buyer_username',
                    'seller_username',
                    'base_price',
                    'fee_amount',
                    'buyer_total',
                    'seller_net',
                    'gateway_order_id',
                    'payment_channel',
                    'payment_status',
                    'gateway_fee_amount',
                    'paid_at',
                    'settlement_type',
                    'settlement_status',
                    'settlement_gross_amount',
                    'settlement_keep_deducted',
                    'settlement_net_amount',
                    'settlement_reference_no',
                    'settlement_completed_at',
                ],
            ],
            'dispute_audit' => [
                'label' => 'Audit Komplain & KEEP',
                'columns' => [
                    'transaction_code',
                    'status',
                    'created_at',
                    'closed_at',
                    'item_title',
                    'buyer_username',
                    'buyer_email',
                    'seller_username',
                    'seller_email',
                    'buyer_total',
                    'seller_net',
                    'complaint_status',
                    'complaint_decision',
                    'cancellation_status',
                    'cancellation_responsible_party',
                    'keep_obligation_amount',
                    'settlement_type',
                    'settlement_status',
                    'settlement_reference_no',
                ],
            ],
        ];
    }

    /**
     * Daftar status transaksi yang dapat dipilih sebagai filter ekspor.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            'ACTIVE_ESCROW' => 'Transaksi Berjalan',
            'WAITING_PAYMENT' => 'Menunggu Pembayaran',
            'PAID' => 'Sudah Dibayar (Menunggu Kirim)',
            'DELIVERED' => 'Item Diserahkan',
            'CONFIRMED' => 'Dikonfirmasi Pembeli',
            'DISPUTED' => 'Dalam Komplain',
            'COMPLETED' => 'Pesanan Selesai',
            'REFUNDED' => 'Dana Dikembalikan',
            'CANCELLED' => 'Dibatalkan',
            'FAILED' => 'Pencairan Bermasalah / Gagal',
        ];
    }

    /**
     * Normalisasi dan urutkan daftar key kolom berdasarkan skema kanonis.
     *
     * @param  list<string>  $requestedKeys
     * @return list<string>
     */
    public static function normalizeColumns(array $requestedKeys): array
    {
        $requestedLookup = array_flip($requestedKeys);
        $normalized = [];

        foreach (self::allColumnKeys() as $canonicalKey) {
            if (isset($requestedLookup[$canonicalKey])) {
                $normalized[] = $canonicalKey;
            }
        }

        return $normalized;
    }

    /**
     * Ambil definisi kolom terpilih untuk header & writer spreadsheet.
     *
     * @param  list<string>  $columnKeys
     * @return list<array{
     *     key: string,
     *     group: string,
     *     label: string,
     *     type: 'string'|'currency'|'integer'|'datetime',
     *     default: bool,
     *     width: int,
     *     relations: list<string>
     * }>
     */
    public static function resolveColumnDefinitions(array $columnKeys): array
    {
        $all = self::columns();
        $resolved = [];

        foreach (self::normalizeColumns($columnKeys) as $key) {
            $resolved[] = $all[$key];
        }

        return $resolved;
    }

    /**
     * Tentukan relasi Eloquent minimal yang perlu di-eager-load sesuai kolom terpilih.
     *
     * @param  list<string>  $columnKeys
     * @return list<string>
     */
    public static function requiredRelations(array $columnKeys): array
    {
        $all = self::columns();
        $relations = [];

        foreach (self::normalizeColumns($columnKeys) as $key) {
            foreach ($all[$key]['relations'] as $relation) {
                $relations[$relation] = true;
            }
        }

        return array_keys($relations);
    }

    /**
     * Ekstrak satu baris nilai terformat untuk satu record transaksi.
     *
     * @param  list<string>  $columnKeys
     * @return list<string|int|float|null>
     */
    public static function extractRow(Transaction $transaction, array $columnKeys): array
    {
        $row = [];

        foreach ($columnKeys as $key) {
            $row[] = self::extractValue($transaction, $key);
        }

        return $row;
    }

    /**
     * Ekstrak nilai tunggal sebuah kolom untuk satu record transaksi.
     */
    public static function extractValue(Transaction $transaction, string $key): string|int|float|null
    {
        $agreement = $transaction->agreement;
        $payment = $transaction->payment;
        $settlement = $transaction->settlement;
        $complaint = $transaction->complaint;
        $cancellation = $transaction->latestCancellation;

        return match ($key) {
            'transaction_code' => '#TX-'.$transaction->transaction_id,
            'source_type' => $transaction->source_type instanceof TransactionSourceType
                ? $transaction->source_type->label()
                : AdminLabelFormatter::humanizeCode((string) $transaction->source_type),
            'status' => $transaction->status instanceof TransactionStatus
                ? $transaction->status->label()
                : AdminLabelFormatter::transactionStatus((string) $transaction->status),
            'created_at' => $transaction->created_at?->format('Y-m-d H:i:s'),
            'delivered_at' => $transaction->delivered_at?->format('Y-m-d H:i:s'),
            'confirmed_at' => $transaction->confirmed_at?->format('Y-m-d H:i:s'),
            'closed_at' => $transaction->closed_at?->format('Y-m-d H:i:s'),

            'item_title' => $agreement?->item_title,
            'catalog_category' => $agreement?->variant?->product?->category?->category_name,
            'catalog_product' => $agreement?->variant?->product?->product_name,
            'catalog_variant' => $agreement?->variant?->variant_name,
            'quantity' => $agreement !== null ? (int) $agreement->quantity : null,
            'delivery_method' => $agreement?->deliveryMethodLabel(),

            'buyer_username' => $agreement?->buyer?->username,
            'buyer_email' => $agreement?->buyer?->email,
            'seller_username' => $agreement?->seller?->username,
            'seller_email' => $agreement?->seller?->email,

            'base_price' => $agreement?->base_price !== null ? (float) $agreement->base_price : null,
            'fee_amount' => $agreement?->fee_amount !== null ? (float) $agreement->fee_amount : null,
            'buyer_total' => $agreement?->buyer_total !== null ? (float) $agreement->buyer_total : null,
            'seller_net' => $agreement?->seller_net !== null ? (float) $agreement->seller_net : null,

            'gateway_order_id' => $payment?->gateway_order_id,
            'payment_channel' => $payment?->payment_channel !== null
                ? AdminLabelFormatter::paymentChannel($payment->payment_channel)
                : null,
            'payment_status' => $payment !== null ? self::formatPaymentStatus($payment->status) : null,
            'gateway_fee_amount' => $payment?->gateway_fee_amount !== null ? (float) $payment->gateway_fee_amount : null,
            'paid_at' => $payment?->paid_at?->format('Y-m-d H:i:s'),

            'settlement_type' => $settlement !== null ? AdminLabelFormatter::settlementType($settlement->settlement_type) : null,
            'settlement_status' => $settlement !== null ? AdminLabelFormatter::settlementStatus($settlement->status) : null,
            'settlement_gross_amount' => $settlement?->gross_amount !== null ? (float) $settlement->gross_amount : null,
            'settlement_keep_deducted' => $settlement?->keep_deducted_amount !== null ? (float) $settlement->keep_deducted_amount : null,
            'settlement_net_amount' => $settlement?->amount !== null ? (float) $settlement->amount : null,
            'settlement_reference_no' => $settlement?->reference_no,
            'settlement_completed_at' => $settlement?->completed_at?->format('Y-m-d H:i:s'),

            'complaint_status' => $complaint !== null ? AdminLabelFormatter::complaintStatus($complaint->status) : null,
            'complaint_decision' => $complaint?->decision !== null ? AdminLabelFormatter::complaintDecision($complaint->decision) : null,
            'cancellation_status' => $cancellation !== null ? AdminLabelFormatter::cancellationStatus($cancellation->status) : null,
            'cancellation_responsible_party' => $cancellation?->responsible_party !== null
                ? AdminLabelFormatter::responsibleParty($cancellation->responsible_party)
                : null,
            'keep_obligation_amount' => $cancellation?->keepObligation?->amount !== null
                ? (float) $cancellation->keepObligation->amount
                : null,
            default => null,
        };
    }

    /**
     * Format status pembayaran gateway ke label Bahasa Indonesia formal.
     */
    protected static function formatPaymentStatus(?string $status): string
    {
        return match (strtoupper(trim((string) $status))) {
            'PAID', 'SETTLEMENT', 'CAPTURE', 'SUCCESS' => 'Berhasil Dibayar',
            'PENDING', 'UNPAID' => 'Menunggu Pembayaran',
            'EXPIRE', 'EXPIRED' => 'Kedaluwarsa',
            'CANCEL', 'CANCELLED' => 'Dibatalkan',
            'DENY', 'FAILED' => 'Ditolak / Gagal',
            'REFUND', 'REFUNDED' => 'Dikembalikan',
            '' => '',
            default => AdminLabelFormatter::humanizeCode($status),
        };
    }
}
