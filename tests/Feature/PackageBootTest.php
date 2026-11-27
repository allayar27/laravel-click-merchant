<?php

declare(strict_types=1);

namespace Tests\Feature;

use NSilver\ClickMerchant\ClickMerchant;
use NSilver\ClickMerchant\ClickMerchantServiceProvider;
use NSilver\ClickMerchant\Resources\InvoiceResource;
use NSilver\ClickMerchant\Resources\PaymentResource;
use Tests\TestCase;

final class PackageBootTest extends TestCase
{
    public function test_it_registers_service_provider(): void
    {
        $providers = $this->app->getLoadedProviders();

        $this->assertArrayHasKey(
            ClickMerchantServiceProvider::class,
            $providers
        );
    }

    public function test_it_merges_package_configuration(): void
    {
        $config = config('click-merchant');

        $this->assertIsArray($config);

        $this->assertArrayHasKey(
            'base_url',
            $config
        );
    }

    public function test_it_resolves_click_merchant(): void
    {
        $click = app(ClickMerchant::class);

        $this->assertInstanceOf(
            ClickMerchant::class,
            $click
        );

        $this->assertInstanceOf(
            InvoiceResource::class,
            $click->invoices()
        );

        $this->assertInstanceOf(
            PaymentResource::class,
            $click->payments()
        );
    }
}
