<?php

declare(strict_types=1);

namespace Tests\Ominity\Channel;

use Ominity\Api\Channel\ChannelClient;
use Ominity\Api\Client\BaseClient;
use PHPUnit\Framework\TestCase;
use Tests\Ominity\TestHelpers\MockHttpAdapter;

final class PaginationTest extends TestCase
{
    /**
     * @param list<int> $ids
     */
    private static function page(array $ids, int $count, ?string $next, string $key = 'products'): \Ominity\Api\HttpAdapter\HttpResponse
    {
        return MockHttpAdapter::json([
            '_embedded' => [$key => array_map(fn (int $id): array => ['id' => $id, 'name' => "Product {$id}"], $ids)],
            'count' => $count,
            '_links' => [
                'self' => ['href' => 'https://internal.host/api/channel/v1/commerce/products'],
                'next' => $next === null ? null : ['href' => $next, 'type' => 'application/hal+json'],
            ],
            '_context' => ['currency' => 'EUR'],
        ]);
    }

    public function testAPageHoldsItsItemsAndTotal(): void
    {
        $http = new MockHttpAdapter(self::page([1, 2], 5, 'https://internal.host/next'));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $page = $channel->commerce->products->list(['limit' => 2, 'filter' => ['slug' => 'shirt'], 'sort' => '-createdAt']);

        $this->assertSame('commerce/products?limit=2&filter%5Bslug%5D=shirt&sort=-createdAt', $http->lastPath());
        $this->assertCount(2, $page);
        $this->assertSame(5, $page->total());
        $this->assertSame(1, $page->page());
        $this->assertSame(3, $page->lastPage());
        $this->assertTrue($page->hasNext());
        $this->assertFalse($page->hasPrevious());
        $this->assertSame('Product 1', $page->items()[0]->name);
        $this->assertSame(['currency' => 'EUR'], $page->meta()?->context);
    }

    public function testTheNextPageIsAskedOfTheBaseUrlWithTheSameQuery(): void
    {
        $http = new MockHttpAdapter(self::page([1, 2], 3, 'https://internal.host/next'), self::page([3], 3, null));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $next = $channel->commerce->products->list(['limit' => 2, 'include' => ['offers', 'category']])->next();

        $this->assertNotNull($next);
        $this->assertSame('https://shop.example.test/api/channel/v1/commerce/products?page=2&limit=2&include=offers%2Ccategory', $http->last()['url']);
        $this->assertSame(2, $next->page());
        $this->assertFalse($next->hasNext());
        $this->assertNull($next->next());
        $this->assertCount(2, $http->requests);
    }

    public function testIterateFetchesPagesOnlyWhenTheLoopReachesThem(): void
    {
        $http = new MockHttpAdapter(
            self::page([1, 2], 5, 'n'),
            self::page([3, 4], 5, 'n'),
            self::page([5], 5, null),
        );
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $items = $channel->commerce->products->iterate(['limit' => 2]);
        $this->assertCount(1, $http->requests);

        $ids = [];
        foreach ($items as $product) {
            $ids[] = $product->id();

            if (count($ids) === 2) {
                $this->assertCount(1, $http->requests, 'The second page is not fetched before the loop needs it.');
            }
        }

        $this->assertSame([1, 2, 3, 4, 5], $ids);
        $this->assertCount(3, $http->requests);
    }

    public function testWithoutLinksTheTotalDecides(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(['_embedded' => ['entries' => [['id' => 'a']]], 'count' => 30]));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $page = $channel->cms->content->list('faq', ['page' => 1]);

        $this->assertSame('cms/content/faq?page=1', $http->lastPath());
        $this->assertSame('a', $page->items()[0]->id());
        $this->assertTrue($page->hasNext());
    }

    public function testAListWithAnotherEmbeddedKeyIsStillRead(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(['_embedded' => ['channel_languages' => [['code' => 'nl'], ['code' => 'en']]], 'count' => 2]));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $languages = $channel->channel->languages();

        $this->assertSame(['nl', 'en'], array_map(fn ($language) => $language->code, $languages->items()));
        $this->assertFalse($languages->hasNext());
    }

    public function testQueryBuilding(): void
    {
        $this->assertSame(
            'filter%5Bcategory%5D=3%2C4&filter%5Bactive%5D=true&include=offers&page=2',
            BaseClient::buildQuery(['filter' => ['category' => [3, 4], 'active' => true], 'include' => ['offers'], 'search' => null, 'page' => 2]),
        );
    }
}
