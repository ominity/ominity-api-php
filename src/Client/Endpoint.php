<?php

declare(strict_types=1);

namespace Ominity\Api\Client;

/**
 * The base of every endpoint class, and the extension point for module endpoints this library does not ship:
 *
 * ```php
 * final class LoyaltyEndpoint extends Endpoint
 * {
 *     public function balance(int $customerId): Resource
 *     {
 *         return $this->getResource($this->path('loyalty/customers/%s/balance', $customerId));
 *     }
 * }
 *
 * $loyalty = new LoyaltyEndpoint($channel);
 * ```
 */
abstract class Endpoint
{
    public function __construct(protected readonly BaseClient $client)
    {
    }

    /**
     * Fills `%s` placeholders with URL-encoded path segments: `path('commerce/customers/%s', $id)`.
     */
    protected function path(string $format, int|string ...$segments): string
    {
        foreach ($segments as $segment) {
            if ((string) $segment === '') {
                throw new \InvalidArgumentException("An identifier in '{$format}' is empty.");
            }
        }

        return vsprintf($format, array_map(fn (int|string $segment): string => rawurlencode((string) $segment), $segments));
    }

    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    protected function getResource(string $path, array $query = [], ?RequestOptions $options = null): Resource
    {
        return Resource::fromResponse($this->client->request(HttpMethod::Get, $path, $query, null, $options));
    }

    /**
     * A page of a list. `page` and `limit` (25 by default, at most 100) go in `$query` with filters, sorts and includes.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    protected function getPage(string $path, array $query = [], ?string $resourceKey = null, ?RequestOptions $options = null): Page
    {
        $page = isset($query['page']) && is_numeric($query['page']) ? max(1, (int) $query['page']) : 1;
        $limit = isset($query['limit']) && is_numeric($query['limit']) ? (int) $query['limit'] : Page::DEFAULT_LIMIT;

        $response = $this->client->request(HttpMethod::Get, $path, $query, null, $options);

        return Page::fromResponse(
            $response,
            $page,
            $limit,
            $resourceKey,
            fn (int $other): Page => $this->getPage($path, ['page' => $other] + $query, $resourceKey, $options),
        );
    }

    /**
     * @param array<mixed> $body
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    protected function postResource(string $path, array $body = [], ?RequestOptions $options = null, array $query = []): Resource
    {
        return Resource::fromResponse($this->client->request(HttpMethod::Post, $path, $query, $body, $options));
    }

    /**
     * @param array<mixed> $body
     * @throws ApiException
     */
    protected function patchResource(string $path, array $body, ?RequestOptions $options = null): Resource
    {
        return Resource::fromResponse($this->client->request(HttpMethod::Patch, $path, [], $body, $options));
    }

    /**
     * @param array<mixed> $body
     * @throws ApiException
     */
    protected function putResource(string $path, array $body, ?RequestOptions $options = null): Resource
    {
        return Resource::fromResponse($this->client->request(HttpMethod::Put, $path, [], $body, $options));
    }

    /**
     * An empty resource (with its metadata) for a 204 answer.
     *
     * @param array<mixed>|null $body
     * @throws ApiException
     */
    protected function deleteResource(string $path, ?RequestOptions $options = null, ?array $body = null): Resource
    {
        return Resource::fromResponse($this->client->request(HttpMethod::Delete, $path, [], $body, $options));
    }
}
