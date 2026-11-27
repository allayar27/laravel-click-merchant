<?php

declare(strict_types=1);

namespace Tests\Unit\DTO;

use NSilver\ClickMerchant\DTO\Responses\PaymentReversalResponse;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class PaymentReversalResponseTest extends TestCase
{
    public function test_it_creates_response(): void
    {
        $response = PaymentReversalResponse::fromArray([
            'error_code' => 0,
            'error_note' => 'Success',
            'payment_id' => 987654,
        ]);

        $this->assertSame(0, $response->errorCode);
        $this->assertSame(987654, $response->paymentId);
        $this->assertSame('Success', $response->errorNote);
    }

    public function test_it_serializes_to_array(): void
    {
        $response = new PaymentReversalResponse(
            errorCode: 0,
            errorNote: 'Success',
            paymentId: 987654,
        );

        $this->assertSame([
            'error_code' => 0,
            'error_note' => 'Success',
            'payment_id' => 987654,
        ], $response->toArray());
    }

    public function test_it_accepts_numeric_strings(): void
    {
        $response = PaymentReversalResponse::fromArray([
            'error_code' => '0',
            'payment_id' => '987654',
        ]);

        $this->assertSame(0, $response->errorCode);
        $this->assertSame(987654, $response->paymentId);
    }

    public function test_it_rejects_missing_payment_id(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        PaymentReversalResponse::fromArray([
            'error_code' => 0,
            'error_note' => 'Success',
        ]);
    }

    public function test_it_rejects_invalid_payment_id(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        PaymentReversalResponse::fromArray([
            'error_code' => 0,
            'payment_id' => 'invalid',
        ]);
    }

    public function test_it_rejects_missing_error_code(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        PaymentReversalResponse::fromArray([
            'payment_id' => 987654,
        ]);
    }
}
