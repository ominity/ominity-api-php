<?php

namespace Ominity\Api\Endpoints\Commerce;

use Ominity\Api\Endpoints\EndpointAbstract;
use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\Resources\Commerce\Customer;
use Ominity\Api\Resources\Commerce\Subscription;
use Ominity\Api\Resources\Commerce\SubscriptionChange;
use Ominity\Api\Resources\ResourceFactory;

class CustomerSubscriptionChangeEndpoint extends EndpointAbstract
{
    /**
     * @var string
     */
    protected $resourcePath = "commerce/customers/{customerId}/subscriptions/{subscriptionId}/changes";

    /**
     * @inheritDoc
     */
    protected function getResourceObject()
    {
        return new SubscriptionChange($this->client);
    }

    /**
     * Quote a change of a Subscription to another offer.
     *
     * @param Customer $customer
     * @param Subscription $subscription
     * @param int $toOfferId The subscription offer to change to.
     * @param string|null $timing 'immediate' or 'period_end', when the policy lets the customer choose.
     * @return SubscriptionChange
     *
     * @throws ApiException
     */
    public function quoteFor(Customer $customer, Subscription $subscription, int $toOfferId, ?string $timing = null)
    {
        return $this->quoteForId($customer->id, $subscription->id, $toOfferId, $timing);
    }

    /**
     * Quote a change of a Subscription ID to another offer.
     *
     * The quote can be confirmed with `confirmForId` until its `quoteExpiresAt`.
     *
     * @param int $customerId
     * @param int $subscriptionId
     * @param int $toOfferId The subscription offer to change to.
     * @param string|null $timing 'immediate' or 'period_end', when the policy lets the customer choose.
     * @return SubscriptionChange
     *
     * @throws ApiException
     */
    public function quoteForId(int $customerId, int $subscriptionId, int $toOfferId, ?string $timing = null)
    {
        if (empty($toOfferId)) {
            throw new ApiException("Offer ID is empty.");
        }

        $this->setPathVariables(['customerId' => $customerId, 'subscriptionId' => $subscriptionId]);

        $result = $this->client->performHttpCall(
            self::REST_CREATE,
            "{$this->getResourcePath()}/quote",
            $this->parseRequestBody(array_filter(['toOfferId' => $toOfferId, 'timing' => $timing], function ($value) {
                return $value !== null;
            }))
        );

        return ResourceFactory::createFromApiResult($result, $this->getResourceObject());
    }

    /**
     * Confirm a quoted change of a Subscription.
     *
     * @param Customer $customer
     * @param Subscription $subscription
     * @param string $quoteId The id of the quoted change.
     * @return SubscriptionChange
     *
     * @throws ApiException
     */
    public function confirmFor(Customer $customer, Subscription $subscription, string $quoteId)
    {
        return $this->confirmForId($customer->id, $subscription->id, $quoteId);
    }

    /**
     * Confirm a quoted change of a Subscription ID.
     *
     * An immediate upgrade that needs payment returns the order to pay as `orderId` and `checkoutUrl()`.
     *
     * @param int $customerId
     * @param int $subscriptionId
     * @param string $quoteId The id of the quoted change.
     * @return SubscriptionChange
     *
     * @throws ApiException
     */
    public function confirmForId(int $customerId, int $subscriptionId, string $quoteId)
    {
        if (empty($quoteId)) {
            throw new ApiException("Quote ID is empty.");
        }

        $this->setPathVariables(['customerId' => $customerId, 'subscriptionId' => $subscriptionId]);

        return $this->rest_create(['quoteId' => $quoteId], []);
    }

    /**
     * Withdraw a scheduled change, or an immediate upgrade that was not paid yet.
     *
     * @param Customer $customer
     * @param Subscription $subscription
     * @param string $changeId
     * @return null
     *
     * @throws ApiException
     */
    public function cancelFor(Customer $customer, Subscription $subscription, string $changeId)
    {
        return $this->cancelForId($customer->id, $subscription->id, $changeId);
    }

    /**
     * Withdraw a scheduled change, or an immediate upgrade that was not paid yet.
     *
     * @param int $customerId
     * @param int $subscriptionId
     * @param string $changeId
     * @return null
     *
     * @throws ApiException
     */
    public function cancelForId(int $customerId, int $subscriptionId, string $changeId)
    {
        $this->setPathVariables(['customerId' => $customerId, 'subscriptionId' => $subscriptionId]);

        return $this->rest_delete($changeId);
    }
}
