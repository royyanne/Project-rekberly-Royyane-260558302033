<?php

namespace App\Http\Requests\Seller;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSeller() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'amount' => ['required', 'numeric', 'min:1000', 'max:1000000000'],
            'fee_bearer' => ['nullable', 'string', 'in:buyer,seller,split'],
            'buyer_name' => ['required', 'string', 'max:255'],
            'buyer_email' => [
                'required',
                'email',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $sellerEmail = (string) ($this->user()?->email ?? '');

                    if ($sellerEmail !== '' && strcasecmp((string) $value, $sellerEmail) === 0) {
                        $fail('Email pembeli tidak boleh sama dengan email akun penjual Anda sendiri.');
                    }
                },
            ],
            'buyer_phone' => ['nullable', 'string', 'max:30'],
            'approval_deadline' => ['required', 'date', 'after:now'],
            'payment_deadline' => ['required', 'date', 'after:approval_deadline'],
            'terms' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.min' => 'Nominal transaksi minimal Rp 1.000.',
            'approval_deadline.after' => 'Batas waktu persetujuan harus setelah waktu saat ini.',
            'payment_deadline.after' => 'Batas waktu pembayaran harus setelah batas waktu persetujuan.',
        ];
    }
}
