<?php

namespace Ominity\Api\Endpoints\Commerce;

use Ominity\Api\Endpoints\EndpointAbstract;
use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\Resources\Commerce\Customer;
use Ominity\Api\Resources\Commerce\Subscription;
use Ominity\Api\Resources\Commerce\SubscriptionChange;
use Ominity\Api\Resources\ResourceFactory;

/**
 * Cancellation according to the cancellation policy (notice, minimum term, period end): quote, then confirm. Until it
 * takes effect, a confirmed cancellation can be revoked.
 */
class CustomerSubscriptionCancellationEndpoint extends EndpointAbstract
{
    /**
     * @var string
     */
    protected $resourcePath = "commerce/customers/{customerId}/subscriptions/{subscriptionId}/cancellation";

    /**
     * @inheritDoc
     */
    protected function getResourceObject()
    {
        return new SubscriptionChange($this->client);
    }

    /**
     * Quote the cancellation of a Subscription: its date, notice and minimum term.
     *
     * @param Customer $customer
     * @param Subscription $subscription
     * @param string|null $timing 'immediate' or 'period_end', when the policy lets the customer choose.
     * @return SubscriptionChange
     *
     * @throws ApiException
     */
    public function quoteFor(Customer $customer, Subscription $subscription, ?string $timing = null)
    {
        return $this->quoteForId($customer->id, $subscription->id, $timing);
    }

    /**
     * Quote the cancellation of a Subscription ID: its date, notice and minimum term.
     *
     * @param int $customerId
     * @param int $subscriptionId
     * @param string|null $timing 'immediate' or 'period_end', when the policy lets the customer choose.
     * @return SubscriptionChange
     *
     * @throws ApiException
     */
    public function quoteForId(int $customerId, int $subscriptionId, ?string $timing = null)
    {
        return $this->post($customerId, $subscriptionId, ['timing' => $timing]);
    }

    /**
     * Confirm a quoted cancellation of a Subscription.
     *
     * @param Customer $customer
     * @param Subscription $subscription
     * @param string $quoteId The id of the quoted cancellation.
     * @return SubscriptionChange
     *
     * @throws ApiException
     */
    public function confirmFor(Customer $customer, Subscription $subscription, string $quoteId)
    {
        return $this->confirmForId($customer->id, $subscription->id, $quoteId);
    }

    /**
     * Confirm a quoted cancellation of a Subscription ID.
     *
     * @param int $customerId
     * @param int $subscriptionId
     * @param string $quoteId The id of the quoted cancellation.
     * @return SubscriptionChange
     *
     * @throws ApiException
     */
    public function confirmForId(int $customerId, int $subscriptionId, string $quoteId)
    {
        if (empty($quoteId)) {
            throw new ApiException("Quote ID is empty.");
        }

        return $this->post($customerId, $subscriptionId, ['quoteId' => $quoteId]);
    }

    /**
     * Revoke the scheduled cancellation of a Subscription; it keeps renewing.
     *
     * @param Customer $customer
     * @param Subscription $subscription
     * @return null
     *
     * @throws ApiException
     */
    public function revokeFor(Customer $customer, Subscription $subscription)
    {
        return $this->revokeForId($customer->id, $subscription->id);
    }

    /**
     * Revoke the scheduled cancellation of a Subscription ID; it keeps renewing.
     *
     * @param int $customerId
     * @param int $subscriptionId
     * @return null
     *
     * @throws ApiException
     */
    public function revokeForId(int $customerId, int $subscriptionId)
    {
        $this->setPathVariables(['customerId' => $customerId, 'subscriptionId' => $subscriptionId]);

        $this->client->performHttpCall(self::REST_DELETE, $this->getResourcePath());

        return null;
    }

    /**
     * @param int $customerId
     * @param int $subscriptionId
     * @param array $body
     * @return SubscriptionChange
     *
     * @throws ApiException
     */
    private function post(int $customerId, int $subscriptionId, array $body)
    {
        $this->setPathVariables(['customerId' => $customerId, 'subscriptionId' => $subscriptionId]);

        $result = $this->client->performHttpCall(
            self::REST_CREATE,
            $this->getResourcePath(),
            $this->parseRequestBody(array_filter($body, function ($value) {
                return $value !== null;
            }))
        );

        return ResourceFactory::createFromApiResult($result, $this->getResourceObject());
    }
}
