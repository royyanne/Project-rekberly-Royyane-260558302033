<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'code',
    'invitation_token',
    'seller_id',
    'buyer_id',
    'buyer_name',
    'buyer_email',
    'buyer_phone',
    'title',
    'description',
    'terms',
    'shipping_address',
    'amount',
    'fee_amount',
    'fee_bearer',
    'total_amount',
    'status',
    'approval_deadline',
    'payment_deadline',
    'approved_at',
    'rejected_at',
    'rejection_reason',
    'paid_at',
    'processing_started_at',
    'shipped_at',
    'auto_complete_at',
    'auto_complete_reminder_sent_at',
    'completed_at',
    'cancelled_at',
    'cancellation_reason',
    'expired_at',
    'disputed_at',
    'refunded_at',
    'payment_reminder_sent_at',
])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'fee_bearer' => 'buyer',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'status' => TransactionStatus::class,
            'approval_deadline' => 'datetime',
            'payment_deadline' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'paid_at' => 'datetime',
            'processing_started_at' => 'datetime',
            'shipped_at' => 'datetime',
            'auto_complete_at' => 'datetime',
            'auto_complete_reminder_sent_at' => 'datetime',
            'payment_reminder_sent_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expired_at' => 'datetime',
            'disputed_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id')->withTrashed();
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id')->withTrashed();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function confirmation(): HasOne
    {
        return $this->hasOne(Confirmation::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class);
    }

    public function activeDispute(): HasOne
    {
        return $this->hasOne(Dispute::class)->latestOfMany();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TransactionMessage::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(StatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(SellerReview::class);
    }

    public function isApprovalExpired(): bool
    {
        return $this->status === TransactionStatus::WaitingBuyer
            && $this->approval_deadline->isPast();
    }

    public function isPaymentExpired(): bool
    {
        return $this->status === TransactionStatus::WaitingPayment
            && $this->payment_deadline->isPast();
    }

    public function formattedAmount(): string
    {
        return 'Rp '.number_format((float) $this->amount, 0, ',', '.');
    }

    public function formattedTotalAmount(): string
    {
        return 'Rp '.number_format((float) $this->total_amount, 0, ',', '.');
    }

    public function buyerFeeShare(): float
    {
        return max(0.0, round((float) $this->total_amount - (float) $this->amount, 2));
    }

    public function sellerFeeShare(): float
    {
        return max(0.0, round((float) $this->fee_amount - $this->buyerFeeShare(), 2));
    }

    public function sellerNetAmount(): float
    {
        return max(0.0, round((float) $this->total_amount - (float) $this->fee_amount, 2));
    }

    public function resolvedFeeBearer(): string
    {
        $stored = is_string($this->fee_bearer) ? $this->fee_bearer : 'buyer';

        if (in_array($stored, ['seller', 'split'], true)) {
            return $stored;
        }

        if ((float) $this->fee_amount > 0) {
            $buyerShare = $this->buyerFeeShare();

            if ($buyerShare <= 0.0) {
                return 'seller';
            }

            if ($buyerShare < round((float) $this->fee_amount, 2)) {
                return 'split';
            }
        }

        return 'buyer';
    }

    public function feeBearerLabel(): string
    {
        return match ($this->resolvedFeeBearer()) {
            'seller' => 'Ditanggung Penjual',
            'split' => 'Dibagi Dua (50:50)',
            default => 'Ditanggung Pembeli',
        };
    }

    public function formattedFeeAmount(): string
    {
        return 'Rp '.number_format((float) $this->fee_amount, 0, ',', '.');
    }

    public function formattedSellerNetAmount(): string
    {
        return 'Rp '.number_format($this->sellerNetAmount(), 0, ',', '.');
    }

    public function maskedBuyerEmail(): string
    {
        $email = trim((string) $this->buyer_email);

        if ($email === '' || ! str_contains($email, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, 1);

        return $visible.'***@'.$domain;
    }

    public function invitationUrl(): string
    {
        return route('transactions.invitation', ['token' => $this->invitation_token]);
    }
}
