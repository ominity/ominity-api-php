<?php

namespace Tests\Ominity\Api\Endpoints;

class CollectionPaginationTest extends EndpointTestCase
{
    private function page($ids, $next = null, $previous = null)
    {
        return json_decode(json_encode([
            '_embedded' => ['orders' => array_map(function ($id) {
                return ['resource' => 'order', 'id' => $id];
            }, $ids)],
            'count' => 5,
            '_links' => [
                'self' => ['href' => 'https://api.ominity.com/v1/commerce/orders?page=1'],
                'next' => $next ? ['href' => $next, 'type' => 'application/hal+json'] : null,
                'previous' => $previous ? ['href' => $previous, 'type' => 'application/hal+json'] : null,
            ],
        ]));
    }

    public function testIteratorFollowsNextLinks()
    {
        $client = $this->client(
            $this->page([1, 2], 'https://api.ominity.com/v1/commerce/orders?page=2&limit=2'),
            $this->page([3, 4], 'https://api.ominity.com/v1/commerce/orders?page=3&limit=2'),
            $this->page([5])
        );

        $ids = [];
        foreach ($client->commerce->orders->iterator(null, 2) as $order) {
            $ids[] = $order->id;
        }

        $this->assertSame([1, 2, 3, 4, 5], $ids);
        $this->assertCount(3, $this->adapter->requests);
        $this->assertSame('https://api.ominity.com/v1/commerce/orders?page=3&limit=2', $this->adapter->lastRequest()['url']);
    }

    public function testFirstAndLastUseTheItemsOfThePageNotTheTotal()
    {
        $client = $this->client($this->page([1, 2], 'https://api.ominity.com/v1/commerce/orders?page=2'));

        $orders = $client->commerce->orders->page(1, 2);

        $this->assertSame(5, $orders->count);
        $this->assertSame(1, $orders->first()->id);
        $this->assertSame(2, $orders->last()->id);
        $this->assertTrue($orders->hasNext());
        $this->assertFalse($orders->hasPrevious());
    }

    public function testAListWithoutEmbeddedItemsIsEmpty()
    {
        $client = $this->client($this->json('{"count": 0, "_links": {"self": {"href": "x"}, "next": null}}'));

        $orders = $client->commerce->orders->all();

        $this->assertCount(0, $orders);
        $this->assertNull($orders->first());
        $this->assertNull($orders->last());
        $this->assertFalse($orders->hasNext());
    }

    public function testFiltersWithOperatorsAndSearchAreSentAsBracketedParameters()
    {
        $client = $this->client($this->page([]));

        $client->commerce->orders->page(2, 50, [
            'filter' => ['totalAmount' => ['gte' => 100], 'status' => ['open', 'paid'], 'search' => 'Northwind'],
            'sort' => '-createdAt',
        ]);

        $this->assertSame(
            'page=2&limit=50&filter[totalAmount][gte]=100&filter[status][0]=open&filter[status][1]=paid&filter[search]=Northwind&sort=-createdAt',
            urldecode(parse_url($this->adapter->lastRequest()['url'], PHP_URL_QUERY))
        );
    }
}
