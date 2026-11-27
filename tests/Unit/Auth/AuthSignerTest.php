<?php

namespace Tests\Unit\Auth;

use NSilver\ClickMerchant\Auth\AuthSigner;
use PHPUnit\Framework\TestCase;

final class AuthSignerTest extends TestCase
{
    private AuthSigner $signer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->signer = new AuthSigner;
    }

    public function test_it_generates_valid_auth_header(): void
    {
        $signer = new AuthSigner;

        $timestamp = 1761400000;
        $secretKey = 'test_secret';
        $merchantUserId = '12345';

        $header = $signer->makeHeader(
            merchantUserId: $merchantUserId,
            secretKey: $secretKey,
            timestamp: $timestamp
        );

        $expectedHeader = sprintf('%s:%s:%d', $merchantUserId, sha1($timestamp.$secretKey), $timestamp);

        $this->assertSame($expectedHeader, $header);
    }

    public function test_it_generates_different_hashes_for_different_secrets(): void
    {
        $first = $this->signer->makeHeader(
            merchantUserId: '12345',
            secretKey: 'secret-one',
            timestamp: 1700000000,
        );

        $second = $this->signer->makeHeader(
            merchantUserId: '12345',
            secretKey: 'secret-two',
            timestamp: 1700000000,
        );

        $this->assertNotSame($first, $second);
    }

    public function test_it_generates_different_hashes_for_different_timestamps(): void
    {
        $first = $this->signer->makeHeader(
            merchantUserId: '12345',
            secretKey: 'test-secret',
            timestamp: 1700000000,
        );

        $second = $this->signer->makeHeader(
            merchantUserId: '12345',
            secretKey: 'test-secret',
            timestamp: 1700000001,
        );

        $this->assertNotSame($first, $second);
    }

    public function test_it_uses_current_timestamp_by_default(): void
    {
        $before = time();

        $header = $this->signer->makeHeader(
            merchantUserId: '12345',
            secretKey: 'test-secret',
        );

        $after = time();

        [$userId, $hash, $timestamp] = explode(':', $header);

        $this->assertSame('12345', $userId);

        $this->assertGreaterThanOrEqual(
            $before,
            (int) $timestamp
        );

        $this->assertLessThanOrEqual(
            $after,
            (int) $timestamp
        );

        $this->assertSame(
            sha1($timestamp.'test-secret'),
            $hash
        );
    }
}
