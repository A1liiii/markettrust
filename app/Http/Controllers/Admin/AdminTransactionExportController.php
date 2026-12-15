<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTransactionExportRequest;
use App\Models\TransactionExport;
use App\Services\TransactionExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminTransactionExportController extends Controller
{
    public function __construct(
        protected TransactionExportService $exportService
    ) {}

    /**
     * Jadwalkan pekerjaan ekspor data transaksi baru ke dalam antrean (queue).
     */
    public function store(StoreTransactionExportRequest $request): JsonResponse|RedirectResponse
    {
        $export = $this->exportService->requestExport($request->user(), $request->validated());
        $export->refresh();
        $export->load('requester');

        $message = $export->isCompleted()
            ? 'Ekspor data transaksi selesai diproses dan berkas sudah siap diunduh.'
            : 'Permintaan ekspor data transaksi telah dimasukkan ke antrean latar belakang.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'export' => $this->serializeExport($export),
            ], 202);
        }

        return redirect()
            ->route('admin.transactions.index', ['tab' => 'all'])
            ->with('success', $message);
    }

    /**
     * Kembalikan daftar 10 riwayat & status ekspor transaksi terbaru untuk polling UI.
     */
    public function status(): JsonResponse
    {
        $exports = TransactionExport::query()
            ->with('requester')
            ->latest('export_id')
            ->limit(10)
            ->get();

        $serialized = $exports->map(fn (TransactionExport $export): array => $this->serializeExport($export))->values();

        return response()->json([
            'exports' => $serialized,
            'has_active' => $exports->contains(fn (TransactionExport $export): bool => $export->isInProgress()),
            'active_count' => $exports->filter(fn (TransactionExport $export): bool => $export->isInProgress())->count(),
        ]);
    }

    /**
     * Unduh berkas hasil ekspor yang tersimpan di penyimpanan privat.
     */
    public function download(TransactionExport $export): StreamedResponse|RedirectResponse
    {
        if (! $export->isCompleted() || ! $export->hasStoredFile()) {
            return redirect()
                ->route('admin.transactions.index', ['tab' => 'all'])
                ->with('error', 'Berkas ekspor belum siap diunduh atau sudah dihapus.');
        }

        $disk = $export->file_disk ?: 'local';
        $contentType = $export->format === TransactionExport::FORMAT_CSV
            ? 'text/csv; charset=UTF-8'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return Storage::disk($disk)->download(
            (string) $export->file_path,
            (string) ($export->file_name ?: 'transaksi-markettrust.'.$export->format),
            ['Content-Type' => $contentType]
        );
    }

    /**
     * Hapus riwayat dan berkas ekspor yang sudah tidak diperlukan.
     */
    public function destroy(Request $request, TransactionExport $export): JsonResponse|RedirectResponse
    {
        if ($export->isProcessing()) {
            $errorMsg = 'Ekspor sedang diproses oleh antrean dan tidak dapat dihapus saat ini.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $errorMsg], 409);
            }

            return redirect()
                ->route('admin.transactions.index', ['tab' => 'all'])
                ->with('error', $errorMsg);
        }

        $export->deleteStoredFile();
        $export->delete();

        $successMsg = 'Riwayat dan berkas ekspor transaksi berhasil dihapus.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $successMsg]);
        }

        return redirect()
            ->route('admin.transactions.index', ['tab' => 'all'])
            ->with('success', $successMsg);
    }

    /**
     * Format objek TransactionExport menjadi payload JSON rapi untuk tampilan admin.
     *
     * @return array<string, mixed>
     */
    protected function serializeExport(TransactionExport $export): array
    {
        return [
            'export_id' => $export->export_id,
            'format' => strtolower((string) $export->format),
            'format_label' => $export->formatLabel(),
            'status' => $export->status,
            'status_label' => $export->statusLabel(),
            'status_badge_class' => $export->statusBadgeClass(),
            'is_in_progress' => $export->isInProgress(),
            'is_completed' => $export->isCompleted(),
            'is_failed' => $export->isFailed(),
            'progress_percentage' => $export->progressPercentage(),
            'total_rows' => $export->total_rows,
            'processed_rows' => $export->processed_rows,
            'columns_count' => $export->columnCount(),
            'scope_summary' => $export->scopeSummary(),
            'file_name' => $export->file_name,
            'file_size_label' => $export->formattedFileSize(),
            'error_message' => $export->error_message,
            'requester_username' => $export->requester?->username ?? 'Administrator',
            'created_at_label' => $export->created_at?->format('d M Y, H:i') ?? '-',
            'download_url' => $export->isCompleted() && $export->hasStoredFile()
                ? route('admin.transactions.exports.download', $export)
                : null,
            'delete_url' => ! $export->isProcessing()
                ? route('admin.transactions.exports.destroy', $export)
                : null,
        ];
    }
}
