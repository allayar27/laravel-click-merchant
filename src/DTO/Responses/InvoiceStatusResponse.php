<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant\DTO\Responses;

use NSilver\ClickMerchant\Traits\ParseType;

final readonly class InvoiceStatusResponse
{
    use ParseType;

    public function __construct(
        public int $errorCode,
        public string $errorNote,
        public int $invoiceStatus,
        public string $invoiceStatusNote,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            errorCode: self::parseInteger($data, 'error_code'),
            errorNote: self::parseNote($data, 'error_note'),
            invoiceStatus: self::parseInteger($data, 'invoice_status'),
            invoiceStatusNote: self::parseNote($data, 'invoice_status_note'),
        );
    }

    public function toArray(): array
    {
        return [
            'error_code' => $this->errorCode,
            'error_note' => $this->errorNote,
            'invoice_status' => $this->invoiceStatus,
            'invoice_status_note' => $this->invoiceStatusNote,
        ];
    }
}
