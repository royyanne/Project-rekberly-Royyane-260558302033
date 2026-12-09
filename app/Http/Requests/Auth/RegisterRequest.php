<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->whereNull('deleted_at'),
            ],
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
            'role' => ['required', 'string', Rule::in([UserRole::Seller->value, UserRole::Buyer->value])],
            'password' => ['required', 'confirmed', 'max:72', Password::min(8)->letters()->numbers()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.in' => 'Role hanya dapat dipilih sebagai Penjual atau Pembeli.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan gunakan email lain atau login.',
        ];
    }
}
