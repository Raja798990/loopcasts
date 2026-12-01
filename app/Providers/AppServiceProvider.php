<?php

namespace App\Providers;

use App\Payments\FakeGateway;
use App\Payments\MollieGateway;
use App\Payments\PaymentGateway;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
        // /up (used by the n8n uptime check) also fails when the database is unreachable,
        // not only when PHP is down: a site without its database is down for customers too.
        Event::listen(DiagnosingHealth::class, fn () => DB::select('select 1'));
    }
}
