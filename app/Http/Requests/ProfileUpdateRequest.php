<?php

namespace App\Http\Requests;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge([
                'email' => Str::lower(trim((string) $this->input('email'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();
        $emailChanged = $user !== null
            && $this->filled('email')
            && strcasecmp($user->email, (string) $this->input('email')) !== 0;

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $normalized = PhoneNumber::normalize((string) $value);
                    $length = strlen($normalized);

                    if ($length < 9 || $length > 16) {
                        $fail('Nomor WhatsApp tidak valid. Masukkan minimal 9 digit angka.');
                    }
                },
            ],
            'default_address' => ['nullable', 'string', 'max:1000'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id)->whereNull('deleted_at'),
            ],
            'current_password' => $emailChanged
                ? ['required', 'string', 'current_password']
                : ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Masukkan kata sandi saat ini untuk mengonfirmasi perubahan alamat email.',
        ];
    }
}
