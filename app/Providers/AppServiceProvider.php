<?php

namespace App\Providers;

use App\Domain\Cart\MergeGuestCart;
use App\Domain\Payments\Mpesa\MpesaGateway;
use App\Domain\Payments\PaymentGateway;
use App\Support\Sms\SmsSender;
use App\View\Composers\StorefrontComposer;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, MpesaGateway::class);
        $this->app->bind(SmsSender::class, fn ($app) => $app->make(config('shop.sms_sender')));
    }

    public function boot(): void
    {
        // Surfaces N+1 queries while developing and testing.
        Model::preventLazyLoading(! app()->isProduction());

        View::composer('components.layouts.storefront', StorefrontComposer::class);

        Event::listen(Login::class, MergeGuestCart::class);
    }
}
