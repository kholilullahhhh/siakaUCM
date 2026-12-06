<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class PaymentRecordRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'student_bill_id' => ['required', 'integer', 'exists:student_bills,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_at' => ['required', 'date'],
            'method' => ['nullable', 'string', 'max:50'],
            'reference_no' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('payment_records', 'reference_no')->ignore($this->route('payment_record')),
            ],
            'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_bill_id.required' => 'Tagihan wajib dipilih.',
            'amount.required' => 'Jumlah pembayaran wajib diisi.',
            'amount.min' => 'Jumlah pembayaran harus lebih dari 0.',
            'paid_at.required' => 'Tanggal pembayaran wajib diisi.',
            'reference_no.unique' => 'Nomor referensi pembayaran sudah digunakan.',
            'proof.max' => 'Bukti pembayaran maksimal 2 MB.',
        ];
    }
}
