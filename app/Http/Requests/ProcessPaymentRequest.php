<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcessPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isFinance() ?? false;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['pay', 'reject'])],
            'notes' => [
                Rule::requiredIf(fn () => $this->input('decision') === 'reject'),
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'notes.required' => 'Catatan wajib diisi saat menolak pembayaran.',
        ];
    }
}
