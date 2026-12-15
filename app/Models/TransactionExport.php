<?php

namespace App\Models;

use App\Support\AdminLabelFormatter;
use Database\Factories\TransactionExportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TransactionExport extends Model
{
    /** @use HasFactory<TransactionExportFactory> */
    use HasFactory;

    protected $table = 'transaction_exports';

    protected $primaryKey = 'export_id';

    public const STATUS_QUEUED = 'QUEUED';

    public const STATUS_PROCESSING = 'PROCESSING';

    public const STATUS_COMPLETED = 'COMPLETED';

    public const STATUS_FAILED = 'FAILED';

    public const FORMAT_CSV = 'csv';

    public const FORMAT_XLSX = 'xlsx';

    protected $fillable = [
        'requested_by',
        'format',
        'status',
        'filters',
        'selected_columns',
        'total_rows',
        'processed_rows',
        'file_disk',
        'file_path',
        'file_name',
        'file_size',
        'error_message',
        'started_at',
        'completed_at',
        'failed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'selected_columns' => 'array',
            'total_rows' => 'integer',
            'processed_rows' => 'integer',
            'file_size' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by', 'user_id');
    }

    public function isQueued(): bool
    {
        return $this->status === self::STATUS_QUEUED;
    }

    public function isProcessing(): bool
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    public function isInProgress(): bool
    {
        return in_array($this->status, [self::STATUS_QUEUED, self::STATUS_PROCESSING], true);
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function progressPercentage(): int
    {
        if ($this->isCompleted()) {
            return 100;
        }

        if ($this->isQueued()) {
            return 0;
        }

        $total = (int) ($this->total_rows ?? 0);
        if ($total <= 0) {
            return $this->isProcessing() ? 15 : 0;
        }

        $ratio = (int) floor(((int) $this->processed_rows / $total) * 100);

        return max(5, min(99, $ratio));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_QUEUED => 'Dalam Antrean',
            self::STATUS_PROCESSING => 'Memproses Data',
            self::STATUS_COMPLETED => 'Siap Diunduh',
            self::STATUS_FAILED => 'Gagal Diproses',
            default => AdminLabelFormatter::humanizeCode($this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_QUEUED => 'bg-slate-100 text-slate-700 border-slate-200',
            self::STATUS_PROCESSING => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            self::STATUS_COMPLETED => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::STATUS_FAILED => 'bg-rose-50 text-rose-800 border-rose-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    public function formatLabel(): string
    {
        return match (strtolower((string) $this->format)) {
            self::FORMAT_XLSX => 'Excel (.xlsx)',
            self::FORMAT_CSV => 'CSV (.csv)',
            default => strtoupper((string) $this->format),
        };
    }

    public function columnCount(): int
    {
        return is_array($this->selected_columns) ? count($this->selected_columns) : 0;
    }

    public function formattedFileSize(): string
    {
        $bytes = (int) ($this->file_size ?? 0);
        if ($bytes <= 0) {
            return '-';
        }

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return number_format($bytes / 1048576, 2, ',', '.').' MB';
    }

    public function scopeSummary(): string
    {
        $filters = is_array($this->filters) ? $this->filters : [];
        $parts = [];

        $selectedIds = $filters['selected_ids'] ?? [];
        if (is_array($selectedIds) && count($selectedIds) > 0) {
            return count($selectedIds).' transaksi terpilih secara manual';
        }

        $statuses = $filters['statuses'] ?? [];
        if (is_array($statuses) && count($statuses) > 0) {
            $labels = array_map(
                static fn (string $code): string => match ($code) {
                    'ACTIVE_ESCROW' => 'Transaksi Berjalan',
                    'FAILED' => 'Pencairan Bermasalah',
                    default => AdminLabelFormatter::transactionStatus($code),
                },
                $statuses
            );
            $parts[] = 'Status: '.implode(', ', array_slice($labels, 0, 2)).(count($labels) > 2 ? ' +'.(count($labels) - 2) : '');
        }

        if (! empty($filters['source_type'])) {
            $parts[] = 'Sumber: '.($filters['source_type'] === 'MARKETPLACE' ? 'Marketplace' : 'Forum Diskusi');
        }

        if (! empty($filters['date_from']) || ! empty($filters['date_to'])) {
            $from = $filters['date_from'] ?: 'Awal';
            $to = $filters['date_to'] ?: 'Sekarang';
            $parts[] = "Periode: {$from} s.d. {$to}";
        }

        if (! empty($filters['search'])) {
            $parts[] = 'Kata kunci: "'.$filters['search'].'"';
        }

        if (empty($parts)) {
            return 'Seluruh transaksi';
        }

        return implode(' • ', $parts);
    }

    public function hasStoredFile(): bool
    {
        if (empty($this->file_path)) {
            return false;
        }

        $disk = $this->file_disk ?: 'local';

        return Storage::disk($disk)->exists($this->file_path);
    }

    public function deleteStoredFile(): void
    {
        if (empty($this->file_path)) {
            return;
        }

        $disk = $this->file_disk ?: 'local';
        if (Storage::disk($disk)->exists($this->file_path)) {
            Storage::disk($disk)->delete($this->file_path);
        }
    }
}
