<?php

declare(strict_types=1);

namespace Tests\Unit\DTO;

use NSilver\ClickMerchant\DTO\Responses\PaymentStatusResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class PaymentStatusResponseTest extends TestCase
{
    public function test_it_creates_response_from_array(): void
    {
        $response = PaymentStatusResponse::fromArray([
            'error_code' => 0,
            'error_note' => 'Success',
            'payment_id' => 123456,
            'payment_status' => 1,
        ]);

        $this->assertInstanceOf(
            PaymentStatusResponse::class,
            $response
        );

        $this->assertSame(0, $response->errorCode);
        $this->assertSame('Success', $response->errorNote);
        $this->assertSame(123456, $response->paymentId);
        $this->assertSame(1, $response->paymentStatus);
    }

    public function test_it_accepts_numeric_strings(): void
    {
        $response = PaymentStatusResponse::fromArray([
            'error_code' => '0',
            'error_note' => 'Success',
            'payment_id' => '123456',
            'payment_status' => '1',
        ]);

        $this->assertSame(0, $response->errorCode);
        $this->assertSame(123456, $response->paymentId);
        $this->assertSame(1, $response->paymentStatus);
    }

    public function test_it_serializes_to_array(): void
    {
        $response = new PaymentStatusResponse(
            errorCode: 0,
            errorNote: 'Success',
            paymentId: 123456,
            paymentStatus: 1,
        );

        $this->assertSame([
            'error_code' => 0,
            'error_note' => 'Success',
            'payment_id' => 123456,
            'payment_status' => 1,
        ], $response->toArray());
    }

    public function test_it_defaults_missing_error_note(): void
    {
        $response = PaymentStatusResponse::fromArray([
            'error_code' => 0,
            'payment_id' => 123456,
            'payment_status' => 1,
        ]);

        $this->assertSame('', $response->errorNote);
    }

    public function test_it_rejects_missing_error_code(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        $this->expectExceptionMessage(
            'Missing Click response field: error_code'
        );

        PaymentStatusResponse::fromArray([
            'payment_id' => 123456,
            'payment_status' => 1,
        ]);
    }

    public function test_it_rejects_missing_payment_id(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        $this->expectExceptionMessage(
            'Missing Click response field: payment_id'
        );

        PaymentStatusResponse::fromArray([
            'error_code' => 0,
            'payment_status' => 1,
        ]);
    }

    public function test_it_rejects_missing_payment_status(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        $this->expectExceptionMessage(
            'Missing Click response field: payment_status'
        );

        PaymentStatusResponse::fromArray([
            'error_code' => 0,
            'payment_id' => 123456,
        ]);
    }

    #[DataProvider('invalidStatusValues')]
    public function test_it_rejects_invalid_payment_status(
        mixed $status
    ): void {
        $this->expectException(
            UnexpectedValueException::class
        );

        PaymentStatusResponse::fromArray([
            'error_code' => 0,
            'payment_id' => 123456,
            'payment_status' => $status,
        ]);
    }

    public static function invalidStatusValues(): array
    {
        return [
            'text' => ['paid'],
            'float' => [1.5],
            'null' => [null],
            'boolean' => [true],
            'integer overflow' => [
                '999999999999999999999999999999',
            ],
        ];
    }

    public function test_it_rejects_invalid_error_note(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        PaymentStatusResponse::fromArray([
            'error_code' => 0,
            'error_note' => ['unexpected'],
            'payment_id' => 123456,
            'payment_status' => 1,
        ]);
    }

    public function test_it_preserves_negative_status(): void
    {
        $response = PaymentStatusResponse::fromArray([
            'error_code' => 0,
            'payment_id' => 123456,
            'payment_status' => -1,
        ]);

        $this->assertSame(-1, $response->paymentStatus);
    }
}
