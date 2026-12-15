<?php

namespace App\Http\Requests\Admin;

use App\Support\TransactionExportSchema;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && strtoupper((string) $user->account_type) === 'ADMIN'
            && strtoupper((string) $user->account_status) === 'ACTIVE';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'format' => ['required', 'string', Rule::in(['csv', 'xlsx'])],
            'columns' => ['required', 'array', 'min:1'],
            'columns.*' => ['required', 'string', Rule::in(TransactionExportSchema::allColumnKeys())],
            'scope_mode' => ['nullable', 'string', Rule::in(['filtered', 'selected'])],
            'selected_ids' => ['nullable', 'array', 'required_if:scope_mode,selected'],
            'selected_ids.*' => ['integer', 'min:1'],
            'statuses' => ['nullable', 'array'],
            'statuses.*' => ['string', Rule::in(array_keys(TransactionExportSchema::statusOptions()))],
            'source_type' => ['nullable', 'string', Rule::in(['MARKETPLACE', 'FORUM'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'format.required' => 'Format berkas ekspor wajib dipilih.',
            'format.in' => 'Format berkas hanya mendukung Excel (.xlsx) atau CSV (.csv).',
            'columns.required' => 'Pilih minimal satu kolom data untuk diekstrak.',
            'columns.min' => 'Pilih minimal satu kolom data untuk diekstrak.',
            'columns.*.in' => 'Terdapat pilihan kolom yang tidak dikenali.',
            'selected_ids.required_if' => 'Pilih minimal satu transaksi pada tabel sebelum mengekspor data terpilih.',
            'statuses.*.in' => 'Terdapat filter status transaksi yang tidak valid.',
            'source_type.in' => 'Sumber transaksi hanya mendukung Marketplace atau Forum Diskusi.',
            'date_from.date' => 'Tanggal mulai tidak valid.',
            'date_to.date' => 'Tanggal selesai tidak valid.',
            'date_to.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'search.max' => 'Kata kunci pencarian maksimal 120 karakter.',
        ];
    }
}
