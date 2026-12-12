<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Cms;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Routes (`cms/routes`): the list for sitemaps and static paths, and resolving a path to its route with its page or
 * entry and the alternates per language. Route contract §10.5 of channel-api-clients.md.
 */
final class RoutesEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage('cms/routes', $query, 'routes', $options);
    }

    /**
     * @param array<string, mixed> $query
     * @return \Generator<int, Resource>
     * @throws ApiException
     */
    public function iterate(array $query = [], ?RequestOptions $options = null): \Generator
    {
        return $this->list($query, $options)->iterate();
    }

    /**
     * The route of a path, e.g. `/nl/producten/hemd`, with its page or entry.
     *
     * @param array<string, mixed> $query E.g. `include`.
     * @throws ApiException
     */
    public function resolve(string $path, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource('cms/routes/resolve', ['path' => $path] + $query, $options);
    }
}
