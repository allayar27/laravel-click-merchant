<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use NSilver\ClickMerchant\Auth\AuthSigner;
use NSilver\ClickMerchant\Exceptions\ClickApiException;
use NSilver\ClickMerchant\Http\ClickHttpClient;
use Tests\TestCase;
use UnexpectedValueException;

final class ClickApiErrorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    private function client(array $override = []): ClickHttpClient
    {
        $config = [
            'base_url' => 'https://api.click.uz/v2/merchant',
            'service_id' => 12345,
            'merchant_user_id' => '67890',
            'secret_key' => 'test-secret',
            'timeout' => 15,
            'connect_timeout' => 5,
        ];

        return new ClickHttpClient(
            signer: new AuthSigner,
            config: array_replace($config, $override),
        );
    }

    public function test_it_throws_exception_on_click_api_error(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/*' => Http::response([
                'error_code' => -9,
                'error_note' => 'Payment rejected',
            ], 200),
        ]);

        try {
            $this->client()->get('payment/status/123456');

            $this->fail('Expected ClickApiException');
        } catch (ClickApiException $exception) {
            $this->assertSame(200, $exception->httpStatus);
            $this->assertSame(-9, $exception->clickErrorCode);
            $this->assertSame(
                'Payment rejected',
                $exception->getMessage()
            );
        }
    }

    public function test_it_handles_unauthorized_response(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/*' => Http::response([
                'error_code' => -1,
                'error_note' => 'Unauthorized',
            ], 401),
        ]);

        try {
            $this->client()->get('payment/status/123456');

            $this->fail('Expected ClickApiException');
        } catch (ClickApiException $exception) {
            $this->assertSame(401, $exception->httpStatus);
            $this->assertSame(-1, $exception->clickErrorCode);
        }
    }

    public function test_it_handles_server_error(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/*' => Http::response([
                'message' => 'Internal server error',
            ], 500),
        ]);

        try {
            $this->client()->get('payment/status/123456');

            $this->fail('Expected ClickApiException');
        } catch (ClickApiException $exception) {
            $this->assertSame(500, $exception->httpStatus);
            $this->assertNull($exception->clickErrorCode);
        }
    }

    public function test_it_rejects_invalid_json(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/*' => Http::response(
                'invalid-json',
                200,
                ['Content-Type' => 'application/json']
            ),
        ]);

        $this->expectException(
            UnexpectedValueException::class
        );

        $this->client()->get('payment/status/123456');
    }

    public function test_it_handles_connection_failure(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/*' => Http::failedConnection(),
        ]);

        $this->expectException(
            ConnectionException::class
        );

        $this->client()->get('payment/status/123456');
    }

    public function test_it_rejects_missing_credentials(): void
    {
        Http::fake();

        $client = $this->client([
            'secret_key' => '',
        ]);

        $this->expectException(
            InvalidArgumentException::class
        );

        try {
            $client->get('payment/status/123456');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_it_handles_non_json_http_error(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/*' => Http::response(
                '<html>Bad Gateway</html>',
                502,
                ['Content-Type' => 'text/html']
            ),
        ]);

        try {
            $this->client()->get('payment/status/123456');

            $this->fail('Expected ClickApiException');
        } catch (ClickApiException $exception) {
            $this->assertSame(502, $exception->httpStatus);
            $this->assertNull($exception->clickErrorCode);
        }
    }
}
