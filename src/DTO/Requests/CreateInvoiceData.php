<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant\DTO\Requests;

use InvalidArgumentException;
use NSilver\ClickMerchant\DTO\Contracts\RequestData;

final readonly class CreateInvoiceData implements RequestData
{
    public function __construct(
        public int $amount,
        public string $phone,
        public string $merchantTransId,
    ) {
        if ($amount <= 0) {
            throw new InvalidArgumentException(
                'Amount must be greater than zero.'
            );
        }

        if (! preg_match('/^998\d{9}$/D', $this->phone)) {
            throw new InvalidArgumentException('Phone number must be in format 998XXXXXXXXX.');
        }

        if (trim($this->merchantTransId) === '') {
            throw new InvalidArgumentException('Merchant transaction ID cannot be empty.');
        }
    }

    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'phone_number' => $this->phone,
            'merchant_trans_id' => $this->merchantTransId,
        ];
    }
}
