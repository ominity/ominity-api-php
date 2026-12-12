<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\ReadEndpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Published products (`commerce/products`); `include=offers` gives the active offers priced for the visitor.
 */
final class ProductsEndpoint extends ReadEndpoint
{
    public function __construct(BaseClient $client)
    {
        parent::__construct($client, 'commerce/products', 'products');
    }

    /**
     * Active offers of a published product.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function offers(int|string $productId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/products/%s/offers', $productId), $query, 'product_offers', $options);
    }

    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function offer(int|string $productId, int|string $offerId, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/products/%s/offers/%s', $productId, $offerId), $query, $options);
    }
}
