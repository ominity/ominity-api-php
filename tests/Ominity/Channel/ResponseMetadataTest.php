<?php

declare(strict_types=1);

namespace Tests\Ominity\Channel;

use Ominity\Api\Channel\ChannelClient;
use Ominity\Api\Client\Resource;
use Ominity\Api\HttpAdapter\HttpResponse;
use PHPUnit\Framework\TestCase;
use Tests\Ominity\TestHelpers\MockHttpAdapter;

final class ResponseMetadataTest extends TestCase
{
    public function testMetadataOfAResource(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(
            [
                'id' => 7,
                'name' => 'Shirt',
                'price' => ['amount' => ['value' => '19.99', 'currency' => 'EUR']],
                '_embedded' => ['offers' => [['id' => 1], ['id' => 2]], 'category' => ['id' => 3]],
                '_links' => ['self' => ['href' => 'https://shop.example.test/api/channel/v1/commerce/products/7']],
                '_context' => ['channelId' => 1, 'language' => 'nl', 'currency' => 'EUR', 'signedIn' => false, 'customerId' => null, 'priceDisplay' => 'inclusive'],
            ],
            200,
            [
                'X-Execution-Id' => 'exe_9',
                'X-RateLimit-Limit' => '120',
                'X-RateLimit-Remaining' => '119',
                'Content-Language' => 'nl',
                'ETag' => '"abc"',
                'Idempotency-Key' => 'k1',
            ],
        ));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $product = $channel->commerce->products->get(7, ['include' => 'offers']);

        $this->assertSame('commerce/products/7?include=offers', $http->lastPath());
        $this->assertSame('Shirt', $product->name);
        $this->assertSame('Shirt', $product['name']);
        $this->assertSame('19.99', $product->get('price.amount.value'));
        $this->assertTrue($product->has('price.amount.currency'));
        $this->assertFalse($product->has('price.nothing'));
        $this->assertSame('https://shop.example.test/api/channel/v1/commerce/products/7', $product->link('self'));
        $offers = $product->embedded('offers');
        $this->assertIsArray($offers);
        $this->assertSame(2, $offers[1]->id());
        $category = $product->embedded('category');
        $this->assertInstanceOf(Resource::class, $category);
        $this->assertSame(3, $category->id());
        $this->assertSame('nl', $product->context()['language'] ?? null);

        $meta = $product->meta();
        $this->assertNotNull($meta);
        $this->assertSame(200, $meta->status);
        $this->assertSame('exe_9', $meta->executionId);
        $this->assertSame(120, $meta->rateLimit?->limit);
        $this->assertSame(119, $meta->rateLimit?->remaining);
        $this->assertSame('nl', $meta->contentLanguage);
        $this->assertSame('"abc"', $product->etag());
        $this->assertSame('k1', $meta->idempotencyKey);
        $this->assertSame('EUR', $meta->context['currency'] ?? null);
    }

    public function testAResourceIsImmutable(): void
    {
        $resource = new Resource(['id' => 1]);

        $this->expectException(\LogicException::class);

        $resource['id'] = 2;
    }

    public function testGraphQLCostAndErrors(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(
            ['data' => ['products' => [['id' => 1]]], 'errors' => [['message' => 'Field "x" is not defined.']]],
            200,
            ['Ominity-Query-Cost' => '26'],
            'application/json',
        ));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $result = $channel->graphql->query('query ($n: Int) { products(first: $n) { id } }', ['n' => 1], 'Products');

        $this->assertSame('graphql', $http->lastPath());
        $this->assertSame(['query' => 'query ($n: Int) { products(first: $n) { id } }', 'variables' => ['n' => 1], 'operationName' => 'Products'], $http->lastBody());
        $this->assertSame(26, $result->meta()?->queryCost);
        $this->assertSame(1, $result->get('data.products.0.id'));
        $this->assertSame('Field "x" is not defined.', $result->get('errors.0.message'));
    }

    public function testANoContentAnswerIsAnEmptyResourceWithItsMetadata(): void
    {
        $http = new MockHttpAdapter(new HttpResponse(204, ['X-Execution-Id' => 'exe_del'], ''));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', 'token', $http);

        $result = $channel->commerce->customers->addresses->delete(4, 9);

        $this->assertTrue($result->isEmpty());
        $this->assertSame(204, $result->meta()?->status);
        $this->assertSame('exe_del', $result->executionId());
    }

    public function testInvoicePdf(): void
    {
        $http = new MockHttpAdapter(new HttpResponse(200, ['Content-Type' => 'application/pdf'], '%PDF-1.7 bytes'));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', 'token', $http);

        $pdf = $channel->commerce->invoices->pdf(31);

        $this->assertSame('commerce/invoices/31/pdf', $http->lastPath());
        $this->assertSame('application/pdf', $http->lastHeader('Accept'));
        $this->assertSame('%PDF-1.7 bytes', $pdf->body);
        $this->assertNull($pdf->data);
        $this->assertSame('application/pdf', $pdf->contentType());
    }
}
