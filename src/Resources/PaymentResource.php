<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant\Resources;

use InvalidArgumentException;
use NSilver\ClickMerchant\DTO\Responses\PaymentLookupResponse;
use NSilver\ClickMerchant\DTO\Responses\PaymentReversalResponse;
use NSilver\ClickMerchant\DTO\Responses\PaymentStatusResponse;
use NSilver\ClickMerchant\Http\ClickHttpClient;

final readonly class PaymentResource
{
    public function __construct(
        private ClickHttpClient $client,
    ) {}

    public function status(int|string $paymentId): PaymentStatusResponse
    {
        $id = self::validatePaymentId($paymentId);

        $path = sprintf('payment/status/%d/%s', $this->client->serviceId(), $id);

        $response = $this->client->get($path);

        return PaymentStatusResponse::fromArray($response);
    }

    public function statusByTransactionId(string $merchantTransId): PaymentLookupResponse
    {
        if (trim($merchantTransId) === ''
            || $merchantTransId !== trim($merchantTransId)
            || preg_match('/[\x00-\x1F\x7F]/', $merchantTransId)
        ) {
            throw new InvalidArgumentException(
                'Invalid merchant transaction ID.'
            );
        }

        $path = sprintf('payment/status_by_mti/%d/%s', $this->client->serviceId(), rawurlencode($merchantTransId));

        $response = $this->client->get($path);

        return PaymentLookupResponse::fromArray($response);
    }

    public function reverse(int|string $paymentId): PaymentReversalResponse
    {
        $id = self::validatePaymentId($paymentId);

        $path = sprintf('payment/reversal/%d/%s', $this->client->serviceId(), $id);

        $response = $this->client->delete($path);

        return PaymentReversalResponse::fromArray($response);
    }

    private static function validatePaymentId(int|string $paymentId): int
    {
        $id = (string) $paymentId;

        if ($id === '' || ! ctype_digit($id) || trim($id, '0') === '') {
            throw new InvalidArgumentException(
                'Payment ID must be a positive integer.'
            );
        }

        return (int) $id;
    }
}
