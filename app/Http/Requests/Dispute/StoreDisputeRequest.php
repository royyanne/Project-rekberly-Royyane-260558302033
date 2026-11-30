<?php

namespace App\Http\Requests\Dispute;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::in([
                'Barang tidak dikirim',
                'Barang tidak sesuai deskripsi',
                'Barang rusak',
                'Barang tidak diterima',
                'Masalah lainnya',
            ])],
            'description' => ['required', 'string', 'min:15', 'max:5000'],
            'evidences' => ['nullable', 'array', 'max:5'],
            'evidences.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ];
    }
}
