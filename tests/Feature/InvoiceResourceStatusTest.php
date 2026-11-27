<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use NSilver\ClickMerchant\ClickMerchant;
use NSilver\ClickMerchant\DTO\Responses\InvoiceStatusResponse;
use NSilver\ClickMerchant\Exceptions\ClickApiException;
use Tests\TestCase;
use UnexpectedValueException;

final class InvoiceResourceStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('click-merchant', [
            'base_url' => 'https://api.click.uz/v2/merchant',
            'service_id' => 12345,
            'merchant_user_id' => '67890',
            'secret_key' => 'test-secret',
            'timeout' => 15,
            'connect_timeout' => 5,
        ]);

        Http::preventStrayRequests();
    }

    public function test_it_gets_invoice_status(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/invoice/status/*' => Http::response([
                'error_code' => 0,
                'error_note' => 'Success',
                'invoice_status' => 1,
                'invoice_status_note' => 'Test status',
            ], 200),
        ]);

        $click = app(ClickMerchant::class);

        $response = $click->invoices()->status(987654);

        $this->assertInstanceOf(
            InvoiceStatusResponse::class,
            $response
        );

        $this->assertSame(0, $response->errorCode);
        $this->assertSame(1, $response->invoiceStatus);
        $this->assertSame('Test status', $response->invoiceStatusNote);

        Http::assertSent(function (Request $request) {
            return $request->method() === 'GET'
                && $request->url() ===
                    'https://api.click.uz/v2/merchant/invoice/status/12345/987654'
                && $request->hasHeader('Auth');
        });

        Http::assertSentCount(1);
    }

    public function test_it_accepts_string_invoice_id(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/invoice/status/*' => Http::response([
                'error_code' => 0,
                'invoice_status' => 0,
            ], 200),
        ]);

        $response = app(ClickMerchant::class)
            ->invoices()
            ->status('987654');

        $this->assertSame(0, $response->invoiceStatus);

        Http::assertSent(function (Request $request) {
            return str_ends_with(
                $request->url(),
                '/invoice/status/12345/987654'
            );
        });
    }

    public function test_it_rejects_invalid_invoice_id(): void
    {
        Http::fake();

        $this->expectException(InvalidArgumentException::class);

        try {
            app(ClickMerchant::class)
                ->invoices()
                ->status(-10);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_it_rejects_unsafe_invoice_id(): void
    {
        Http::fake();

        $this->expectException(
            InvalidArgumentException::class
        );

        try {
            app(ClickMerchant::class)
                ->invoices()
                ->status('123/456');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_it_rejects_invalid_api_response(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/invoice/status/*' => Http::response([
                'error_code' => 0,
                'error_note' => 'Success',
                // invoice_status отсутствует
            ], 200),
        ]);

        $this->expectException(UnexpectedValueException::class);

        app(ClickMerchant::class)
            ->invoices()
            ->status(987654);
    }

    public function test_it_handles_click_api_error(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/invoice/status/*' => Http::response([
                'error_code' => -5,
                'error_note' => 'Test API error',
            ], 200),
        ]);

        try {
            app(ClickMerchant::class)->invoices()->status(987654);
            $this->fail('Expected ClickApiException');

        } catch (ClickApiException $exception) {
            $this->assertSame(-5, $exception->clickErrorCode);

            $this->assertSame(200, $exception->httpStatus);
        }
    }
}
