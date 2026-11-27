<?php

namespace Ominity\Api\Endpoints\Commerce;

use Ominity\Api\Endpoints\CollectionEndpointAbstract;
use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\OminityApiClient;
use Ominity\Api\Resources\Commerce\Order;
use Ominity\Api\Resources\Commerce\OrderCollection;
use Ominity\Api\Resources\LazyCollection;

class OrderEndpoint extends CollectionEndpointAbstract
{
    protected $resourcePath = "commerce/orders";

    /**
     * RESTful Payment resource.
     *
     * @var OrderPaymentEndpoint
     */
    public OrderPaymentEndpoint $payments;

    public function __construct(OminityApiClient $client)
    {
        parent::__construct($client);
        
        $this->payments = new OrderPaymentEndpoint($client);
    }

    /**
     * Get the object that is used by this API. Every API uses one type of object.
     *
     * @return \Ominity\Api\Resources\BaseResource
     */
    protected function getResourceObject()
    {
        return new Order($this->client);
    }

    /**
     * Get the collection object that is used by this API. Every API uses one type of collection object.
     *
     * @param int $count
     * @param \stdClass $_links
     *
     * @return \Ominity\Api\Resources\BaseCollection
     */
    protected function getResourceCollectionObject($count, $_links)
    {
        return new OrderCollection($this->client, $count, $_links);
    }

    /**
     * Create a new order.
     *
     * @param array $data
     * @param array $filters
     *
     * @return Order
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function create(array $data, array $filters = [])
    {
        return parent::rest_create($data, $filters);
    }

    /**
     * Change an order as the admin order page does.
     *
     * Fields left out keep their value. A change of address country, postal code or tax exemption
     * prices the order again. Once the order is shipped, completed or closed, its addresses and tax
     * details no longer change (422 `order.details_locked`, see ApiException::getErrorCode()).
     * A status change runs its automations unless `silent` is true.
     *
     * Needs an admin API key with the `commerce.orders.view` and `commerce.orders.edit` scopes.
     *
     * @param int $orderId
     * @param array $data email, companyName, companyVat, isTaxExempt, channelId, languageId,
     *                    billingAddress, shippingAddress, status, silent.
     *
     * @return Order
     * @throws ApiException
     */
    public function update($orderId, array $data)
    {
        return $this->rest_update($orderId, $data);
    }

    /**
     * Retrieve an order from the API.
     *
     * Will throw a ApiException if the page id is invalid or the resource cannot be found.
     *
     * @param string $orderId
     * @param array $parameters
     *
     * @return Order
     * @throws ApiException
     */
    public function get($orderId, array $parameters = [])
    {
        return $this->rest_read($orderId, $parameters);
    }

    /**
     * Retrieves a collection of orders from the API.
     *
     * @param string $page The page number to request
     * @param int $limit
     * @param array $parameters
     *
     * @return OrderCollection
     * @throws ApiException
     */
    public function page($page = null, $limit = null, array $parameters = [])
    {
        return $this->rest_list($page, $limit, $parameters);
    }

    /**
     * This is a wrapper method for page
     *
     * @param array $parameters
     *
     * @return OrderCollection
     * @throws ApiException
     */
    public function all(array $parameters = [])
    {
        return $this->page(null, null, $parameters);
    }

    /**
     * Create an iterator for iterating over pages retrieved from the API.
     *
     * @param string $page The page number to request
     * @param int $limit
     * @param array $parameters
     * @param bool $iterateBackwards Set to true for reverse order iteration (default is false).
     *
     * @return LazyCollection
     */
    public function iterator(?string $page = null, ?int $limit = null, array $parameters = [], bool $iterateBackwards = false): LazyCollection
    {
        return $this->rest_iterator($page, $limit, $parameters, $iterateBackwards);
    }
}