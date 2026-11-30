<?php

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Services\Payment\MidtransPaymentGateway;
use App\Services\Payment\SandboxPaymentGateway;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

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
        //
    }
}
