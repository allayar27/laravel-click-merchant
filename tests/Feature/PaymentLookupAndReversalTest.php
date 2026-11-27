<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use NSilver\ClickMerchant\ClickMerchant;
use NSilver\ClickMerchant\DTO\Responses\PaymentLookupResponse;
use NSilver\ClickMerchant\DTO\Responses\PaymentReversalResponse;
use NSilver\ClickMerchant\Exceptions\ClickApiException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use UnexpectedValueException;

final class PaymentLookupAndReversalTest extends TestCase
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

    public function test_it_finds_payment_by_transaction_id(): void
    {
        Http::fake([
            'https://api.click.uz/v2/merchant/payment/status_by_mti/*' => Http::response([
                'error_code' => 0,
                'error_note' => 'Success',
                'payment_id' => 987654,
                'merchant_trans_id' => 'ORDER-1001',
            ]),
        ]);

        $result = app(ClickMerchant::class)
            ->payments()
            ->statusByTransactionId('ORDER-1001');

        $this->assertInstanceOf(
            PaymentLookupResponse::class,
            $result
        );

        $this->assertSame(987654, $result->paymentId);
        $this->assertSame(
            'ORDER-1001',
            $result->merchantTransId
        );

        Http::assertSentCount(1);

        $recorded = Http::recorded();

        [$request, $response] = $recorded->first();

        $this->assertSame('GET', $request->method());

        $this->assertSame(
            'https://api.click.uz/v2/merchant/payment/status_by_mti/12345/ORDER-1001',
            $request->url()
        );

        $this->assertTrue($request->hasHeader('Auth'));

    }

    public function test_it_encodes_transaction_id(): void
    {
        Http::fake([
            'https://api.click.uz/v2/merchant/payment/status_by_mti/*' => Http::response([
                'error_code' => 0,
                'payment_id' => 987654,
                'merchant_trans_id' => 'ORDER #1001',
            ]),
        ]);

        app(ClickMerchant::class)
            ->payments()
            ->statusByTransactionId('ORDER #1001');

        Http::assertSent(function (Request $request) {
            dump([
                'actual_url' => $request->url(),
                'expected_url' => 'https://api.click.uz/v2/merchant/payment/status_by_mti/12345/ORDER%20%231001',
            ]);

            return true;
        });

        Http::assertSent(function (Request $request) {
            return $request->url() ===
                'https://api.click.uz/v2/merchant/payment/status_by_mti/12345/ORDER%20%231001';
        });
    }

    #[DataProvider('invalidTransactionIds')]
    public function test_it_rejects_invalid_transaction_id(
        string $merchantTransId
    ): void {
        Http::fake();

        $this->expectException(
            InvalidArgumentException::class
        );

        try {
            app(ClickMerchant::class)
                ->payments()
                ->statusByTransactionId($merchantTransId);
        } finally {
            Http::assertNothingSent();
        }
    }

    public static function invalidTransactionIds(): array
    {
        return [
            'empty' => [''],
            'whitespace' => ['   '],
            'leading space' => [' ORDER-1001'],
            'control character' => ["ORDER\n1001"],
        ];
    }

    public function test_it_rejects_invalid_lookup_response(): void
    {
        Http::fake([
            'https://api.click.uz/v2/merchant/payment/status_by_mti/*' => Http::response([
                'error_code' => 0,
                'merchant_trans_id' => 'ORDER-1001',
            ]),
        ]);

        $this->expectException(
            UnexpectedValueException::class
        );

        app(ClickMerchant::class)
            ->payments()
            ->statusByTransactionId('ORDER-1001');
    }

    public function test_it_reverses_payment(): void
    {
        Http::fake([
            'https://api.click.uz/v2/merchant/payment/reversal/*' => Http::response([
                'error_code' => 0,
                'error_note' => 'Success',
                'payment_id' => 987654,
            ]),
        ]);

        $result = app(ClickMerchant::class)
            ->payments()
            ->reverse(987654);

        $this->assertInstanceOf(
            PaymentReversalResponse::class,
            $result
        );

        $this->assertSame(0, $result->errorCode);
        $this->assertSame(987654, $result->paymentId);

        Http::assertSent(function (Request $request) {
            return $request->method() === 'DELETE'
                && $request->url() ===
                    'https://api.click.uz/v2/merchant/payment/reversal/12345/987654'
                && $request->hasHeader('Auth')
                && $request->body() === '';
        });

        Http::assertSentCount(1);
    }

    #[DataProvider('invalidPaymentIds')]
    public function test_it_rejects_invalid_reversal_id(
        int|string $paymentId
    ): void {
        Http::fake();

        $this->expectException(
            InvalidArgumentException::class
        );

        try {
            app(ClickMerchant::class)
                ->payments()
                ->reverse($paymentId);
        } finally {
            Http::assertNothingSent();
        }
    }

    public static function invalidPaymentIds(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
            'letters' => ['abc'],
            'path separator' => ['123/456'],
        ];
    }

    public function test_it_handles_reversal_api_error(): void
    {
        Http::fake([
            'https://api.click.uz/v2/merchant/payment/reversal/*' => Http::response([
                'error_code' => -5,
                'error_note' => 'Test reversal rejected',
            ], 200),
        ]);

        try {
            app(ClickMerchant::class)
                ->payments()
                ->reverse(987654);

            $this->fail('Expected ClickApiException');
        } catch (ClickApiException $e) {
            $this->assertSame(-5, $e->clickErrorCode);
            $this->assertSame(200, $e->httpStatus);
        }

        Http::assertSentCount(1);
    }

    public function test_it_handles_reversal_connection_failure(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/payment/reversal/*' => Http::failedConnection(),
        ]);

        $this->expectException(
            ConnectionException::class
        );

        app(ClickMerchant::class)
            ->payments()
            ->reverse(987654);
    }
}
