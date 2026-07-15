<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcessApprovalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isApprover() ?? false;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'notes' => [
                Rule::requiredIf(fn () => $this->input('action') === 'reject'),
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'notes.required' => 'Catatan wajib diisi saat menolak pengajuan.',
            'action.in' => 'Aksi tidak valid.',
        ];
    }
}
