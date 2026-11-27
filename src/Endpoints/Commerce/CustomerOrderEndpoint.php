<?php

namespace Ominity\Api\Endpoints\Commerce;

use Ominity\Api\Resources\LazyCollection;
use Ominity\Api\Endpoints\CollectionEndpointAbstract;
use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\Resources\Commerce\Customer;
use Ominity\Api\Resources\Commerce\Order;
use Ominity\Api\Resources\Commerce\OrderCollection;

class CustomerOrderEndpoint extends CollectionEndpointAbstract
{
    /**
     * @var string
     */
    protected $resourcePath = "commerce/customers/{customerId}/orders";

    /**
     * @inheritDoc
     */
    protected function getResourceCollectionObject($count, $_links)
    {
        return new OrderCollection($this->client, $count, $_links);
    }

    /**
     * @inheritDoc
     */
    protected function getResourceObject()
    {
        return new Order($this->client);
    }

    /**
     * Create a new order for a specific Customer.
     *
     * @param Customer $customer
     * @param array $data
     * @param array $filters
     *
     * @return Order
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function createFor(Customer $customer, array $data, array $filters = [])
    {
        return $this->createForId($customer->id, $data, $filters);
    }

    /**
     * Create a new order for a specific Customer ID.
     *
     * @param int $customerId
     * @param array $data
     * @param array $filters
     *
     * @return Order
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function createForId($customerId, array $data, array $filters = [])
    {
        $this->setPathVariables(['customerId' => $customerId]);

        return parent::rest_create($data, $filters);
    }

    /**
     * Get the order for a specific Customer.
     *
     * @param Customer $customer
     * @param int $orderId
     * @return Order
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function getFor(Customer $customer, int $orderId, array $parameters = []) {
        if (empty($customer)) {
            throw new ApiException("Customer is empty.");
        }

        if (empty($orderId)) {
            throw new ApiException("Order ID is empty.");
        }

        return $this->getForId($customer->id, $orderId, $parameters);
    }

    /**
     * Get the order for a specific Customer ID.
     *
     * @param int $customerId
     * @param int $orderId
     * @return Order
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function getForId(int $customerId, int $orderId, array $parameters = []) {
        if (empty($customerId)) {
            throw new ApiException("Customer ID is empty.");
        }

        if (empty($orderId)) {
            throw new ApiException("Order ID is empty.");
        }

        $this->setPathVariables(['customerId' => $customerId]);
        return parent::rest_read($orderId, $parameters);
    }

    /**
     * Cancel an unpaid order of a specific Customer.
     *
     * @param Customer $customer
     * @param int $orderId
     * @return Order
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function cancelFor(Customer $customer, $orderId)
    {
        return $this->cancelForId($customer->id, $orderId);
    }

    /**
     * Cancel an unpaid order of a specific Customer ID.
     *
     * Only a draft, or an order waiting for payment without a payment in progress, can be
     * cancelled. Orders are never deleted: the cancelled order is returned and its invoice is
     * settled as the billing settings say. The API refuses an order that was paid, shipped or
     * completed (422 `order.not_cancellable`) or that has a payment in progress (422
     * `order.payment_in_progress`); see ApiException::getErrorCode(). Cancelling a cancelled order
     * returns it as it is.
     *
     * Works with a user access token of a member who may place orders for the customer.
     *
     * @param int $customerId
     * @param int $orderId
     * @return Order
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function cancelForId($customerId, $orderId)
    {
        if (empty($customerId)) {
            throw new ApiException("Customer ID is empty.");
        }

        if (empty($orderId)) {
            throw new ApiException("Order ID is empty.");
        }

        $this->setPathVariables(['customerId' => $customerId]);

        return parent::rest_delete($orderId);
    }

    /**
     * Retrieves a collection of orders for a specific Customer.
     *
     * @param Customer $customer
     * @param int $page The page number to request
     * @param int $limit
     * @param array $parameters
     * @return OrderCollection
     *
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function pageFor(Customer $customer, $page = null, $limit = null, array $parameters = [])
    {
        return $this->pageForId($customer->id, $page, $limit, $parameters);
    }

     /**
     * Retrieves a collection of orders for a specific Customer ID.
     *
     * The list is paginated (250 per page by default; it used to return every order). Use iteratorForId()
     * to walk every order.
     *
     * @param int $customerId
     * @param int $page The page number to request
     * @param int $limit
     * @param array $parameters
     * @return OrderCollection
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
     * @return OrderCollection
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
     * @return OrderCollection
     * 
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function allForId(int $customerId, array $parameters = [])
    {
        return $this->pageForId($customerId, null, null, $parameters);
    }

    /**
     * Create an iterator for iterating over orders for the given customer retrieved from Ominity.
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
     * Create an iterator for iterating over orders for the given customer id retrieved from Ominity.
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