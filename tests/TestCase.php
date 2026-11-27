<?php

declare(strict_types=1);

namespace Tests;

use NSilver\ClickMerchant\ClickMerchantServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app)
    {
        return [
            ClickMerchantServiceProvider::class,
        ];
    }
}
