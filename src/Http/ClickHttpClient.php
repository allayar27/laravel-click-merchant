<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant\Http;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use NSilver\ClickMerchant\Auth\AuthSigner;
use NSilver\ClickMerchant\Exceptions\ClickApiException;
use UnexpectedValueException;

final readonly class ClickHttpClient
{
    public function __construct(
        private AuthSigner $signer,
        private array $config,
    ) {}

    public function serviceId(): int
    {
        $id = $this->requiredConfig('service_id');

        if (! ctype_digit($id) || (int) $id <= 0) {
            throw new InvalidArgumentException('Invalid Click service_id.');
        }

        return (int) $id;
    }

    public function get(string $path, array $query = []): array
    {
        return $this->request('GET', $path, $query);
    }

    public function post(string $path, array $data = []): array
    {
        return $this->request('POST', $path, $data);
    }

    public function put(string $path, array $data = []): array
    {
        return $this->request('PUT', $path, $data);
    }

    public function patch(string $path, array $data = []): array
    {
        return $this->request('PATCH', $path, $data);
    }

    public function delete(string $path, array $data = []): array
    {
        return $this->request('DELETE', $path, $data);
    }

    public function request(string $method, string $path, array $data = []): array
    {
        $method = strtoupper($method);

        if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            throw new InvalidArgumentException("Unsupported HTTP method: {$method}");
        }

        $url = $this->buildUrl($path);

        $request = Http::acceptJson()
            ->asJson()
            ->withHeaders([
                'Auth' => $this->signer->makeHeader(
                    merchantUserId: $this->requiredConfig('merchant_user_id'),
                    secretKey: $this->requiredConfig('secret_key')
                ),
            ])
            ->timeout((int) ($this->config['timeout'] ?? 15))
            ->connectTimeout((int) ($this->config['connect_timeout'] ?? 5))
            ->withoutRedirecting();

        $response = match ($method) {
            'GET' => $request->get($url, $data),
            'POST' => $request->post($url, $data),
            'PUT' => $request->put($url, $data),
            'PATCH' => $request->patch($url, $data),
            'DELETE' => $request->delete($url, $data),
        };

        $result = $response->json();

        if (! is_array($result)) {
            if (! $response->successful()) {
                throw new ClickApiException(
                    message: sprintf(
                        'Click Merchant API returned HTTP %d with a non-JSON body.',
                        $response->status()
                    ),
                    httpStatus: $response->status(),
                    clickErrorCode: null,
                    responseData: [],
                );
            }

            throw new UnexpectedValueException(
                sprintf(
                    'Click API returned invalid JSON. HTTP status: %d',
                    $response->status()
                )
            );
        }

        $errorCode = $result['error_code'] ?? null;

        if (! $response->successful() || ($errorCode !== null && (string) $errorCode !== '0')) {
            throw new ClickApiException(
                message: (string) ($result['error_note'] ?? 'Click Merchant API request failed'),
                httpStatus: $response->status(),
                clickErrorCode: is_numeric($errorCode) ? (int) $errorCode : null,
                responseData: $result,
            );
        }

        return $result;
    }

    private function buildUrl(string $path): string
    {
        $path = ltrim($path, '/');

        if (
            $path === ''
            || str_contains($path, '://')
            || str_contains($path, '..')
            || str_contains($path, '?')
            || str_contains($path, '#')
        ) {
            throw new InvalidArgumentException(
                'Invalid Click API endpoint path.'
            );
        }

        return rtrim($this->requiredConfig('base_url'), '/').'/'.$path;
    }

    private function requiredConfig(string $key): string
    {
        $value = $this->config[$key] ?? null;

        if (! is_string($value) && ! is_int($value)) {
            throw new InvalidArgumentException(
                "Missing Click configuration: {$key}"
            );
        }

        $value = trim((string) $value);

        if ($value === '') {
            throw new InvalidArgumentException(
                "Empty Click configuration: {$key}"
            );
        }

        return $value;
    }
}
