<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Cms;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * A layout (`cms/layouts/{layout}`).
 */
final class LayoutsEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function get(int|string $layoutId, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('cms/layouts/%s', $layoutId), $query, $options);
    }
}
