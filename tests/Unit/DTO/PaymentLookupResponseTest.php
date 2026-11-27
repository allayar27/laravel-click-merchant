<?php

declare(strict_types=1);

namespace Tests\Unit\DTO;

use NSilver\ClickMerchant\DTO\Responses\PaymentLookupResponse;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class PaymentLookupResponseTest extends TestCase
{
    public function test_it_creates_response_from_array(): void
    {
        $response = PaymentLookupResponse::fromArray([
            'error_code' => 0,
            'error_note' => 'Success',
            'payment_id' => 987654,
            'merchant_trans_id' => 'ORDER-1001',
        ]);

        $this->assertSame(0, $response->errorCode);
        $this->assertSame('Success', $response->errorNote);
        $this->assertSame(987654, $response->paymentId);
        $this->assertSame(
            'ORDER-1001',
            $response->merchantTransId
        );
    }

    public function test_it_converts_numeric_payment_id(): void
    {
        $response = PaymentLookupResponse::fromArray([
            'error_code' => '0',
            'payment_id' => '987654',
            'merchant_trans_id' => 'ORDER-1001',
        ]);

        $this->assertSame(987654, $response->paymentId);
        $this->assertSame('', $response->errorNote);
    }

    public function test_it_serializes_to_array(): void
    {
        $response = new PaymentLookupResponse(
            errorCode: 0,
            errorNote: 'Success',
            paymentId: 987654,
            merchantTransId: 'ORDER-1001',
        );

        $this->assertSame([
            'error_code' => 0,
            'error_note' => 'Success',
            'payment_id' => 987654,
            'merchant_trans_id' => 'ORDER-1001',
        ], $response->toArray());
    }

    public function test_it_rejects_missing_payment_id(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        PaymentLookupResponse::fromArray([
            'error_code' => 0,
            'merchant_trans_id' => 'ORDER-1001',
        ]);
    }

    public function test_it_rejects_missing_transaction_id(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        PaymentLookupResponse::fromArray([
            'error_code' => 0,
            'payment_id' => 987654,
        ]);
    }

    public function test_it_rejects_invalid_transaction_id(): void
    {
        $this->expectException(
            UnexpectedValueException::class
        );

        PaymentLookupResponse::fromArray([
            'error_code' => 0,
            'payment_id' => 987654,
            'merchant_trans_id' => ['invalid'],
        ]);
    }
}
