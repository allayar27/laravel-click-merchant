<?php

declare(strict_types=1);

namespace Tests\Unit\DTO;

use InvalidArgumentException;
use NSilver\ClickMerchant\DTO\Requests\CreateInvoiceData;
use PHPUnit\Framework\TestCase;

final class CreateInvoiceDataTest extends TestCase
{
    public function test_it_creates_valid_dto()
    {
        $dto = new CreateInvoiceData(
            amount: 1000,
            phone: '998901234567',
            merchantTransId: '1234567890',
        );

        $this->assertSame(1000, $dto->amount);
        $this->assertSame('998901234567', $dto->phone);
        $this->assertSame('1234567890', $dto->merchantTransId);
    }

    public function test_it_serializes_to_click_api_format(): void
    {
        $dto = new CreateInvoiceData(
            amount: 50000,
            phone: '998901234567',
            merchantTransId: 'ORDER-1001',
        );

        $this->assertSame([
            'amount' => 50000,
            'phone_number' => '998901234567',
            'merchant_trans_id' => 'ORDER-1001',
        ], $dto->toArray());
    }

    public function test_it_rejects_zero_amount(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new CreateInvoiceData(
            amount: 0,
            phone: '998901234567',
            merchantTransId: 'ORDER-1001',
        );
    }

    public function test_it_rejects_negative_amount(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new CreateInvoiceData(
            amount: -1000,
            phone: '998901234567',
            merchantTransId: 'ORDER-1001',
        );
    }

    public function test_it_rejects_invalid_phone(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new CreateInvoiceData(
            amount: 50000,
            phone: '901234567',
            merchantTransId: 'ORDER-1001',
        );
    }

    public function test_it_rejects_empty_transaction_id(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        new CreateInvoiceData(
            amount: 50000,
            phone: '998901234567',
            merchantTransId: '   ',
        );
    }
}
