<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant\DTO\Responses;

use NSilver\ClickMerchant\Traits\ParseType;

final readonly class PaymentReversalResponse
{
    use ParseType;

    public function __construct(
        public int $errorCode,
        public string $errorNote,
        public int $paymentId,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            errorCode: self::parseInteger($data, 'error_code'),
            errorNote: self::parseNote($data, 'error_note'),
            paymentId: self::parseInteger($data, 'payment_id'),
        );
    }

    public function toArray(): array
    {
        return [
            'error_code' => $this->errorCode,
            'error_note' => $this->errorNote,
            'payment_id' => $this->paymentId,
        ];
    }
}
