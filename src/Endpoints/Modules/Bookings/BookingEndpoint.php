<?php

namespace Ominity\Api\Endpoints\Modules\Bookings;

use Ominity\Api\Endpoints\CollectionEndpointAbstract;
use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\OminityApiClient;
use Ominity\Api\Resources\LazyCollection;
use Ominity\Api\Resources\Modules\Bookings\Booking;
use Ominity\Api\Resources\Modules\Bookings\BookingCollection;
use Ominity\Api\Resources\Modules\Bookings\RescheduleRequest;
use Ominity\Api\Resources\ResourceFactory;

class BookingEndpoint extends CollectionEndpointAbstract
{
    protected $resourcePath = "modules/bookings";

    /**
     * RESTful Event resource.
     *
     * @var CalendarEndpoint
     */
    public CalendarEndpoint $calendar;

    /**
     * RESTful Event resource.
     *
     * @var EventEndpoint
     */
    public EventEndpoint $events;

    /**
     * RESTful Location resource.
     *
     * @var LocationEndpoint
     */
    public LocationEndpoint $locations;

    /**
     * RESTful Participant resource.
     *
     * @var ParticipantEndpoint
     */
    public ParticipantEndpoint $participants;

    /**
     * RESTful RescheduleRequest resource.
     *
     * @var RescheduleRequestEndpoint
     */
    public RescheduleRequestEndpoint $rescheduleRequests;

    public function __construct(OminityApiClient $client)
    {
        parent::__construct($client);

        $this->calendar = new CalendarEndpoint($client);
        $this->events = new EventEndpoint($client);
        $this->locations = new LocationEndpoint($client);
        $this->participants = new ParticipantEndpoint($client);
        $this->rescheduleRequests = new RescheduleRequestEndpoint($client);
    }

    /**
     * Get the object that is used by this API. Every API uses one type of object.
     *
     * @return \Ominity\Api\Resources\BaseResource
     */
    protected function getResourceObject()
    {
        return new Booking($this->client);
    }

    /**
     * Get the collection object that is used by this API. Every API uses one type of collection object.
     *
     * @param int $count
     * @param \stdClass $_links
     *
     * @return \Ominity\Api\Resources\BaseCollection
     */
    protected function getResourceCollectionObject($count, $_links)
    {
        return new BookingCollection($this->client, $count, $_links);
    }

    /**
     * Creates a booking in Ominity.
     *
     * @param array $data An array containing details of the booking.
     * @param array $filters
     *
     * @return Booking
     * @throws ApiException
     */
    public function create(array $data = [], array $filters = [])
    {
        return $this->rest_create($data, $filters);
    }

    /**
     * Move a booking and all its participants to another event occurrence.
     *
     * The booking keeps its number, status and order; the price is not recalculated. The API
     * refuses (422, reason in `errors.booking`) a cancelled or rescheduled booking, a booking
     * awaiting a reschedule, the occurrence it is already on, a cancelled occurrence, and an
     * occurrence without capacity unless `ignoreCapacity` is true.
     *
     * Needs an admin API key with the `bookings.manage` scope. Customers move their own booking
     * through a reschedule request instead, see reschedule().
     *
     * @param int $bookingId
     * @param string $eventOccurrenceId ID (UUID) of the occurrence to move the booking to.
     * @param array $options Optional flags:
     *                       - resetParticipants (bool): reset every participant's attendance to "pending".
     *                       - notify (bool): email the customer a new booking confirmation.
     *                       - ignoreCapacity (bool): move even when the occurrence would exceed its capacity.
     * @return Booking
     * @throws ApiException
     */
    public function move($bookingId, $eventOccurrenceId, array $options = [])
    {
        if (empty($bookingId)) {
            throw new ApiException("Invalid booking ID.");
        }

        if (empty($eventOccurrenceId)) {
            throw new ApiException("Invalid event occurrence ID.");
        }

        $body = ['eventOccurrenceId' => (string) $eventOccurrenceId];

        foreach (['resetParticipants', 'notify', 'ignoreCapacity'] as $option) {
            if (array_key_exists($option, $options) && $options[$option] !== null) {
                $body[$option] = (bool) $options[$option];
            }
        }

        return parent::rest_update($bookingId, $body);
    }

    /**
     * Update a booking.
     *
     * `PATCH /modules/bookings/{booking}` only moves a booking to another occurrence now, so this
     * calls move() with the `eventOccurrenceId` (or the old misspelt `eventOccurenceId`) and the
     * move options in $data. `customerId`, `status` and `customFields` can no longer be changed
     * and are left out.
     *
     * @deprecated since 1.5.0, use move($bookingId, $eventOccurrenceId, $options).
     *
     * @param int $bookingId
     * @param array $data
     * @return Booking
     * @throws ApiException
     */
    public function update($bookingId, array $data = [])
    {
        @trigger_error(
            'BookingEndpoint::update() is deprecated since 1.5.0, use BookingEndpoint::move() instead.',
            E_USER_DEPRECATED
        );

        if (empty($bookingId)) {
            throw new ApiException("Invalid booking ID.");
        }

        $eventOccurrenceId = $data['eventOccurrenceId'] ?? $data['eventOccurenceId'] ?? null;

        if (empty($eventOccurrenceId)) {
            throw new ApiException(
                "A booking update only moves the booking to another event occurrence: pass 'eventOccurrenceId'. "
                . "Its customer, status and custom fields can no longer be changed through the API."
            );
        }

        return $this->move($bookingId, $eventOccurrenceId, $data);
    }

    /**
     * Retrieve an Booking from the API.
     *
     * Will throw a ApiException if the page id is invalid or the resource cannot be found.
     *
     * @param int $bookingId
     * @param array $parameters
     *
     * @return Booking
     * @throws ApiException
     */
    public function get($bookingId, array $parameters = [])
    {
        return $this->rest_read($bookingId, $parameters);
    }

    /**
     * Retrieves a collection of Bookings from the API.
     *
     * @param string $page The page number to request
     * @param int $limit
     * @param array $parameters
     *
     * @return BookingCollection
     * @throws ApiException
     */
    public function page($page = null, $limit = null, array $parameters = [])
    {
        return $this->rest_list($page, $limit, $parameters);
    }

    /**
     * This is a wrapper method for page
     *
     * @param array $parameters
     *
     * @return BookingCollection
     * @throws ApiException
     */
    public function all(array $parameters = [])
    {
        return $this->page(null, null, $parameters);
    }

    /**
     * Create an iterator for iterating over pages retrieved from the API.
     *
     * @param string $page The page number to request
     * @param int $limit
     * @param array $parameters
     * @param bool $iterateBackwards Set to true for reverse order iteration (default is false).
     *
     * @return LazyCollection
     */
    public function iterator(?string $page = null, ?int $limit = null, array $parameters = [], bool $iterateBackwards = false): LazyCollection
    {
        return $this->rest_iterator($page, $limit, $parameters, $iterateBackwards);
    }

    /**
     * Reschedule a booking
     * 
     * An active reschedule request is required to reschedule a booking. 
     * With an admin API key (`bookings.manage`) a booking can be moved to
     * another occurrence without a reschedule request, see move().
     *
     * Will throw a ApiException if the booking id is invalid or the resource cannot be found.
     *
     * @param int $bookingId
     * @param array $data
     *
     * @return RescheduleRequest
     * @throws ApiException
     */
    public function reschedule($bookingId, array $data = [])
    {
        $resource = "{$this->getResourcePath()}/" . urlencode($bookingId) . "/reschedule";

        $body = null;
        if (($data === null ? 0 : count($data)) > 0) {
            $body = json_encode($data);
        }

        $result = $this->client->performHttpCall(self::REST_UPDATE, $resource, $body);

        return ResourceFactory::createFromApiResult($result, new RescheduleRequest($this->client));
    }
}