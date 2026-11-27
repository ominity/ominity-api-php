<?php

namespace Ominity\Api\Resources\Modules\Bookings;

use Ominity\Api\Resources\BaseResource;
use Ominity\Api\Resources\Commerce\Order;
use Ominity\Api\Resources\Commerce\OrderLine;
use Ominity\Api\Resources\ResourceFactory;
use Ominity\Api\Types\Modules\Bookings\BookingStatus;

/**
 * @property string|null $eventOccurenceId Deprecated since 1.5.0 (misspelt), reads $eventOccurrenceId.
 */
class Booking extends BaseResource
{
    /**
     * Always 'bookings_booking'
     *
     * @var string
     */
    public $resource;

    /**
     * Id of the booking.
     *
     * @var int
     */
    public $id;

    /**
     * The booking number.
     *
     * @var string
     */
    public $number;

    /**
     * The ID of the order this booking belongs to.
     *
     * @var int
     */
    public $orderId;

    /**
     * The ID of the order item this booking belongs to.
     *
     * @var int
     */
    public $orderLineId;

    /**
     * The ID of the customer this booking belongs to.
     *
     * @var int|null
     */
    public $customerId;

    /**
     * The ID of the event this booking belongs to.
     *
     * @var int
     */
    public $eventId;

    /**
     * The ID (UUID) of the event occurrence this booking belongs to.
     *
     * @var string|null
     */
    public $eventOccurrenceId;


    /**
     * Status of the booking.
     *
     * @var string
     */
    public $status;

    /**
     * The number of participants in this booking.
     *
     * @var int
     */
    public $participantsCount;

    /**
     * The custom fields of the booking.
     *
     * @deprecated since 1.5.0, the API no longer returns or accepts custom fields on a booking.
     * @var \stdClass|null
     */
    public $customFields;

    /** 
     * UTC datetime the event was last updated in ISO-8601 format.
     *
     * @example "2013-12-25T10:30:54+00:00"
     * @var string
     */
    public $updatedAt;

    /** 
     * UTC datetime the event was created in ISO-8601 format.
     *
     * @example "2013-12-25T10:30:54+00:00"
     * @var string
     */
    public $createdAt;

    /**
     * @var \stdClass
     */
    public $_links;

    /**
     * Get the order related to this booking.
     *
     * @return Order
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function order()
    {
        if (isset($this->_embedded, $this->_embedded->order)) 
        {
            return ResourceFactory::createFromApiResult(
                $this->_embedded->order,
                new Order($this->client)
            );
        }
        
        return $this->client->commerce->orders->get($this->orderId);
    }

    /**
     * Get the order line related to this booking.
     *
     * @return OrderLine
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function orderLine()
    {
        return $this->order()->lines()->get($this->orderLineId);
    }
    
    /**
     * Get the event occurrence related to this booking.
     *
     * @return EventOccurrence
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function eventOccurrence()
    {
        if (isset($this->_embedded, $this->_embedded->event_occurrence)) 
        {
            return ResourceFactory::createFromApiResult(
                $this->_embedded->event_occurrence,
                new EventOccurrence($this->client)
            );
        }
        
        return $this->client->modules->bookings->events->occurrences->getForId($this->eventId, $this->getEventOccurrenceId());
    }

    /**
     * Get the event occurrence related to this booking.
     *
     * @deprecated since 1.5.0, use eventOccurrence().
     * @return EventOccurrence
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function eventOccurence()
    {
        return $this->eventOccurrence();
    }

    /**
     * The ID of the event occurrence this booking belongs to.
     *
     * @return string|null
     */
    public function getEventOccurrenceId()
    {
        return $this->eventOccurenceId ?? $this->eventOccurrenceId;
    }

    /**
     * `eventOccurenceId` (misspelt) is what this SDK documented before 1.5.0, but the API sends
     * `eventOccurrenceId`. Reading the old name returns the occurrence id, unless code set it itself.
     *
     * @deprecated since 1.5.0, read $eventOccurrenceId.
     * @param string $name
     * @return mixed
     */
    public function __get($name)
    {
        if ($name === 'eventOccurenceId') {
            return $this->eventOccurrenceId;
        }

        trigger_error('Undefined property: ' . static::class . '::$' . $name, E_USER_WARNING);

        return null;
    }

    /**
     * @param string $name
     * @return bool
     */
    public function __isset($name)
    {
        return $name === 'eventOccurenceId' && isset($this->eventOccurrenceId);
    }

    /**
     * Get the participants related to this booking.
     *
     * @return ParticipantCollection
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function participants()
    {
        if (isset($this->_embedded, $this->_embedded->participants)) 
        {
            return ResourceFactory::createBaseResourceCollection(
                $this->client, 
                Participant::class,
                $this->_embedded->participants
            );
        }
        
        return $this->client->modules->bookings->participants->listForId($this->id);
    }

    /**
     * Is this booking still pending?
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->status === BookingStatus::PENDING;
    }

    /**
     * Is this booking confirmed?
     *
     * @return bool
     */
    public function isConfirmed()
    {
        return $this->status === BookingStatus::CONFIRMED;
    }

    /**
     * Is this booking cancelled?
     *
     * @return bool
     */
    public function isCancelled()
    {
        return $this->status === BookingStatus::CANCELLED;
    }

    /**
     * Is this booking completed?
     *
     * @return bool
     */
    public function isCompleted()
    {
        return $this->status === BookingStatus::COMPLETED;
    }

    /**
     * Is this booking a no-show?
     *
     * @return bool
     */
    public function isNoShow()
    {
        return $this->status === BookingStatus::NO_SHOW;
    }

    /**
     * Is this booking pending reschedule?
     *
     * @return bool
     */
    public function isPendingReschedule()
    {
        return $this->status === BookingStatus::PENDING_RESCHEDULE;
    }

    /**
     * Is this booking rescheduled?
     *
     * @return bool
     */
    public function isRescheduled()
    {
        return $this->status === BookingStatus::RESCHEDULED;
    }

    /**
     * Move this booking and its participants to another event occurrence.
     *
     * Needs an admin API key with the `bookings.manage` scope.
     *
     * @param string $eventOccurrenceId ID (UUID) of the occurrence to move the booking to.
     * @param array $options resetParticipants, notify, ignoreCapacity (all bool), see BookingEndpoint::move().
     * @return Booking
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function move($eventOccurrenceId, array $options = [])
    {
        return $this->client->modules->bookings->move($this->id, $eventOccurrenceId, $options);
    }

    /**
     * Saves the booking's event occurrence.
     *
     * A booking update only moves the booking now, so this moves it to the occurrence set in
     * `eventOccurrenceId` (or the deprecated `eventOccurenceId`). Changes to the customer, status
     * or custom fields are not sent: the API no longer accepts them.
     *
     * @deprecated since 1.5.0, use move($eventOccurrenceId, $options).
     * @return Booking
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function update()
    {
        @trigger_error(
            'Booking::update() is deprecated since 1.5.0, use Booking::move() instead.',
            E_USER_DEPRECATED
        );

        return $this->move($this->getEventOccurrenceId());
    }
}