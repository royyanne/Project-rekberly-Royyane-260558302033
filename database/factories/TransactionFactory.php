<?php

namespace Database\Factories;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->numberBetween(100000, 5000000);

        return [
            'code' => 'RKB-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'invitation_token' => Str::random(64),
            'seller_id' => User::factory()->seller(),
            'buyer_id' => null,
            'buyer_name' => fake()->name(),
            'buyer_email' => fake()->safeEmail(),
            'buyer_phone' => '08'.fake()->numerify('##########'),
            'title' => fake()->words(4, true),
            'description' => fake()->paragraph(),
            'terms' => 'Barang harus sesuai deskripsi dan dikirim dengan packing aman.',
            'amount' => $amount,
            'fee_amount' => 0,
            'fee_bearer' => 'buyer',
            'total_amount' => $amount,
            'status' => TransactionStatus::WaitingBuyer,
            'approval_deadline' => now()->addDays(2),
            'payment_deadline' => now()->addDays(4),
        ];
    }
}
