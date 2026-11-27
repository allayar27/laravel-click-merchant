<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant\DTO\Responses;

use NSilver\ClickMerchant\Traits\ParseType;

final readonly class PaymentLookupResponse
{
    use ParseType;

    public function __construct(
        public int $errorCode,
        public string $errorNote,
        public int $paymentId,
        public string $merchantTransId,
    ) {}

    public static function fromArray(array $data): self
    {
        $merchantTransId = $data['merchant_trans_id'] ?? null;

        if (! is_string($merchantTransId) || trim($merchantTransId) === '') {
            throw new \UnexpectedValueException(
                'Missing or invalid Click response field: merchant_trans_id'
            );
        }

        return new self(
            errorCode: self::parseInteger($data, 'error_code'),
            errorNote: self::parseNote($data, 'error_note'),
            paymentId: self::parseInteger($data, 'payment_id'),
            merchantTransId: $merchantTransId,
        );
    }

    public function toArray(): array
    {
        return [
            'error_code' => $this->errorCode,
            'error_note' => $this->errorNote,
            'payment_id' => $this->paymentId,
            'merchant_trans_id' => $this->merchantTransId,
        ];
    }
}
