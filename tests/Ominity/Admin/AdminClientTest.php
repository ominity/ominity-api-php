<?php

declare(strict_types=1);

namespace Tests\Ominity\Admin;

use Ominity\Api\Admin\AdminClient;
use Ominity\Api\Client\ApiException;
use PHPUnit\Framework\TestCase;
use Tests\Ominity\TestHelpers\MockHttpAdapter;

final class AdminClientTest extends TestCase
{
    public function testWhoamiWithTheAdminKeyAsBearer(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(['resource' => 'api_key', 'kind' => 'admin', 'scopes' => ['commerce.orders.view']]));
        $admin = new AdminClient('https://shop.example.test', 'admin_key_123', $http);

        $key = $admin->whoami();

        $this->assertSame('https://shop.example.test/api/admin/v1/whoami', $http->last()['url']);
        $this->assertSame('Bearer admin_key_123', $http->lastHeader('Authorization'));
        $this->assertNull($http->lastHeader('Ominity-Key'));
        $this->assertSame('admin', $key->kind);
        $this->assertSame(['commerce.orders.view'], $key->scopes);
    }

    public function testRecordsOfATypeAndGraphQL(): void
    {
        $http = new MockHttpAdapter(
            MockHttpAdapter::json(['_embedded' => ['products' => [['resource' => 'product', 'id' => 7, 'sku' => 'NW-7']]], 'count' => 1, '_links' => []]),
            MockHttpAdapter::json(['resource' => 'product', 'id' => 7, 'sku' => 'NW-7']),
            MockHttpAdapter::json(['data' => ['products' => ['nodes' => [['id' => 7]]]]]),
        );
        $admin = new AdminClient('https://shop.example.test', 'admin_key', $http);

        $page = $admin->records('commerce/products')->list(['filter' => ['sku' => 'NW-7'], 'limit' => 5]);
        $this->assertSame('https://shop.example.test/api/admin/v1/commerce/products?filter%5Bsku%5D=NW-7&limit=5', $http->last()['url']);
        $this->assertSame('NW-7', $page->items()[0]->sku);

        $product = $admin->records('/commerce/products/')->get(7, ['include' => 'offers']);
        $this->assertSame('https://shop.example.test/api/admin/v1/commerce/products/7?include=offers', $http->last()['url']);
        $this->assertSame('NW-7', $product->sku);

        $result = $admin->graphql('{ products { nodes { id } } }');
        $this->assertSame('POST', $http->last()['method']);
        $this->assertSame(7, $result->data['products']['nodes'][0]['id']);
    }

    public function testAnyRouteThroughRequest(): void
    {
        $http = new MockHttpAdapter();
        $admin = (new AdminClient('https://shop.example.test', 'admin_key', $http))->setLanguage('en');

        $admin->request('POST', 'commerce/orders', ['dry' => true], ['lines' => []]);

        $this->assertSame('https://shop.example.test/api/admin/v1/commerce/orders?dry=true', $http->last()['url']);
        $this->assertNotNull($http->lastHeader('Idempotency-Key'));
        $this->assertSame('en', $http->lastHeader('Accept-Language'));
    }

    public function testAPublishableKeyIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new AdminClient('https://shop.example.test', 'pk_public', new MockHttpAdapter());
    }

    public function testWithoutAKeyNothingIsSent(): void
    {
        $http = new MockHttpAdapter();
        $admin = new AdminClient('https://shop.example.test', null, $http);

        try {
            $admin->whoami();
            $this->fail('Expected a LogicException.');
        } catch (\LogicException) {
            $this->assertSame([], $http->requests);
        }
    }

    public function testErrors(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json([
            'status' => 403,
            'code' => 'scope_missing',
            'title' => 'Forbidden Request',
            'detail' => 'The key lacks the scope.',
            '_links' => ['documentation' => ['href' => 'https://docs.ominity.com/overview/handling-errors']],
        ], 403));
        $admin = new AdminClient('https://shop.example.test', 'admin_key', $http);

        try {
            $admin->whoami();
            $this->fail('Expected an ApiException.');
        } catch (ApiException $e) {
            $this->assertTrue($e->isForbidden());
            $this->assertSame('scope_missing', $e->errorCode);
            $this->assertSame('https://docs.ominity.com/overview/handling-errors', $e->documentationUrl);
        }
    }
}
