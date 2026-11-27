<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant;

use Illuminate\Support\ServiceProvider;
use NSilver\ClickMerchant\Auth\AuthSigner;
use NSilver\ClickMerchant\Http\ClickHttpClient;

final class ClickMerchantServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/click-merchant.php', 'click-merchant');

        $this->app->singleton(
            ClickHttpClient::class,
            fn () => new ClickHttpClient(
                signer: $this->app->make(AuthSigner::class),
                config: config('click-merchant')
            )
        );

        $this->app->singleton(
            ClickMerchant::class,
            fn () => new ClickMerchant(
                $this->app->make(ClickHttpClient::class)
            )
        );
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/click-merchant.php' => config_path('click-merchant.php'),
        ], 'click-merchant-config');
    }
}
