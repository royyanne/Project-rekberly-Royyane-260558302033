<?php

namespace App\Services;

use App\Mail\BuyerTransactionNotificationMail;
use App\Models\AppNotification;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Notification\WhatsAppNotificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationService
{
    /**
     * Event types that trigger external Email & WhatsApp notifications for Buyers.
     *
     * @var list<string>
     */
    private const BUYER_EXTERNAL_EVENT_TYPES = [
        'transaction_invitation',
        'payment_verifying',
        'payment_paid',
        'payment_rejected',
        'order_shipped',
        'transaction_completed',
        'dispute_opened',
        'dispute_resolved',
    ];

    public function __construct(
        public WhatsAppNotificationService $whatsAppService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function send(User $user, string $type, string $title, string $message, ?string $actionUrl = null, array $data = []): AppNotification
    {
        $notification = AppNotification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'data' => $data,
        ]);

        if ($user->isBuyer() && in_array($type, self::BUYER_EXTERNAL_EVENT_TYPES, true)) {
            $this->dispatchBuyerExternalNotifications($user, $title, $message, $actionUrl, $data);
        }

        return $notification;
    }

    /**
     * @param  iterable<User>  $users
     * @param  array<string, mixed>  $data
     */
    public function sendToMany(iterable $users, string $type, string $title, string $message, ?string $actionUrl = null, array $data = []): void
    {
        foreach ($users as $user) {
            $this->send($user, $type, $title, $message, $actionUrl, $data);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function dispatchBuyerExternalNotifications(
        User $buyer,
        string $title,
        string $message,
        ?string $actionUrl,
        array $data,
    ): void {
        $transaction = isset($data['transaction_id'])
            ? Transaction::query()->find($data['transaction_id'])
            : null;

        if ((bool) config('rekberly.email_notifications_enabled', true) && $buyer->email) {
            try {
                Mail::to($buyer->email)->send(
                    new BuyerTransactionNotificationMail($title, $message, $actionUrl, $transaction),
                );
            } catch (Throwable $exception) {
                Log::error('[REKBERLY Email Notification Failed]', [
                    'user_id' => $buyer->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if ($buyer->phone) {
            $waLines = [
                "*[REKBERLY] {$title}*",
            ];

            if ($transaction) {
                $waLines[] = "Transaksi: {$transaction->code} ({$transaction->title})";
                $waLines[] = "Total: {$transaction->formattedTotalAmount()}";
            }

            $waLines[] = $message;

            if ($actionUrl) {
                $waLines[] = "Detail: {$actionUrl}";
            }

            $this->whatsAppService->send($buyer->phone, implode("\n", $waLines));
        }
    }
}
