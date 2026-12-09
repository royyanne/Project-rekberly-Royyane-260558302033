<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'phone', 'default_address', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isSeller(): bool
    {
        return $this->role === UserRole::Seller;
    }

    public function isBuyer(): bool
    {
        return $this->role === UserRole::Buyer;
    }

    /**
     * Invalidate active database sessions for this user and optionally rotate remember_token.
     */
    public function invalidateSessions(?string $exceptSessionId = null, bool $rotateRememberToken = true): void
    {
        if ($rotateRememberToken) {
            $this->forceFill([
                'remember_token' => Str::random(60),
            ])->saveQuietly();
        }

        if (config('session.driver') === 'database') {
            $query = DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $this->id);

            if ($exceptSessionId !== null && $exceptSessionId !== '') {
                $query->where('id', '!=', $exceptSessionId);
            }

            $query->delete();
        }
    }

    public function sellerTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'seller_id');
    }

    public function buyerTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'buyer_id');
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(UserBankAccount::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function unreadAppNotificationsCount(): int
    {
        return $this->appNotifications()->whereNull('read_at')->count();
    }

    public function supportMessages(): HasMany
    {
        return $this->hasMany(SupportMessage::class, 'user_id');
    }

    public function unreadSupportMessagesCount(): int
    {
        return $this->supportMessages()->where('is_read_by_user', false)->count();
    }

    public function openedDisputes(): HasMany
    {
        return $this->hasMany(Dispute::class, 'opened_by');
    }

    public function adminLogs(): HasMany
    {
        return $this->hasMany(AdminLog::class, 'admin_id');
    }

    public function sellerReviews(): HasMany
    {
        return $this->hasMany(SellerReview::class, 'seller_id');
    }

    /**
     * @var array{average_rating: float|null, review_count: int, completed_count: int}|null
     */
    private ?array $cachedSellerTrustSummary = null;

    /**
     * @return array{average_rating: float|null, review_count: int, completed_count: int}
     */
    public function sellerTrustSummary(): array
    {
        if ($this->cachedSellerTrustSummary !== null) {
            return $this->cachedSellerTrustSummary;
        }

        $reviewStats = $this->sellerReviews()
            ->selectRaw('COUNT(*) as review_count, AVG(rating) as average_rating')
            ->first();

        $reviewCount = (int) ($reviewStats->review_count ?? 0);
        $averageRating = $reviewCount > 0 && $reviewStats->average_rating !== null
            ? round((float) $reviewStats->average_rating, 1)
            : null;

        $completedCount = $this->sellerTransactions()
            ->where('status', TransactionStatus::Completed)
            ->count();

        return $this->cachedSellerTrustSummary = [
            'average_rating' => $averageRating,
            'review_count' => $reviewCount,
            'completed_count' => $completedCount,
        ];
    }
}
