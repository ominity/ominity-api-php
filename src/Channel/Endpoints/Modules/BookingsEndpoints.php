<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Modules;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\ReadEndpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The Bookings module (`extensions/bookings/…`): enabled events, their occurrences with places left, and locations. Booking
 * goes through the cart and checkout (an occurrence is an offer like any other).
 */
final class BookingsEndpoints extends Endpoint
{
    public ReadEndpoint $events;

    public ReadEndpoint $locations;

    public function __construct(BaseClient $client)
    {
        parent::__construct($client);

        $this->events = new ReadEndpoint($client, 'extensions/bookings/events', 'bookingsEvents');
        $this->locations = new ReadEndpoint($client, 'extensions/bookings/locations', 'bookingsLocations');
    }

    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function occurrences(int|string $eventId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('extensions/bookings/events/%s/occurrences', $eventId), $query, 'bookingsEventOccurrences', $options);
    }

    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function occurrence(int|string $eventId, int|string $occurrenceId, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('extensions/bookings/events/%s/occurrences/%s', $eventId, $occurrenceId), $query, $options);
    }
}
