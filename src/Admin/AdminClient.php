<?php

declare(strict_types=1);

namespace Ominity\Api\Admin;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\HttpMethod;
use Ominity\Api\Client\Resource;
use Ominity\Api\HttpAdapter\ResponseAwareHttpAdapterInterface;
use Ominity\Api\Idempotency\IdempotencyKeyGeneratorContract;

/**
 * The Admin API (`{baseUrl}/api/admin/v1`): server-side work with an admin key and its scopes. Server use only.
 *
 * The Admin API has `whoami` today; endpoints are added here as the API grows. Until then, call any route with
 * {@see request()}.
 *
 * ```php
 * $admin = new AdminClient('https://shop.example.test', $adminKey);
 * $key = $admin->whoami();
 * ```
 */
final class AdminClient extends BaseClient
{
    public const API_PREFIX = '/api/admin/v1';

    private ?string $key = null;

    /**
     * @param string $baseUrl The installation, e.g. `https://shop.example.test` (the client adds `/api/admin/v1`).
     * @param string|null $key An admin API key, sent as the bearer.
     * @param ResponseAwareHttpAdapterInterface|\GuzzleHttp\ClientInterface|null $httpClient
     */
    public function __construct(
        string $baseUrl,
        ?string $key = null,
        mixed $httpClient = null,
        ?IdempotencyKeyGeneratorContract $idempotencyKeyGenerator = null,
    ) {
        parent::__construct($baseUrl, $httpClient, $idempotencyKeyGenerator);

        if ($key !== null) {
            $this->setKey($key);
        }
    }

    public function prefix(): string
    {
        return self::API_PREFIX;
    }

    public function setKey(string $key): static
    {
        $key = trim($key);

        if ($key === '' || preg_match('/\s/', $key)) {
            throw new \InvalidArgumentException('An Admin API key is a non-empty string without spaces.');
        }

        if (str_starts_with($key, 'pk_')) {
            throw new \InvalidArgumentException('A publishable key (pk_…) is a Channel API key; the Admin API needs an admin key.');
        }

        $this->key = $key;

        return $this;
    }

    /**
     * The key itself: its kind, scopes and expiry (`GET whoami`).
     *
     * @throws ApiException
     */
    public function whoami(): Resource
    {
        return Resource::fromResponse($this->request(HttpMethod::Get, 'whoami'));
    }

    protected function authenticationHeaders(): array
    {
        if ($this->key === null) {
            throw new \LogicException('Set the admin key first (setKey()).');
        }

        return ['Authorization' => 'Bearer ' . $this->key];
    }
}
