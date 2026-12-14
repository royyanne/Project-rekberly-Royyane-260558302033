<?php

namespace App\Models;

use App\Enums\PayoutStatus;
use App\Enums\PayoutType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'transaction_id',
    'recipient_id',
    'bank_account_id',
    'amount',
    'type',
    'status',
    'reference',
    'notes',
    'proof_path',
    'processed_by',
    'processed_at',
    'recipient_confirmed_at',
    'recipient_confirmation_notes',
    'recipient_reported_at',
    'recipient_report_reason',
])]
class Payout extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'type' => PayoutType::class,
            'status' => PayoutStatus::class,
            'processed_at' => 'datetime',
            'recipient_confirmed_at' => 'datetime',
            'recipient_reported_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class)->withTrashed();
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id')->withTrashed();
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(UserBankAccount::class, 'bank_account_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by')->withTrashed();
    }

    public function formattedAmount(): string
    {
        return 'Rp '.number_format((float) $this->amount, 0, ',', '.');
    }

    public function isConfirmedByRecipient(): bool
    {
        return $this->recipient_confirmed_at !== null;
    }

    public function isReportedByRecipient(): bool
    {
        return $this->recipient_reported_at !== null && $this->recipient_confirmed_at === null;
    }
}
