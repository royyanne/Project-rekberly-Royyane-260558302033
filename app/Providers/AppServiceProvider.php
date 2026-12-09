<?php

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\SupportMessage;
use App\Services\Payment\MidtransPaymentGateway;
use App\Services\Payment\SandboxPaymentGateway;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as IlluminateView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, function (Application $app): PaymentGatewayInterface {
            return match (config('rekberly.payment_gateway', 'sandbox')) {
                'midtrans' => $app->make(MidtransPaymentGateway::class),
                default => $app->make(SandboxPaymentGateway::class),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->isProduction() || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        View::composer('layouts.app', function (IlluminateView $view): void {
            $user = auth()->user();

            if (! $user) {
                $view->with([
                    'layoutUnreadCount' => 0,
                    'layoutUnreadSupportCount' => 0,
                    'layoutLatestNotifications' => collect(),
                    'layoutVerifyingPaymentsCount' => 0,
                ]);

                return;
            }

            $unreadCount = $user->unreadAppNotificationsCount();
            $latestNotifications = $user->appNotifications()->latest()->limit(5)->get();

            $unreadSupportCount = $user->isAdmin()
                ? SupportMessage::query()
                    ->where('is_read_by_admin', false)
                    ->whereHas('user', fn ($q) => $q->whereNull('deleted_at'))
                    ->distinct('user_id')
                    ->count('user_id')
                : $user->unreadSupportMessagesCount();

            $verifyingPaymentsCount = $user->isAdmin()
                ? Payment::query()->where('status', PaymentStatus::Verifying)->count()
                : 0;

            $view->with([
                'layoutUnreadCount' => $unreadCount,
                'layoutUnreadSupportCount' => $unreadSupportCount,
                'layoutLatestNotifications' => $latestNotifications,
                'layoutVerifyingPaymentsCount' => $verifyingPaymentsCount,
            ]);
        });
    }
}
