<?php

declare(strict_types=1);

namespace Ominity\Api\Client;

/**
 * A list and its items: `list()` and `get()` on one path, e.g. `commerce/products` and `commerce/products/{id}`.
 */
class ReadEndpoint extends Endpoint
{
    /**
     * @param string $basePath E.g. `commerce/products`.
     * @param string|null $resourceKey The key of the list in `_embedded`, e.g. `products`.
     */
    public function __construct(
        BaseClient $client,
        protected readonly string $basePath,
        protected readonly ?string $resourceKey = null,
    ) {
        parent::__construct($client);
    }

    /**
     * A page of the list. Query: `filter[...]`, `sort`, `include`, `search`, `page`, `limit` (25 by default, at
     * most 100), as the endpoint documents them.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->basePath, $query, $this->resourceKey, $options);
    }

    /**
     * Every item of the list, fetched page by page as the loop goes.
     *
     * @param array<string, mixed> $query
     * @return \Generator<int, Resource>
     * @throws ApiException
     */
    public function iterate(array $query = [], ?RequestOptions $options = null): \Generator
    {
        return $this->list($query, $options)->iterate();
    }

    /**
     * @param array<string, mixed> $query E.g. `include`.
     * @throws ApiException
     */
    public function get(int|string $id, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->basePath . '/' . $this->path('%s', $id), $query, $options);
    }
}
