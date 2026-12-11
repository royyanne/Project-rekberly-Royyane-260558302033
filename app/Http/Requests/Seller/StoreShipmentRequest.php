<?php

namespace App\Http\Requests\Seller;

use Illuminate\Foundation\Http\FormRequest;

class StoreShipmentRequest extends FormRequest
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
            'courier_name' => ['required', 'string', 'max:100'],
            'tracking_number' => ['required', 'string', 'max:100'],
            'shipped_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'courier_name.required' => 'Jasa pengiriman / media wajib diisi.',
            'tracking_number.required' => 'Nomor resi / referensi serah terima wajib diisi.',
            'shipped_date.required' => 'Tanggal kirim wajib diisi.',
            'shipped_date.date' => 'Format tanggal kirim tidak valid.',
        ];
    }
}
