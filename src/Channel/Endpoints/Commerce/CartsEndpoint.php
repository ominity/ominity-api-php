<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Channel\ChannelClient;
use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Carts and checkout (`commerce/carts`).
 *
 * A cart made here answers its token once; {@see create()} keeps it on the client (`Ominity-Cart-Token` from then on).
 * Store it with the cart id (`$channel->getCartToken()`) and give it back with `setCartToken()` on later requests.
 */
final class CartsEndpoint extends Endpoint
{
    public function __construct(private readonly ChannelClient $channel)
    {
        parent::__construct($channel);
    }

    /**
     * A cart of the key's channel in the request's currency, for the signed-in customer when there is one.
     *
     * @param array<string, mixed> $data `country` (required), `email`, `items` (`productId`, `productOfferId`,
     *                                   `quantity`), `promotionCodes`.
     * @throws ApiException
     */
    public function create(array $data, ?RequestOptions $options = null): Resource
    {
        $cart = $this->postResource('commerce/carts', $data, $options);
        $token = $cart->get('token');

        if (is_string($token) && $token !== '') {
            $this->channel->setCartToken($token);
        }

        return $cart;
    }

    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function get(string $cartId, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/carts/%s', $cartId), $query, $options);
    }

    /**
     * Contact and address details, `shippingMethodId`, promotion codes.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function update(string $cartId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->path('commerce/carts/%s', $cartId), $data, $options);
    }

    /**
     * @param array<string, mixed> $data `productId`, `productOfferId`, `quantity`.
     * @throws ApiException
     */
    public function addItem(string $cartId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/carts/%s/items', $cartId), $data, $options);
    }

    /**
     * @param array<string, mixed> $data E.g. `quantity`.
     * @throws ApiException
     */
    public function updateItem(string $cartId, int|string $itemId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->path('commerce/carts/%s/items/%s', $cartId, $itemId), $data, $options);
    }

    /**
     * @throws ApiException
     */
    public function removeItem(string $cartId, int|string $itemId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('commerce/carts/%s/items/%s', $cartId, $itemId), $options);
    }

    /**
     * The shipping methods the cart can use.
     *
     * @throws ApiException
     */
    public function shippingMethods(string $cartId, ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/carts/%s/shipping-methods', $cartId), [], 'shipping_methods', $options);
    }

    /**
     * Places the order, priced on the server. The API requires an `Idempotency-Key`: one is generated, or pass your
     * own with `RequestOptions::idempotent()` and reuse it when you retry, so a retry returns the same order.
     *
     * @param array<string, mixed> $data `email`, `notes`.
     * @throws ApiException
     */
    public function checkout(string $cartId, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/carts/%s/checkout', $cartId), $data, $options);
    }
}
