<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use NSilver\ClickMerchant\Auth\AuthSigner;
use NSilver\ClickMerchant\Http\ClickHttpClient;
use Tests\TestCase;

final class ClickHttpClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    private function client(): ClickHttpClient
    {
        return new ClickHttpClient(
            signer: new AuthSigner,
            config: [
                'base_url' => 'https://api.click.uz/v2/merchant',
                'service_id' => 12345,
                'merchant_user_id' => '67890',
                'secret_key' => 'test-secret',
                'timeout' => 15,
                'connect_timeout' => 5,
            ],
        );
    }

    public function test_it_sends_post_request(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/invoice/create' => Http::response([
                'error_code' => 0,
                'invoice_id' => 987654,
            ], 200),
        ]);

        $result = $this->client()->post(
            'invoice/create',
            [
                'service_id' => 12345,
                'amount' => 50000,
                'phone_number' => '998901234567',
                'merchant_trans_id' => 'ORDER-1001',
            ]
        );

        $this->assertSame(0, $result['error_code']);
        $this->assertSame(987654, $result['invoice_id']);

        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->url() ===
                    'https://api.click.uz/v2/merchant/invoice/create'
                && $request->isJson()
                && $request['service_id'] === 12345
                && $request['amount'] === 50000
                && $request['merchant_trans_id'] === 'ORDER-1001';
        });

        Http::assertSentCount(1);
    }

    public function test_it_sends_get_request_with_query(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/*' => Http::response([
                'error_code' => 0,
                'status' => 'example',
            ], 200),
        ]);

        $result = $this->client()->get(
            'invoice/status/12345/987654',
            ['lang' => 'ru']
        );

        $this->assertSame(0, $result['error_code']);

        Http::assertSent(function (Request $request) {
            return $request->method() === 'GET'
                && $request->url() ===
                    'https://api.click.uz/v2/merchant/invoice/status/12345/987654?lang=ru';
        });

        Http::assertSentCount(1);
    }

    public function test_it_generates_valid_auth_header(): void
    {
        Http::fake([
            'api.click.uz/v2/merchant/*' => Http::response(['error_code' => 0], 200),
        ]);

        $this->client()->get('payment/status/123456');

        Http::assertSent(function (Request $request) {
            $auth = $request->header('Auth')[0] ?? '';

            $parts = explode(':', $auth);

            if (count($parts) !== 3) {
                return false;
            }

            [$userId, $hash, $timestamp] = $parts;

            return $userId === '67890'
                && ctype_digit($timestamp)
                && hash_equals(
                    sha1($timestamp.'test-secret'),
                    $hash
                );
        });
    }

    public function test_it_rejects_invalid_endpoint(): void
    {
        Http::fake();

        $this->expectException(
            InvalidArgumentException::class
        );

        try {
            $this->client()->get('../admin');
        } finally {
            Http::assertNothingSent();
        }
    }
}
