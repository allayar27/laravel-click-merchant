<?php

declare(strict_types=1);

namespace Tests\Unit\DTO;

use NSilver\ClickMerchant\DTO\Responses\InvoiceResponse;
use NSilver\ClickMerchant\Exceptions\InvalidResponseException;
use PHPUnit\Framework\TestCase;

final class InvoiceResponseTest extends TestCase
{
    public function test_it_creates_response_from_array(): void
    {
        $dto = InvoiceResponse::fromArray([
            'invoice_id' => 987654,
            'error_code' => 0,
            'error_note' => 'Success',
        ]);

        $this->assertInstanceOf(
            InvoiceResponse::class,
            $dto
        );

        $this->assertSame(987654, $dto->invoiceId);
        $this->assertSame(0, $dto->errorCode);
        $this->assertSame('Success', $dto->errorNote);
    }

    public function test_it_converts_numeric_strings(): void
    {
        $dto = InvoiceResponse::fromArray([
            'invoice_id' => '987654',
            'error_code' => '0',
            'error_note' => 'Success',
        ]);

        $this->assertSame(987654, $dto->invoiceId);
        $this->assertSame(0, $dto->errorCode);
    }

    public function test_it_serializes_to_array(): void
    {
        $dto = new InvoiceResponse(
            invoiceId: 987654,
            errorCode: 0,
            errorNote: 'Success',
        );

        $this->assertSame([
            'invoice_id' => 987654,
            'error_code' => 0,
            'error_note' => 'Success',
        ], $dto->toArray());
    }

    public function test_it_rejects_missing_invoice_id(): void
    {
        $this->expectException(
            InvalidResponseException::class
        );

        $this->expectExceptionMessage(
            'Missing Click response field: invoice_id'
        );

        InvoiceResponse::fromArray([
            'error_code' => 0,
            'error_note' => 'Success',
        ]);
    }

    public function test_it_rejects_invalid_invoice_id(): void
    {
        $this->expectException(
            InvalidResponseException::class
        );

        InvoiceResponse::fromArray([
            'invoice_id' => 'invalid',
            'error_code' => 0,
            'error_note' => 'Success',
        ]);
    }

    public function test_it_rejects_invalid_error_code(): void
    {
        $this->expectException(
            InvalidResponseException::class
        );

        InvoiceResponse::fromArray([
            'invoice_id' => 987654,
            'error_code' => 'invalid',
            'error_note' => 'Success',
        ]);
    }

    public function test_it_defaults_missing_error_note(): void
    {
        $dto = InvoiceResponse::fromArray([
            'invoice_id' => 987654,
            'error_code' => 0,
        ]);

        $this->assertSame('', $dto->errorNote);
    }
}
