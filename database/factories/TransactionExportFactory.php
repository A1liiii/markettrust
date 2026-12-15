<?php

namespace Database\Factories;

use App\Models\TransactionExport;
use App\Models\User;
use App\Support\TransactionExportSchema;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransactionExport>
 */
class TransactionExportFactory extends Factory
{
    protected $model = TransactionExport::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requested_by' => User::factory(),
            'format' => TransactionExport::FORMAT_XLSX,
            'status' => TransactionExport::STATUS_QUEUED,
            'filters' => [
                'scope_mode' => 'filtered',
                'selected_ids' => [],
                'statuses' => [],
                'source_type' => null,
                'date_from' => null,
                'date_to' => null,
                'search' => null,
            ],
            'selected_columns' => TransactionExportSchema::defaultColumnKeys(),
            'total_rows' => null,
            'processed_rows' => 0,
            'file_disk' => 'local',
            'file_path' => null,
            'file_name' => null,
            'file_size' => null,
            'error_message' => null,
            'started_at' => null,
            'completed_at' => null,
            'failed_at' => null,
        ];
    }

    public function processing(int $totalRows = 100, int $processedRows = 40): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TransactionExport::STATUS_PROCESSING,
            'total_rows' => $totalRows,
            'processed_rows' => $processedRows,
            'started_at' => now()->subSeconds(5),
        ]);
    }

    public function completed(int $totalRows = 25, string $format = TransactionExport::FORMAT_XLSX): static
    {
        $extension = $format === TransactionExport::FORMAT_CSV ? 'csv' : 'xlsx';

        return $this->state(fn (array $attributes): array => [
            'format' => $format,
            'status' => TransactionExport::STATUS_COMPLETED,
            'total_rows' => $totalRows,
            'processed_rows' => $totalRows,
            'file_path' => 'exports/transactions/sample-export.'.$extension,
            'file_name' => 'transaksi-markettrust-sample.'.$extension,
            'file_size' => 2048,
            'started_at' => now()->subSeconds(10),
            'completed_at' => now(),
        ]);
    }

    public function failed(string $reason = 'Gagal menulis berkas ekspor.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TransactionExport::STATUS_FAILED,
            'error_message' => $reason,
            'started_at' => now()->subSeconds(10),
            'failed_at' => now(),
        ]);
    }
}
