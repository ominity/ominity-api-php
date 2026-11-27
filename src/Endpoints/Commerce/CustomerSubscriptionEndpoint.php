<?php

namespace Ominity\Api\Endpoints\Commerce;

use Ominity\Api\Resources\LazyCollection;
use Ominity\Api\Endpoints\CollectionEndpointAbstract;
use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\OminityApiClient;
use Ominity\Api\Resources\Commerce\Customer;
use Ominity\Api\Resources\Commerce\Subscription;
use Ominity\Api\Resources\Commerce\SubscriptionCollection;

class CustomerSubscriptionEndpoint extends CollectionEndpointAbstract
{
    /**
     * @var string
     */
    protected $resourcePath = "commerce/customers/{customerId}/subscriptions";

    /**
     * RESTful subscription transition resource.
     *
     * @deprecated Use `transitions` to list the plans, and `changes` to quote and confirm a change.
     * @var CustomerSubscirptionTransitionEndpoint
     */
    public CustomerSubscirptionTransitionEndpoint $transition;

    /**
     * The plans a subscription may change to.
     *
     * @var CustomerSubscriptionTransitionsEndpoint
     */
    public CustomerSubscriptionTransitionsEndpoint $transitions;

    /**
     * Plan changes: quote, confirm and withdraw.
     *
     * @var CustomerSubscriptionChangeEndpoint
     */
    public CustomerSubscriptionChangeEndpoint $changes;

    /**
     * Cancellation: quote, confirm and revoke.
     *
     * @var CustomerSubscriptionCancellationEndpoint
     */
    public CustomerSubscriptionCancellationEndpoint $cancellation;

    public function __construct(OminityApiClient $client)
    {
        parent::__construct($client);
        
        $this->transition = new CustomerSubscirptionTransitionEndpoint($client);
        $this->transitions = new CustomerSubscriptionTransitionsEndpoint($client);
        $this->changes = new CustomerSubscriptionChangeEndpoint($client);
        $this->cancellation = new CustomerSubscriptionCancellationEndpoint($client);
    }

    /**
     * @inheritDoc
     */
    protected function getResourceCollectionObject($count, $_links)
    {
        return new SubscriptionCollection($this->client, $count, $_links);
    }

    /**
     * @inheritDoc
     */
    protected function getResourceObject()
    {
        return new Subscription($this->client);
    }

    /**
     * Create (grant) a subscription for a specific Customer.
     *
     * @param Customer $customer
     * @param array $data
     * @param array $filters
     * @return Subscription
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function createFor(Customer $customer, array $data, array $filters = [])
    {
        return $this->createForId($customer->id, $data, $filters);
    }

    /**
     * Create (grant) a subscription for a specific Customer ID, as the admin "new subscription" page does.
     *
     * The subscription is granted or migrated without an order and billed from its `dueAt`.
     * Customers subscribe themselves by ordering a subscription offer instead.
     *
     * Needs an admin API key with the `subscriptions.edit` scope.
     *
     * @param int $customerId
     * @param array $data productId, intervalId, recurringAmount (value, currency), recurringAmountType
     *                    ('inclusive' or 'exclusive'), dueAt and reason are required; optional firstAmount,
     *                    status ('active' or 'pending'), autoRenew, isPausable, maxIntervals, trialDays, note.
     * @param array $filters
     * @return Subscription
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function createForId($customerId, array $data, array $filters = [])
    {
        if (empty($customerId)) {
            throw new ApiException("Customer ID is empty.");
        }

        $this->setPathVariables(['customerId' => $customerId]);

        return parent::rest_create($data, $filters);
    }

    /**
     * Update a specific Subscription resource
     *
     * Will throw a ApiException if the customer or subscription id is invalid or the resource cannot be found.
     *
     * @param Customer $customer
     * @param int $subscriptionId
     * @param array $data
     * @return Subscription
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function updateFor(Customer $customer, $subscriptionId, array $data = [])
    {
        if (empty($customer)) {
            throw new ApiException("Customer is empty.");
        }

        if (empty($subscriptionId)) {
            throw new ApiException("Subscription ID is empty.");
        }

        return $this->updateForId($customer->id, $subscriptionId, $data);
    }

    /**
     * Update a specific Subscription resource
     *
     * Will throw a ApiException if the customer id or subscription id is invalid or the resource cannot be found.
     *
     * @param int $customerId
     * @param int $subscriptionId
     * @param array $data
     * @return Subscription
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function updateForId(int $customerId, $subscriptionId, array $data = [])
    {
        if (empty($customerId)) {
            throw new ApiException("Customer ID is empty.");
        }

        if (empty($subscriptionId)) {
            throw new ApiException("Subscription ID is empty.");
        }

        $this->setPathVariables(['customerId' => $customerId]);
        return parent::rest_update($subscriptionId, $data);
    }

    /**
     * Get the subscription for a specific Customer.
     *
     * @param Customer $customer
     * @param int $subscriptionId
     * @return Subscription
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function getFor(Customer $customer, int $subscriptionId, array $parameters = []) {
        if (empty($customer)) {
            throw new ApiException("Customer is empty.");
        }

        if (empty($subscriptionId)) {
            throw new ApiException("Subscription ID is empty.");
        }

        return $this->getForId($customer->id, $subscriptionId, $parameters);
    }

    /**
     * Get the subscription for a specific Customer ID.
     *
     * @param int $customerId
     * @param int $subscriptionId
     * @return Subscription
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function getForId(int $customerId, int $subscriptionId, array $parameters = []) {
        if (empty($customerId)) {
            throw new ApiException("Customer ID is empty.");
        }

        if (empty($subscriptionId)) {
            throw new ApiException("Subscription ID is empty.");
        }

        $this->setPathVariables(['customerId' => $customerId]);
        return parent::rest_read($subscriptionId, $parameters);
    }

    /**
     * Retrieves a collection of subscriptions for a specific Customer.
     *
     * @param Customer $customer
     * @param int $page The page number to request
     * @param int $limit
     * @param array $parameters
     * @return SubscriptionCollection
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function pageFor(Customer $customer, $page = null, $limit = null, array $parameters = [])
    {
        return $this->pageForId($customer->id, $page, $limit, $parameters);
    }

     /**
     * Retrieves a collection of subscriptions for a specific Customer ID.
     *
     * @param int $customerId
     * @param int $page The page number to request
     * @param int $limit
     * @param array $parameters
     * @return SubscriptionCollection
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function pageForId(int $customerId, $page = null, $limit = null, array $parameters = [])
    {
        $this->setPathVariables(['customerId' => $customerId]);

        return parent::rest_list($page, $limit, $parameters);
    }

    /**
     * This is a wrapper method for pageFor
     *
     * @param Customer $customer
     * @param array $parameters
     *
     * @return SubscriptionCollection
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function allFor(Customer $customer, array $parameters = [])
    {
        return $this->pageFor($customer, null, null, $parameters);
    }

    /**
     * This is a wrapper method for pageForId
     *
     * @param int $customerId
     * @param array $parameters
     * @return SubscriptionCollection
     * 
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function allForId(int $customerId, array $parameters = [])
    {
        return $this->pageForId($customerId, null, null, $parameters);
    }

    /**
     * Create an iterator for iterating over subscriptions for the given customer retrieved from Ominity.
     *
     * @param Customer $customer
     * @param array $parameters
     * @param bool $iterateBackwards Set to true for reverse order iteration (default is false).
     *
     * @return LazyCollection
     */
    public function iteratorFor(Customer $customer, array $parameters = [], bool $iterateBackwards = false): LazyCollection
    {
        return $this->iteratorForId($customer->id, $parameters, $iterateBackwards);
    }

    /**
     * Create an iterator for iterating over subscriptions for the given customer id retrieved from Ominity.
     *
     * @param int $customerId
     * @param array $parameters
     * @param bool $iterateBackwards Set to true for reverse order iteration (default is false).
     *
     * @return LazyCollection
     */
    public function iteratorForId(int $customerId, array $parameters = [], bool $iterateBackwards = false): LazyCollection
    {
        $this->setPathVariables(['customerId' => $customerId]);

        return $this->rest_iterator(null, null, $parameters, $iterateBackwards);
    }
}