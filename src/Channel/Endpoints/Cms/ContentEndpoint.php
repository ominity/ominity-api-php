<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Cms;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Content entries of a content type (`cms/content/{contentType}`), with every field of their type.
 */
final class ContentEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(string $contentType, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('cms/content/%s', $contentType), $query, null, $options);
    }

    /**
     * @return \Generator<int, Resource>
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function iterate(string $contentType, array $query = [], ?RequestOptions $options = null): \Generator
    {
        return $this->list($contentType, $query, $options)->iterate();
    }

    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function get(string $contentType, string $entryId, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('cms/content/%s/%s', $contentType, $entryId), $query, $options);
    }
}
