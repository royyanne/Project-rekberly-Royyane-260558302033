<?php

namespace App\Livewire;

use App\Models\AppNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

class NotificationBell extends Component
{
    #[On('connection-restored')]
    public function syncOnReconnect(): void
    {
        // Re-render automatically fetches fresh unread count and notifications from DB
    }

    public function markRead(int $notificationId): mixed
    {
        $user = Auth::user();

        if (! $user) {
            return null;
        }

        $notification = AppNotification::query()->findOrFail($notificationId);

        Gate::authorize('update', $notification);

        if (! $notification->isRead()) {
            $notification->update(['read_at' => now()]);
        }

        if ($notification->action_url && $this->isSafeRedirectUrl($notification->action_url)) {
            return $this->redirect($notification->action_url);
        }

        return null;
    }

    public function markAllRead(): void
    {
        $user = Auth::user();

        if (! $user) {
            return;
        }

        $user->appNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function render(): View
    {
        $user = Auth::user();

        $unreadCount = $user
            ? $user->appNotifications()->whereNull('read_at')->count()
            : 0;

        $latestNotifications = $user
            ? $user->appNotifications()->latest()->limit(6)->get()
            : collect();

        return view('livewire.notification-bell', [
            'unreadCount' => $unreadCount,
            'latestNotifications' => $latestNotifications,
        ]);
    }

    private function isSafeRedirectUrl(string $url): bool
    {
        $trimmed = trim($url);

        if ($trimmed === '') {
            return false;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return true;
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $targetHost = parse_url($trimmed, PHP_URL_HOST);

        return is_string($appHost) && is_string($targetHost) && strcasecmp($appHost, $targetHost) === 0;
    }
}
