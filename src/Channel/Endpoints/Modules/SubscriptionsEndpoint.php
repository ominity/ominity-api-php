<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Modules;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The Subscriptions module (`extensions/subscriptions/customers/{customer}/…`), with the customer permissions of the signed-in
 * user.
 */
final class SubscriptionsEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('extensions/subscriptions/customers/%s', $customerId), $query, 'subscriptions', $options);
    }

    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function get(int|string $customerId, int|string $subscriptionId, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('extensions/subscriptions/customers/%s/%s', $customerId, $subscriptionId), $query, $options);
    }

    /**
     * Cancels the subscription: `timing` (`immediate` or `period_end`, where the merchant allows a choice) and
     * `quoteId`: without it the answer is a quote of the cancellation, with the quote's id it is scheduled.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function cancel(int|string $customerId, int|string $subscriptionId, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/subscriptions/customers/%s/%s/cancellation', $customerId, $subscriptionId), $data, $options);
    }

    /**
     * Withdraws a scheduled cancellation.
     *
     * @throws ApiException
     */
    public function revokeCancellation(int|string $customerId, int|string $subscriptionId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('extensions/subscriptions/customers/%s/%s/cancellation', $customerId, $subscriptionId), $options);
    }

    /**
     * What the subscription can change to (offers, seats, timing).
     *
     * @throws ApiException
     */
    public function changeOptions(int|string $customerId, int|string $subscriptionId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('extensions/subscriptions/customers/%s/%s/options', $customerId, $subscriptionId), [], $options);
    }

    /**
     * Prices a change without making it: `toOfferId`, `seats`, `timing` (`immediate` or `period_end`). Confirm it
     * with {@see createChange()} and the quote's id.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function quoteChange(int|string $customerId, int|string $subscriptionId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/subscriptions/customers/%s/%s/changes/quote', $customerId, $subscriptionId), $data, $options);
    }

    /**
     * Makes a quoted change: `quoteId`, and `promotionCodes` for the order of an immediate upgrade.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function createChange(int|string $customerId, int|string $subscriptionId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/subscriptions/customers/%s/%s/changes', $customerId, $subscriptionId), $data, $options);
    }

    /**
     * Withdraws a scheduled change (204).
     *
     * @throws ApiException
     */
    public function cancelChange(int|string $customerId, int|string $subscriptionId, int|string $changeId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('extensions/subscriptions/customers/%s/%s/changes/%s', $customerId, $subscriptionId, $changeId), $options);
    }
}
