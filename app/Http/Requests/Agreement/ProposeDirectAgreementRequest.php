<?php

namespace App\Http\Requests\Agreement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProposeDirectAgreementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $currentUserId = auth()->id();

        return [
            'target_user_id' => [
                'required',
                'integer',
                'exists:users,user_id',
                function (string $attribute, mixed $value, \Closure $fail) use ($currentUserId): void {
                    if ((int) $value === (int) $currentUserId) {
                        $fail('Anda tidak dapat membuat kesepakatan dengan akun Anda sendiri.');
                    }
                },
            ],
            'role' => ['required', 'string', 'in:BUYER,SELLER,buyer,seller'],
            'variant_id' => ['required', 'integer', 'exists:product_variants,variant_id'],
            'item_title' => ['required', 'string', 'min:3', 'max:150'],
            'item_description' => ['required', 'string', 'min:5', 'max:2000'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'base_price' => ['required', 'numeric', 'min:5000'],
            'fee_type' => ['required', 'string', 'in:EXCLUDE,INCLUDE,exclude,include'],
            'delivery_method' => ['required', 'string', 'in:INSTANT,DIRECT_CHAT'],
            'delivery_within_minutes' => ['required', 'integer', 'min:1', 'max:10080'],
            'agreement_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Custom message for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target_user_id.required' => 'Pihak lawan transaksi wajib dipilih.',
            'target_user_id.exists' => 'Pengguna yang dipilih tidak terdaftar di MarketTrust.',
            'role.required' => 'Pilihan peran sebagai Pembeli atau Penjual wajib ditentukan.',
            'role.in' => 'Peran tidak valid. Pilih Pembeli atau Penjual.',
            'variant_id.required' => 'Varian produk digital wajib dipilih.',
            'variant_id.exists' => 'Varian produk digital tidak ditemukan dalam katalog.',
            'item_title.required' => 'Judul item kesepakatan wajib diisi.',
            'item_title.min' => 'Judul item kesepakatan minimal 3 karakter.',
            'item_title.max' => 'Judul item kesepakatan maksimal 150 karakter.',
            'item_description.required' => 'Rincian deskripsi spesifikasi item wajib diisi.',
            'base_price.required' => 'Harga dasar transaksi wajib diisi.',
            'base_price.min' => 'Harga dasar transaksi minimal Rp 5.000.',
            'fee_type.required' => 'Mode pembebanan fee wajib ditentukan.',
            'fee_type.in' => 'Mode pembebanan fee harus EXCLUDE atau INCLUDE.',
            'delivery_method.required' => 'Metode penyerahan item wajib dipilih.',
            'delivery_within_minutes.required' => 'Batas waktu estimasi penyerahan wajib diisi.',
            'delivery_within_minutes.min' => 'Batas waktu estimasi penyerahan minimal 1 menit.',
            'delivery_within_minutes.max' => 'Batas waktu estimasi penyerahan maksimal 10.080 menit (7 hari).',
        ];
    }
}
