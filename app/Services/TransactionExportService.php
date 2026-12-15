<?php

namespace App\Services;

use App\Jobs\ExportTransactionsJob;
use App\Models\AuditLog;
use App\Models\Transaction;
use App\Models\TransactionExport;
use App\Models\User;
use App\Support\NativeSpreadsheetWriter;
use App\Support\TransactionExportSchema;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class TransactionExportService
{
    public const CHUNK_SIZE = 200;

    public function __construct(
        protected NativeSpreadsheetWriter $spreadsheetWriter
    ) {}

    /**
     * Buat catatan permintaan ekspor, catat audit log, dan kirim job ke queue.
     *
     * @param  array<string, mixed>  $validated
     */
    public function requestExport(User $admin, array $validated): TransactionExport
    {
        $format = strtolower((string) ($validated['format'] ?? TransactionExport::FORMAT_XLSX));
        if (! in_array($format, [TransactionExport::FORMAT_CSV, TransactionExport::FORMAT_XLSX], true)) {
            $format = TransactionExport::FORMAT_XLSX;
        }

        $selectedColumns = TransactionExportSchema::normalizeColumns(
            is_array($validated['columns'] ?? null) ? $validated['columns'] : TransactionExportSchema::defaultColumnKeys()
        );

        $filters = $this->normalizeFilters($validated);

        $export = TransactionExport::create([
            'requested_by' => $admin->user_id,
            'format' => $format,
            'status' => TransactionExport::STATUS_QUEUED,
            'filters' => $filters,
            'selected_columns' => $selectedColumns,
            'processed_rows' => 0,
            'file_disk' => 'local',
        ]);

        AuditLog::create([
            'actor_id' => $admin->user_id,
            'action' => 'TRANSACTION_EXPORT_REQUESTED',
            'entity_type' => 'transaction_export',
            'entity_id' => $export->export_id,
            'old_value' => null,
            'new_value' => [
                'format' => strtoupper($format),
                'columns_count' => count($selectedColumns),
                'scope_summary' => $export->scopeSummary(),
            ],
            'created_at' => now(),
        ]);

        ExportTransactionsJob::dispatch($export->export_id);

        return $export;
    }

    /**
     * Jalankan ekstraksi data dan tulis berkas ekspor (dipanggil dari queue worker).
     */
    public function processExport(TransactionExport $export): void
    {
        $columnKeys = TransactionExportSchema::normalizeColumns(
            is_array($export->selected_columns) ? $export->selected_columns : []
        );

        if (empty($columnKeys)) {
            throw new RuntimeException('Daftar kolom ekspor kosong atau tidak valid.');
        }

        $columnDefinitions = TransactionExportSchema::resolveColumnDefinitions($columnKeys);
        $filters = is_array($export->filters) ? $export->filters : [];

        $baseQuery = $this->buildFilteredQuery($filters, $columnKeys);
        $totalRows = (clone $baseQuery)->count();

        $export->update([
            'status' => TransactionExport::STATUS_PROCESSING,
            'total_rows' => $totalRows,
            'processed_rows' => 0,
            'error_message' => null,
            'started_at' => now(),
            'failed_at' => null,
        ]);

        $extension = $export->format === TransactionExport::FORMAT_CSV ? 'csv' : 'xlsx';
        $timestamp = now()->format('Ymd-His');
        $fileName = "transaksi-markettrust-{$timestamp}-export-{$export->export_id}.{$extension}";
        $relativePath = "exports/transactions/{$fileName}";
        $diskName = $export->file_disk ?: 'local';

        $tempDirectory = storage_path('app/private/exports/tmp');
        if (! is_dir($tempDirectory) && ! mkdir($tempDirectory, 0755, true) && ! is_dir($tempDirectory)) {
            throw new RuntimeException('Gagal menyiapkan folder sementara untuk ekspor.');
        }

        $tempAbsolutePath = $tempDirectory.'/export-'.$export->export_id.'-'.uniqid('', true).'.'.$extension;

        try {
            $rowGenerator = $this->streamRows($baseQuery, $columnKeys, $export);

            $writtenRows = $extension === 'csv'
                ? $this->spreadsheetWriter->writeCsv($tempAbsolutePath, $columnDefinitions, $rowGenerator)
                : $this->spreadsheetWriter->writeXlsx($tempAbsolutePath, $columnDefinitions, $rowGenerator);

            $stream = fopen($tempAbsolutePath, 'rb');
            if ($stream === false) {
                throw new RuntimeException('Gagal membaca berkas ekspor sementara untuk disimpan.');
            }

            try {
                Storage::disk($diskName)->put($relativePath, $stream);
            } finally {
                fclose($stream);
            }

            $fileSize = (int) Storage::disk($diskName)->size($relativePath);

            $export->update([
                'status' => TransactionExport::STATUS_COMPLETED,
                'total_rows' => $writtenRows,
                'processed_rows' => $writtenRows,
                'file_path' => $relativePath,
                'file_name' => $fileName,
                'file_size' => $fileSize,
                'completed_at' => now(),
            ]);

            AuditLog::create([
                'actor_id' => $export->requested_by,
                'action' => 'TRANSACTION_EXPORT_COMPLETED',
                'entity_type' => 'transaction_export',
                'entity_id' => $export->export_id,
                'old_value' => null,
                'new_value' => [
                    'format' => strtoupper($extension),
                    'columns_count' => count($columnKeys),
                    'total_rows' => $writtenRows,
                    'file_name' => $fileName,
                ],
                'created_at' => now(),
            ]);
        } finally {
            @unlink($tempAbsolutePath);
        }
    }

    /**
     * Bangun query transaksi sesuai filter cakupan dan eager-loading dinamis.
     *
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $columnKeys
     * @return Builder<Transaction>
     */
    public function buildFilteredQuery(array $filters, array $columnKeys): Builder
    {
        $relations = TransactionExportSchema::requiredRelations($columnKeys);

        $query = Transaction::query()
            ->with($relations)
            ->orderBy('transaction_id');

        $selectedIds = array_values(array_unique(array_filter(
            array_map('intval', is_array($filters['selected_ids'] ?? null) ? $filters['selected_ids'] : []),
            static fn (int $id): bool => $id > 0
        )));

        if (! empty($selectedIds)) {
            return $query->whereIn('transaction_id', $selectedIds);
        }

        $statuses = is_array($filters['statuses'] ?? null) ? $filters['statuses'] : [];
        if (! empty($statuses)) {
            $query->where(function (Builder $statusQuery) use ($statuses): void {
                $directStatuses = [];

                foreach ($statuses as $statusCode) {
                    $code = strtoupper(trim((string) $statusCode));
                    if ($code === 'ACTIVE_ESCROW') {
                        $statusQuery->orWhereIn('status', ['PAID', 'DELIVERED', 'CONFIRMED']);
                    } elseif ($code === 'FAILED') {
                        $statusQuery->orWhereHas('settlement', function (Builder $sq): void {
                            $sq->where('status', 'FAILED')
                                ->orWhereHas('attempts', fn (Builder $aq) => $aq->whereIn('status', ['FAILED', 'UNKNOWN']));
                        });
                    } elseif (in_array($code, ['WAITING_PAYMENT', 'PAID', 'DELIVERED', 'CONFIRMED', 'DISPUTED', 'COMPLETED', 'REFUNDED', 'CANCELLED'], true)) {
                        $directStatuses[] = $code;
                    }
                }

                if (! empty($directStatuses)) {
                    $statusQuery->orWhereIn('status', array_values(array_unique($directStatuses)));
                }
            });
        }

        $sourceType = strtoupper(trim((string) ($filters['source_type'] ?? '')));
        if (in_array($sourceType, ['MARKETPLACE', 'FORUM'], true)) {
            $query->where('source_type', $sourceType);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', (string) $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', (string) $filters['date_to']);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $lowerSearch = mb_strtolower($search);
            $cleanedNumeric = ltrim(str_ireplace(['#tx-', 'tx-', '#trx-', 'trx-', '#'], '', $search));

            $query->where(function (Builder $q) use ($lowerSearch, $cleanedNumeric): void {
                if (is_numeric($cleanedNumeric)) {
                    $q->where('transaction_id', (int) $cleanedNumeric);
                }

                $q->orWhereHas('agreement', function (Builder $aq) use ($lowerSearch): void {
                    $aq->where(DB::raw('LOWER(item_title)'), 'like', "%{$lowerSearch}%")
                        ->orWhereHas('buyer', fn (Builder $bq) => $bq->where(DB::raw('LOWER(username)'), 'like', "%{$lowerSearch}%"))
                        ->orWhereHas('seller', fn (Builder $sq) => $sq->where(DB::raw('LOWER(username)'), 'like', "%{$lowerSearch}%"));
                });
            });
        }

        return $query;
    }

    /**
     * Stream baris data per chunk agar hemat memori dan memperbarui progres secara berkala.
     *
     * @param  Builder<Transaction>  $baseQuery
     * @param  list<string>  $columnKeys
     * @return Generator<int, list<string|int|float|null>>
     */
    protected function streamRows(Builder $baseQuery, array $columnKeys, TransactionExport $export): Generator
    {
        $lastId = 0;
        $processed = 0;

        while (true) {
            $chunk = (clone $baseQuery)
                ->where('transaction_id', '>', $lastId)
                ->limit(self::CHUNK_SIZE)
                ->get();

            if ($chunk->isEmpty()) {
                break;
            }

            foreach ($chunk as $transaction) {
                $lastId = (int) $transaction->transaction_id;
                $processed++;

                yield TransactionExportSchema::extractRow($transaction, $columnKeys);
            }

            TransactionExport::query()
                ->where('export_id', $export->export_id)
                ->update(['processed_rows' => $processed]);
        }
    }

    /**
     * Normalisasi struktur filter dari request yang tervalidasi.
     *
     * @param  array<string, mixed>  $validated
     * @return array{
     *     scope_mode: string,
     *     selected_ids: list<int>,
     *     statuses: list<string>,
     *     source_type: ?string,
     *     date_from: ?string,
     *     date_to: ?string,
     *     search: ?string
     * }
     */
    protected function normalizeFilters(array $validated): array
    {
        $scopeMode = ($validated['scope_mode'] ?? 'filtered') === 'selected' ? 'selected' : 'filtered';

        $selectedIds = [];
        if ($scopeMode === 'selected' && is_array($validated['selected_ids'] ?? null)) {
            $selectedIds = array_values(array_unique(array_filter(
                array_map('intval', $validated['selected_ids']),
                static fn (int $id): bool => $id > 0
            )));
        }

        if ($scopeMode === 'selected' && ! empty($selectedIds)) {
            return [
                'scope_mode' => 'selected',
                'selected_ids' => $selectedIds,
                'statuses' => [],
                'source_type' => null,
                'date_from' => null,
                'date_to' => null,
                'search' => null,
            ];
        }

        $statuses = [];
        if (is_array($validated['statuses'] ?? null)) {
            $allowed = array_keys(TransactionExportSchema::statusOptions());
            foreach ($validated['statuses'] as $code) {
                $upper = strtoupper(trim((string) $code));
                if (in_array($upper, $allowed, true)) {
                    $statuses[] = $upper;
                }
            }
            $statuses = array_values(array_unique($statuses));
        }

        $sourceType = strtoupper(trim((string) ($validated['source_type'] ?? '')));
        $dateFrom = trim((string) ($validated['date_from'] ?? ''));
        $dateTo = trim((string) ($validated['date_to'] ?? ''));
        $search = trim((string) ($validated['search'] ?? ''));

        return [
            'scope_mode' => 'filtered',
            'selected_ids' => [],
            'statuses' => $statuses,
            'source_type' => in_array($sourceType, ['MARKETPLACE', 'FORUM'], true) ? $sourceType : null,
            'date_from' => $dateFrom !== '' ? $dateFrom : null,
            'date_to' => $dateTo !== '' ? $dateTo : null,
            'search' => $search !== '' ? $search : null,
        ];
    }
}
