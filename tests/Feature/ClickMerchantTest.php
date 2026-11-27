<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use NSilver\ClickMerchant\ClickMerchant;
use NSilver\ClickMerchant\DTO\Requests\CreateInvoiceData;
use NSilver\ClickMerchant\DTO\Responses\InvoiceResponse;
use Tests\TestCase;

class ClickMerchantTest extends TestCase
{
    public function test_it_creates_invoice(): void
    {
        config()->set('click-merchant', [
            'base_url' => 'https://api.click.uz/v2/merchant',
            'service_id' => 12345,
            'merchant_user_id' => 67890,
            'secret_key' => 'test-secret',
            'timeout' => 15,
            'connect_timeout' => 5,
        ]);

        Http::preventStrayRequests();

        Http::fake([
            'api.click.uz/v2/merchant/invoice/create' => Http::response([
                'error_code' => 0,
                'error_note' => 'Success',
                'invoice_id' => 987654,
            ], 200),
        ]);

        $click = app(ClickMerchant::class);

        $data = new CreateInvoiceData(
            amount: 50000,
            phone: '998901234567',
            merchantTransId: 'ORDER-1001',
        );

        $result = $click->invoices()->create($data);

        $this->assertInstanceOf(InvoiceResponse::class, $result);
        $this->assertSame(987654, $result->invoiceId);
        $this->assertSame(0, $result->errorCode);

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && $request->hasHeader('Auth')
                && $request['service_id'] === 12345
                && $request['amount'] === 50000;
        });

    }
}
