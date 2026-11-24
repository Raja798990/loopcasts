<?php

namespace App\Providers;

use App\Payments\FakeGateway;
use App\Payments\MollieGateway;
use App\Payments\PaymentGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, function ($app) {
            $fake = config('payments.gateway') === 'fake' && ! $app->environment('production');

            return $fake ? new FakeGateway : new MollieGateway;
        });
    }

    public function boot(): void
    {
        //
    }
}
