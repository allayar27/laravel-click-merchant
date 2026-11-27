<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant\Auth;

final class AuthSigner
{
    public function makeHeader(string $merchantUserId, string $secretKey, ?int $timestamp = null): string
    {
        $timestamp ??= time();

        $digest = sha1($timestamp.$secretKey);

        return sprintf('%s:%s:%d', $merchantUserId, $digest, $timestamp);
    }
}
