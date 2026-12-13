<?php

declare(strict_types=1);

namespace Tests\Ominity\Admin;

use Ominity\Api\Admin\AdminClient;
use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\RequestOptions;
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

    public function testInvoiceWritesSendIfMatchAndTheirIdempotencyKey(): void
    {
        $http = new MockHttpAdapter(
            MockHttpAdapter::json(['resource' => 'invoice', 'id' => 42, 'status' => 'unpaid', 'paymentId' => 9], 200, ['X-Execution-Id' => 'exec-1']),
            MockHttpAdapter::json(['resource' => 'order', 'id' => 7]),
            MockHttpAdapter::json(['status' => 422, 'code' => 'invoice.not_draft', 'title' => 'Unprocessable Entity', 'detail' => 'Validation failed for the request', 'errors' => ['invoice' => ['Only draft invoices can be issued.']]], 422),
        );
        $admin = new AdminClient('https://shop.example.test', 'admin_key', $http);

        $invoice = $admin->invoices->recordPayment(42, ['amount' => 50, 'reference' => 'NW-1'], new RequestOptions('nw-pay-1', '"abc"'));
        $this->assertSame('POST', $http->last()['method']);
        $this->assertSame('https://shop.example.test/api/admin/v1/commerce/invoices/42/payments', $http->last()['url']);
        $this->assertSame('"abc"', $http->lastHeader('If-Match'));
        $this->assertSame('nw-pay-1', $http->lastHeader('Idempotency-Key'));
        $this->assertSame(9, $invoice->paymentId);
        $this->assertSame('exec-1', $invoice->executionId());

        $admin->orders->removeLine(7, 3);
        $this->assertSame('DELETE', $http->last()['method']);
        $this->assertSame('https://shop.example.test/api/admin/v1/commerce/orders/7/lines/3', $http->last()['url']);

        try {
            $admin->invoices->issue(42);
            $this->fail('Expected an ApiException.');
        } catch (ApiException $exception) {
            $this->assertSame('invoice.not_draft', $exception->errorCode);
        }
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
