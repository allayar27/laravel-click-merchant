<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use NSilver\ClickMerchant\ClickMerchant;
use NSilver\ClickMerchant\DTO\Responses\PaymentStatusResponse;
use NSilver\ClickMerchant\Exceptions\ClickApiException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use UnexpectedValueException;

final class PaymentResourceTest extends TestCase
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

    public function test_it_gets_payment_status(): void
    {
        Http::fake([
            'https://api.click.uz/v2/merchant/payment/status/*' => Http::response([
                'error_code' => 0,
                'error_note' => 'Success',
                'payment_id' => 987654,
                'payment_status' => 1,
            ], 200),
        ]);

        $click = app(ClickMerchant::class);

        $result = $click->payments()->status(987654);

        $this->assertInstanceOf(
            PaymentStatusResponse::class,
            $result
        );

        $this->assertSame(0, $result->errorCode);
        $this->assertSame(987654, $result->paymentId);
        $this->assertSame(1, $result->paymentStatus);

        Http::assertSent(function (Request $request) {
            return $request->method() === 'GET'
                && $request->url() ===
                    'https://api.click.uz/v2/merchant/payment/status/12345/987654'
                && $request->hasHeader('Auth');
        });

        Http::assertSentCount(1);
    }

    public function test_it_accepts_string_payment_id(): void
    {
        Http::fake([
            'https://api.click.uz/v2/merchant/payment/status/*' => Http::response([
                'error_code' => 0,
                'payment_id' => 987654,
                'payment_status' => 0,
            ], 200),
        ]);

        $result = app(ClickMerchant::class)
            ->payments()
            ->status('987654');

        $this->assertSame(987654, $result->paymentId);
        $this->assertSame(0, $result->paymentStatus);

        Http::assertSent(function (Request $request) {
            return str_ends_with(
                $request->url(),
                '/payment/status/12345/987654'
            );
        });
    }

    #[DataProvider('invalidPaymentIds')]
    public function test_it_rejects_invalid_payment_id(
        int|string $paymentId
    ): void {
        Http::fake();

        $this->expectException(
            InvalidArgumentException::class
        );

        try {
            app(ClickMerchant::class)
                ->payments()
                ->status($paymentId);
        } finally {
            Http::assertNothingSent();
        }
    }

    public static function invalidPaymentIds(): array
    {
        return [
            'zero integer' => [0],
            'zero string' => ['000'],
            'negative' => [-10],
            'letters' => ['abc'],
            'empty' => [''],
            'path separator' => ['123/456'],
            'decimal number' => ['12.5'],
        ];
    }

    public function test_it_rejects_invalid_api_response(): void
    {
        Http::fake([
            'https://api.click.uz/v2/merchant/payment/status/*' => Http::response([
                'error_code' => 0,
                'error_note' => 'Success',
                'payment_id' => 987654,
                // payment_status отсутствует
            ], 200),
        ]);

        $this->expectException(
            UnexpectedValueException::class
        );

        $this->expectExceptionMessage(
            'Missing Click response field: payment_status'
        );

        app(ClickMerchant::class)
            ->payments()
            ->status(987654);
    }

    public function test_it_handles_click_api_error(): void
    {
        Http::fake([
            'https://api.click.uz/v2/merchant/payment/status/*' => Http::response([
                'error_code' => -5,
                'error_note' => 'Test API error',
            ], 200),
        ]);

        try {
            app(ClickMerchant::class)
                ->payments()
                ->status(987654);

            $this->fail('Expected ClickApiException');
        } catch (ClickApiException $exception) {
            $this->assertSame(
                -5,
                $exception->clickErrorCode
            );

            $this->assertSame(
                200,
                $exception->httpStatus
            );
        }
    }

    public function test_it_handles_connection_failure(): void
    {
        Http::fake([
            'https://api.click.uz/v2/merchant/payment/status/*' => Http::failedConnection(),
        ]);

        $this->expectException(
            ConnectionException::class
        );

        app(ClickMerchant::class)
            ->payments()
            ->status(987654);
    }
}
