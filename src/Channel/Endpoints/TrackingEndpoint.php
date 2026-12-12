<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Tracking events (`POST tracking/events`), public and rate-limited per visitor. The visitor id comes from
 * `setVisitorId()` (`Ominity-Visitor`) or the event. Route contract §10.5 of channel-api-clients.md.
 */
final class TrackingEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $event E.g. `event`, `properties`, `url`, `visitorId`.
     * @throws ApiException
     */
    public function sendEvent(array $event, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('tracking/events', $event, $options);
    }
}
