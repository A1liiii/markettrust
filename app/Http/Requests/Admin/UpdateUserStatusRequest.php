<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdmin() && $this->user()?->isActive());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'account_status' => ['required', 'string', 'in:ACTIVE,SUSPENDED'],
            'note' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'account_status.required' => 'Status akun tujuan wajib dipilih.',
            'account_status.in' => 'Status akun tujuan tidak valid.',
            'note.required' => 'Alasan perubahan status akun wajib diisi.',
            'note.min' => 'Alasan perubahan status akun minimal 5 karakter.',
            'note.max' => 'Alasan perubahan status akun maksimal 500 karakter.',
        ];
    }
}
