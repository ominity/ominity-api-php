<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The key's channel and what it offers (`channel`, `channel/languages`, `channel/currencies`, `channel/countries`),
 * and the storefront preview of the request (`preview`).
 */
final class ChannelEndpoint extends Endpoint
{
    /**
     * @throws ApiException
     */
    public function get(?RequestOptions $options = null): Resource
    {
        return $this->getResource('channel', [], $options);
    }

    /**
     * @throws ApiException
     */
    public function languages(?RequestOptions $options = null): Page
    {
        return $this->getPage('channel/languages', [], 'languages', $options);
    }

    /**
     * @throws ApiException
     */
    public function currencies(?RequestOptions $options = null): Page
    {
        return $this->getPage('channel/currencies', [], 'currencies', $options);
    }

    /**
     * @throws ApiException
     */
    public function countries(?RequestOptions $options = null): Page
    {
        return $this->getPage('channel/countries', [], 'countries', $options);
    }

    /**
     * What the preview of this request shows (for a banner): set the token with `setPreview()`. Without one,
     * `active` is false.
     *
     * @throws ApiException
     */
    public function preview(?RequestOptions $options = null): Resource
    {
        return $this->getResource('preview', [], $options);
    }
}
