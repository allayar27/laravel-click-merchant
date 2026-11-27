<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant\Resources;

use InvalidArgumentException;
use NSilver\ClickMerchant\DTO\Requests\CreateInvoiceData;
use NSilver\ClickMerchant\DTO\Responses\InvoiceResponse;
use NSilver\ClickMerchant\DTO\Responses\InvoiceStatusResponse;
use NSilver\ClickMerchant\Http\ClickHttpClient;

final readonly class InvoiceResource
{
    public function __construct(
        private ClickHttpClient $client,
    ) {}

    public function create(CreateInvoiceData $data): InvoiceResponse
    {
        $payload = [
            'service_id' => $this->client->serviceId(),
            ...$data->toArray(),
        ];

        $response = $this->client->post('invoice/create', $payload);

        return InvoiceResponse::fromArray($response);
    }

    public function status(int|string $invoiceId): InvoiceStatusResponse
    {
        $id = (string) $invoiceId;

        if ($id === '' || ! ctype_digit($id) || trim($id, '0') === '') {
            throw new InvalidArgumentException(
                'Invoice ID must be a positive integer.'
            );
        }

        $path = sprintf('invoice/status/%d/%s', $this->client->serviceId(), rawurlencode($id));

        $response = $this->client->get($path);

        return InvoiceStatusResponse::fromArray($response);
    }
}
