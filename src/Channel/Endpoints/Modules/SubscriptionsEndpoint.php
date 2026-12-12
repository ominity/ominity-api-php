<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Modules;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The Subscriptions module (`subscriptions/customers/{customer}/…`), with the customer permissions of the signed-in
 * user. Options and changes follow the route contract of channel-api-clients.md §10.4.
 */
final class SubscriptionsEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('subscriptions/customers/%s', $customerId), $query, 'subscriptions', $options);
    }

    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function get(int|string $customerId, int|string $subscriptionId, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('subscriptions/customers/%s/%s', $customerId, $subscriptionId), $query, $options);
    }

    /**
     * Quotes or schedules the cancellation, as the data says (e.g. `confirm`, `reason`).
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function cancel(int|string $customerId, int|string $subscriptionId, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('subscriptions/customers/%s/%s/cancellation', $customerId, $subscriptionId), $data, $options);
    }

    /**
     * Withdraws a scheduled cancellation.
     *
     * @throws ApiException
     */
    public function revokeCancellation(int|string $customerId, int|string $subscriptionId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('subscriptions/customers/%s/%s/cancellation', $customerId, $subscriptionId), $options);
    }

    /**
     * What the subscription can change to (products, intervals). Route contract §10.4.
     *
     * @throws ApiException
     */
    public function changeOptions(int|string $customerId, int|string $subscriptionId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('subscriptions/customers/%s/%s/options', $customerId, $subscriptionId), [], $options);
    }

    /**
     * Prices a change without making it. Route contract §10.4.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function quoteChange(int|string $customerId, int|string $subscriptionId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('subscriptions/customers/%s/%s/changes/quote', $customerId, $subscriptionId), $data, $options);
    }

    /**
     * Route contract §10.4.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function createChange(int|string $customerId, int|string $subscriptionId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('subscriptions/customers/%s/%s/changes', $customerId, $subscriptionId), $data, $options);
    }

    /**
     * Withdraws a scheduled change. Route contract §10.4.
     *
     * @throws ApiException
     */
    public function cancelChange(int|string $customerId, int|string $subscriptionId, int|string $changeId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('subscriptions/customers/%s/%s/changes/%s', $customerId, $subscriptionId, $changeId), $options);
    }
}
