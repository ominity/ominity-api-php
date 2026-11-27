<?php

namespace Ominity\Api\Endpoints\Commerce;

use Ominity\Api\Endpoints\EndpointAbstract;
use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\Resources\Commerce\Customer;
use Ominity\Api\Resources\Commerce\Subscription;
use Ominity\Api\Resources\Commerce\SubscriptionTransition;
use Ominity\Api\Resources\Commerce\SubscriptionTransitionCollection;
use Ominity\Api\Resources\ResourceFactory;

class CustomerSubscriptionTransitionsEndpoint extends EndpointAbstract
{
    /**
     * @var string
     */
    protected $resourcePath = "commerce/customers/{customerId}/subscriptions/{subscriptionId}/transitions";

    /**
     * @inheritDoc
     */
    protected function getResourceObject()
    {
        return new SubscriptionTransition($this->client);
    }

    /**
     * Get the plans the customer may change a Subscription to, each quoted at the default timing.
     *
     * @param Customer $customer
     * @param Subscription $subscription
     * @return SubscriptionTransitionCollection
     *
     * @throws ApiException
     */
    public function allFor(Customer $customer, Subscription $subscription)
    {
        return $this->allForId($customer->id, $subscription->id);
    }

    /**
     * Get the plans the customer may change a Subscription ID to, each quoted at the default timing.
     *
     * @param int $customerId
     * @param int $subscriptionId
     * @return SubscriptionTransitionCollection
     *
     * @throws ApiException
     */
    public function allForId(int $customerId, int $subscriptionId)
    {
        $this->setPathVariables(['customerId' => $customerId, 'subscriptionId' => $subscriptionId]);

        $result = $this->client->performHttpCall(self::REST_LIST, $this->getResourcePath());

        return ResourceFactory::createBaseResourceCollection(
            $this->client,
            SubscriptionTransition::class,
            $result->_embedded->transitions,
            null,
            SubscriptionTransitionCollection::class
        );
    }
}
