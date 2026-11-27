<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant\DTO\Responses;

use NSilver\ClickMerchant\Exceptions\InvalidResponseException;

final readonly class InvoiceResponse
{
    public function __construct(
        public int $invoiceId,
        public int $errorCode,
        public string $errorNote,
    ) {}

    public static function fromArray(array $data): self
    {
        foreach (['invoice_id', 'error_code'] as $key) {
            if (! array_key_exists($key, $data)) {
                throw new InvalidResponseException("Missing Click response field: {$key}");
            }

            if (! is_int($data[$key]) && ! (is_string($data[$key]) && ctype_digit($data[$key]))) {
                throw new InvalidResponseException(
                    "Invalid Click response field: {$key}"
                );
            }
        }

        return new self(
            invoiceId: (int) $data['invoice_id'],
            errorCode: (int) $data['error_code'],
            errorNote: is_string($data['error_note'] ?? null) ? $data['error_note'] : '',
        );
    }

    public function toArray(): array
    {
        return [
            'invoice_id' => $this->invoiceId,
            'error_code' => $this->errorCode,
            'error_note' => $this->errorNote,
        ];
    }
}
