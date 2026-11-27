<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant;

use NSilver\ClickMerchant\Http\ClickHttpClient;
use NSilver\ClickMerchant\Resources\InvoiceResource;
use NSilver\ClickMerchant\Resources\PaymentResource;

final readonly class ClickMerchant
{
    public function __construct(
        private ClickHttpClient $client
    ) {}

    public function invoices(): InvoiceResource
    {
        return new InvoiceResource($this->client);
    }

    public function payments(): PaymentResource
    {
        return new PaymentResource($this->client);
    }
}
