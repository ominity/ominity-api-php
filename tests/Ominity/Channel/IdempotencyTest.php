<?php

declare(strict_types=1);

namespace Tests\Ominity\Channel;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Ominity\Api\Channel\ChannelClient;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\HttpAdapter\Guzzle6And7RetryMiddlewareFactory;
use Ominity\Api\Idempotency\FakeIdempotencyKeyGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Ominity\TestHelpers\MockHttpAdapter;

final class IdempotencyTest extends TestCase
{
    public function testReadsCarryNoIdempotencyKey(): void
    {
        $http = new MockHttpAdapter();
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $channel->commerce->products->get(5);

        $this->assertNull($http->lastHeader('Idempotency-Key'));
    }

    /**
     * @return iterable<string, array{\Closure(ChannelClient): mixed, string}>
     */
    public static function writes(): iterable
    {
        yield 'POST' => [fn (ChannelClient $c) => $c->commerce->carts->checkout('c1'), 'POST'];
        yield 'PATCH' => [fn (ChannelClient $c) => $c->account->update(['name' => 'Jamie']), 'PATCH'];
        yield 'PUT' => [fn (ChannelClient $c) => $c->account->updateContactPreferences(['topics' => []]), 'PUT'];
        yield 'DELETE' => [fn (ChannelClient $c) => $c->commerce->carts->removeItem('c1', 3), 'DELETE'];
    }

    #[DataProvider('writes')]
    public function testEveryWriteCarriesAGeneratedKey(\Closure $call, string $method): void
    {
        $http = new MockHttpAdapter();
        $generator = new FakeIdempotencyKeyGenerator();
        $generator->setFakeKey('generated-key');
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http, $generator);

        $call($channel);

        $this->assertSame($method, $http->last()['method']);
        $this->assertSame('generated-key', $http->lastHeader('Idempotency-Key'));
    }

    public function testTheDefaultGeneratorMakesADifferentKeyPerWrite(): void
    {
        $http = new MockHttpAdapter();
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $channel->commerce->orders->createPayment(1, 3, 'https://shop.example.test/done');
        $first = $http->lastHeader('Idempotency-Key');
        $channel->commerce->orders->createPayment(1, 3, 'https://shop.example.test/done');
        $second = $http->lastHeader('Idempotency-Key');

        $this->assertNotNull($first);
        $this->assertSame(32, strlen($first));
        $this->assertNotSame($first, $second);
    }

    public function testAnOwnKeyWinsOverTheGenerator(): void
    {
        $http = new MockHttpAdapter();
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $channel->commerce->carts->checkout('c1', [], RequestOptions::idempotent('order-attempt-7'));

        $this->assertSame('order-attempt-7', $http->lastHeader('Idempotency-Key'));
    }

    public function testIfMatchAndExtraHeaders(): void
    {
        $http = new MockHttpAdapter();
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $channel->commerce->customers->update(4, ['name' => 'Northwind'], RequestOptions::ifMatch('"v2"')->withHeader('X-Trace', 'abc'));

        $this->assertSame('"v2"', $http->lastHeader('If-Match'));
        $this->assertSame('abc', $http->lastHeader('X-Trace'));
    }

    public function testARetriedWriteKeepsItsKey(): void
    {
        $history = [];
        $mock = new MockHandler([
            new ConnectException('Connection refused', new Request('POST', 'https://shop.example.test')),
            new Response(201, ['Content-Type' => 'application/hal+json'], '{"id": 99}'),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push((new Guzzle6And7RetryMiddlewareFactory())->retry(false));
        $stack->push(Middleware::history($history));

        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, new Client(['handler' => $stack]));
        $order = $channel->commerce->carts->checkout('c1');

        $this->assertSame(99, $order->id());
        $this->assertCount(2, $history);
        $first = $history[0]['request']->getHeaderLine('Idempotency-Key');
        $this->assertNotSame('', $first);
        $this->assertSame($first, $history[1]['request']->getHeaderLine('Idempotency-Key'));
    }
}
