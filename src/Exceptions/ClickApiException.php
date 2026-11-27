<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant\Exceptions;

use RuntimeException;

final class ClickApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $httpStatus,
        public readonly ?int $clickErrorCode,
        public readonly array $responseData = [],
    ) {
        parent::__construct($message);
    }
}
