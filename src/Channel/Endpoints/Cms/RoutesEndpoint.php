<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Cms;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Page routes (`cms/routes`), for storefront routers, sitemaps and static params. A route is `name` (`page`),
 * `locale`, `parameters` (`id`, `slug`; the home page's slug is `/`) and `alternates` (the route per language of the
 * channel). Pages only: products, categories and content entries keep the storefront's own URL patterns.
 */
final class RoutesEndpoint extends Endpoint
{
    /**
     * The route of every page, in the request's language (`routes`). Filters: `filter[id]`, `filter[slug]` (partial,
     * exact when it starts with `/`), `filter[published]`, `filter[publishedAt]`; sorts: `id`, `publishedAt`.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage('cms/routes', $query, 'routes', $options);
    }

    /**
     * @param array<string, mixed> $query
     * @return \Generator<int, Resource>
     * @throws ApiException
     */
    public function iterate(array $query = [], ?RequestOptions $options = null): \Generator
    {
        return $this->list($query, $options)->iterate();
    }

    /**
     * The route of a path (without the domain or the storefront's language prefix; `/` is the home page), in the
     * language whose slug the path is, with the page in `_embedded.page` (`include=content` adds its components).
     * When `locale` differs from the request's language, redirect to the route of `alternates`. No page answers 404.
     *
     * @param array<string, mixed> $query E.g. `['include' => 'content']`.
     * @throws ApiException
     */
    public function resolve(string $path, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource('cms/routes/resolve', ['path' => $path] + $query, $options);
    }
}
