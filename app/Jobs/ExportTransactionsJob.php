<?php

namespace App\Jobs;

use App\Models\TransactionExport;
use App\Services\TransactionExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ExportTransactionsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    public bool $failOnTimeout = true;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public int $exportId
    ) {}

    /**
     * Jalankan proses ekstraksi data transaksi ke berkas CSV atau XLSX.
     */
    public function handle(TransactionExportService $exportService): void
    {
        $export = TransactionExport::query()->find($this->exportId);
        if (! $export || $export->isCompleted()) {
            return;
        }

        $exportService->processExport($export);
    }

    /**
     * Tandai ekspor sebagai gagal apabila seluruh percobaan antrean tidak berhasil.
     */
    public function failed(?Throwable $exception): void
    {
        $message = $exception !== null
            ? Str::limit(trim($exception->getMessage()), 400)
            : 'Terjadi kesalahan internal saat memproses berkas ekspor transaksi.';

        Log::error('Gagal memproses ExportTransactionsJob', [
            'export_id' => $this->exportId,
            'error' => $message,
        ]);

        TransactionExport::query()
            ->where('export_id', $this->exportId)
            ->update([
                'status' => TransactionExport::STATUS_FAILED,
                'error_message' => $message !== '' ? $message : 'Gagal menghasilkan berkas ekspor.',
                'failed_at' => now(),
            ]);
    }
}
