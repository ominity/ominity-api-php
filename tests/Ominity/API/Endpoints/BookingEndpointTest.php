<?php

namespace Tests\Ominity\Api\Endpoints;

use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\Resources\Modules\Bookings\Booking;
use Ominity\Api\Resources\Modules\Bookings\EventOccurrence;

class BookingEndpointTest extends EndpointTestCase
{
    private const BOOKING = '{
        "resource": "bookings_booking",
        "id": 5,
        "status": "confirmed",
        "eventId": 7,
        "eventOccurrenceId": "0193a1b2-0000-7000-8000-0000000000aa",
        "number": "B-2026-0005",
        "customerId": 3,
        "orderId": 12,
        "orderLineId": 40,
        "participantsCount": 2,
        "_links": {"self": {"href": "https://api.ominity.com/v1/modules/bookings/5", "type": "application/hal+json"}}
    }';

    public function testMoveSendsOnlyTheFieldsTheApiAccepts()
    {
        $client = $this->client($this->json(self::BOOKING));

        $booking = $client->modules->bookings->move(5, '0193a1b2-0000-7000-8000-0000000000bb', [
            'resetParticipants' => true,
            'notify' => false,
            'unknown' => 'dropped',
        ]);

        $this->assertRequest('PATCH', 'modules/bookings/5', [
            'eventOccurrenceId' => '0193a1b2-0000-7000-8000-0000000000bb',
            'resetParticipants' => true,
            'notify' => false,
        ]);
        $this->assertInstanceOf(Booking::class, $booking);
        $this->assertSame('0193a1b2-0000-7000-8000-0000000000aa', $booking->eventOccurrenceId);
    }

    public function testDeprecatedEndpointUpdateMovesWithTheMisspeltKey()
    {
        $client = $this->client($this->json(self::BOOKING));

        $client->modules->bookings->update(5, [
            'customerId' => 3,
            'eventOccurenceId' => '0193a1b2-0000-7000-8000-0000000000bb',
            'status' => 'confirmed',
            'customFields' => ['note' => 'x'],
            'ignoreCapacity' => true,
        ]);

        $this->assertRequest('PATCH', 'modules/bookings/5', [
            'eventOccurrenceId' => '0193a1b2-0000-7000-8000-0000000000bb',
            'ignoreCapacity' => true,
        ]);
    }

    public function testDeprecatedEndpointUpdateWithoutAnOccurrenceFailsBeforeCallingTheApi()
    {
        $client = $this->client();

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage("pass 'eventOccurrenceId'");

        try {
            $client->modules->bookings->update(5, ['status' => 'cancelled']);
        } finally {
            $this->assertSame([], $this->adapter->requests);
        }
    }

    public function testDeprecatedResourceUpdateMovesToItsOccurrence()
    {
        $client = $this->client($this->json(self::BOOKING), $this->json(self::BOOKING));

        $booking = $client->modules->bookings->get(5);
        $booking->eventOccurenceId = '0193a1b2-0000-7000-8000-0000000000cc';
        $booking->status = 'cancelled';
        $booking->update();

        $this->assertRequest('PATCH', 'modules/bookings/5', [
            'eventOccurrenceId' => '0193a1b2-0000-7000-8000-0000000000cc',
        ]);
    }

    public function testResourceMove()
    {
        $client = $this->client($this->json(self::BOOKING), $this->json(self::BOOKING));

        $client->modules->bookings->get(5)->move('0193a1b2-0000-7000-8000-0000000000dd', ['notify' => true]);

        $this->assertRequest('PATCH', 'modules/bookings/5', [
            'eventOccurrenceId' => '0193a1b2-0000-7000-8000-0000000000dd',
            'notify' => true,
        ]);
    }

    public function testTheMisspeltPropertyStillReadsTheOccurrenceId()
    {
        $client = $this->client($this->json(self::BOOKING));

        $booking = $client->modules->bookings->get(5);

        $this->assertSame('0193a1b2-0000-7000-8000-0000000000aa', $booking->eventOccurenceId);
        $this->assertSame('0193a1b2-0000-7000-8000-0000000000aa', $booking->eventOccurenceId ?? null);
        $this->assertTrue(isset($booking->eventOccurenceId));
    }

    public function testEventOccurrenceIsFetchedWithTheRightIdWhenNotEmbedded()
    {
        $occurrence = '{"resource": "bookings_event_occurrence", "id": "0193a1b2-0000-7000-8000-0000000000aa", "_links": {}}';
        $client = $this->client($this->json(self::BOOKING), $this->json($occurrence), $this->json($occurrence));

        $booking = $client->modules->bookings->get(5);

        $this->assertInstanceOf(EventOccurrence::class, $booking->eventOccurrence());
        $this->assertRequest('GET', 'modules/bookings/events/7/occurrences/0193a1b2-0000-7000-8000-0000000000aa');

        $this->assertInstanceOf(EventOccurrence::class, $booking->eventOccurence());
    }

    public function testEmbeddedEventOccurrenceNeedsNoRequest()
    {
        $booking = json_decode(self::BOOKING);
        $booking->_embedded = (object) ['event_occurrence' => (object) ['resource' => 'bookings_event_occurrence', 'id' => 'abc']];
        $client = $this->client($booking);

        $occurrence = $client->modules->bookings->get(5, ['include' => ['eventOccurrence', 'order.items']])->eventOccurence();

        $this->assertSame('abc', $occurrence->id);
        $this->assertCount(1, $this->adapter->requests);
        $this->assertStringEndsWith('modules/bookings/5?include%5B0%5D=eventOccurrence&include%5B1%5D=order.items', $this->adapter->lastRequest()['url']);
    }
}
