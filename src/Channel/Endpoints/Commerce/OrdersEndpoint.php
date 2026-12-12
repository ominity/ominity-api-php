<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Orders (`commerce/orders/{order}`), reached through the cart token of their cart or their signed-in user.
 */
final class OrdersEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function get(int|string $orderId, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/orders/%s', $orderId), $query, $options);
    }

    /**
     * Starts a payment of the order's unpaid amount. Send the payer to `$payment->link('checkout')`; they come back
     * to `$redirectUrl` (on one of the channel's domains). The API requires an `Idempotency-Key`: one is generated, or
     * pass your own with `RequestOptions::idempotent()` and reuse it on retries.
     *
     * @param array<string, mixed> $data E.g. `issuerId` (one of `$channel->commerce->paymentMethods->issuers()`).
     * @throws ApiException
     */
    public function createPayment(int|string $orderId, int $paymentMethodId, string $redirectUrl, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/orders/%s/payments', $orderId), [
            'paymentMethodId' => $paymentMethodId,
            'redirectUrl' => $redirectUrl,
        ] + $data, $options);
    }

    /**
     * The payments of an order (`payments`).
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function payments(int|string $orderId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/orders/%s/payments', $orderId), $query, 'payments', $options);
    }

    /**
     * A payment of an order.
     *
     * @throws ApiException
     */
    public function payment(int|string $orderId, int|string $paymentId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/orders/%s/payments/%s', $orderId, $paymentId), [], $options);
    }

    /**
     * Cancels an order that is not paid yet (a draft, or one waiting for payment without a payment in progress) and
     * answers it. An order that was paid, shipped or completed answers 422 (`order.not_cancellable`), one with a
     * payment in progress 422 (`order.payment_in_progress`); a cancelled order is answered as it is. Needs the
     * customer's `orders.place`, or the order's own user.
     *
     * @throws ApiException
     */
    public function cancel(int|string $orderId, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/orders/%s/cancellation', $orderId), [], $options);
    }
}
