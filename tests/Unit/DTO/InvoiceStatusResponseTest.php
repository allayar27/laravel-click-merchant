<?php

declare(strict_types=1);

namespace Tests\Unit\DTO;

use NSilver\ClickMerchant\DTO\Responses\InvoiceStatusResponse;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class InvoiceStatusResponseTest extends TestCase
{
    public function test_it_creates_response_from_array(): void
    {
        $response = InvoiceStatusResponse::fromArray([
            'error_code' => 0,
            'error_note' => 'Success',
            'invoice_status' => 1,
            'invoice_status_note' => 'Test status',
        ]);

        $this->assertInstanceOf(
            InvoiceStatusResponse::class,
            $response
        );

        $this->assertSame(0, $response->errorCode);
        $this->assertSame('Success', $response->errorNote);
        $this->assertSame(1, $response->invoiceStatus);
        $this->assertSame(
            'Test status',
            $response->invoiceStatusNote
        );
    }

    public function test_it_converts_numeric_strings(): void
    {
        $response = InvoiceStatusResponse::fromArray([
            'error_code' => '0',
            'invoice_status' => '1',
        ]);

        $this->assertSame(0, $response->errorCode);
        $this->assertSame(1, $response->invoiceStatus);
    }

    public function test_it_preserves_negative_status_codes(): void
    {
        $response = InvoiceStatusResponse::fromArray([
            'error_code' => 0,
            'invoice_status' => -99,
        ]);

        $this->assertSame(-99, $response->invoiceStatus);
    }

    public function test_it_serializes_to_array(): void
    {
        $response = new InvoiceStatusResponse(
            errorCode: 0,
            errorNote: 'Success',
            invoiceStatus: 1,
            invoiceStatusNote: 'Test status',
        );

        $this->assertSame([
            'error_code' => 0,
            'error_note' => 'Success',
            'invoice_status' => 1,
            'invoice_status_note' => 'Test status',
        ], $response->toArray());
    }

    public function test_it_rejects_missing_invoice_status(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        $this->expectExceptionMessage(
            'Missing Click response field: invoice_status'
        );

        InvoiceStatusResponse::fromArray([
            'error_code' => 0,
            'error_note' => 'Success',
        ]);
    }

    public function test_it_rejects_invalid_status_type(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        InvoiceStatusResponse::fromArray([
            'error_code' => 0,
            'invoice_status' => 'invalid',
        ]);
    }

    public function test_it_rejects_overflowed_integer(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        InvoiceStatusResponse::fromArray([
            'error_code' => 0,
            'invoice_status' => '999999999999999999999999999999',
        ]);
    }

    public function test_it_rejects_invalid_note(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        InvoiceStatusResponse::fromArray([
            'error_code' => 0,
            'invoice_status' => 1,
            'invoice_status_note' => ['unexpected'],
        ]);
    }

    public function test_it_defaults_missing_notes(): void
    {
        $response = InvoiceStatusResponse::fromArray([
            'error_code' => 0,
            'invoice_status' => 1,
        ]);

        $this->assertSame('', $response->errorNote);
        $this->assertSame('', $response->invoiceStatusNote);
    }
}
