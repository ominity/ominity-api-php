<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Tracking events (`POST tracking/events`), public: 60 per minute per visitor, 600 per visitor IP address. Send events
 * only when the visitor consented to tracking.
 *
 * The visitor is `setVisitorId()` (`Ominity-Visitor`) or `visitorId` in the event (a UUID); without one the API makes
 * a new visitor. The answer (202) carries its `visitorId`: keep it (a cookie) and send it with every later event. The
 * user is only ever the signed-in one; the IP address and agent are the requester's, or what a server forwards with
 * its secret key (`setVisitor()`).
 */
final class TrackingEndpoint extends Endpoint
{
    /**
     * Records an event: `event` (required, e.g. `page_view`), `timestamp` (ISO 8601; now when left out), `url`,
     * `title`, `referrer`, `utm` (e.g. `['source' => 'newsletter']`), `metadata` and `visitorId`.
     *
     * @param array<string, mixed> $event
     * @throws ApiException
     */
    public function sendEvent(array $event, ?RequestOptions $options = null): Resource
    {
        $event['timestamp'] ??= (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM);

        return $this->postResource('tracking/events', $event, $options);
    }
}
