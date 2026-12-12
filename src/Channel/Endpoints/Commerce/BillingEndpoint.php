<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Who pays for a customer, and whom a customer pays for:
 *
 * - the billing account (`…/billing-account`): who is billed for this customer now;
 * - the billing link (`…/billing-link`): this customer asking another to pay for it, and the invitations it got;
 * - billing clients (`…/billing-clients`): the customers this one pays for.
 */
final class BillingEndpoint extends Endpoint
{
    /**
     * @throws ApiException
     */
    public function account(int|string $customerId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/customers/%s/billing-account', $customerId), [], $options);
    }

    /**
     * @throws ApiException
     */
    public function link(int|string $customerId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/customers/%s/billing-link', $customerId), [], $options);
    }

    /**
     * Asks another customer to pay for this one: `payer_email` (the paying customer's owner) and `mode`
     * (`ordered_by_payer`, the default, or `everything`). Always answers 202 `{status: sent}`, whether or not the
     * address belongs to a customer.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function requestLink(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/customers/%s/billing-link', $customerId), $data, $options);
    }

    /**
     * @throws ApiException
     */
    public function removeLink(int|string $customerId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('commerce/customers/%s/billing-link', $customerId), $options);
    }

    /**
     * Accepts an invitation of another customer to pay for this one.
     *
     * @throws ApiException
     */
    public function acceptLinkInvitation(int|string $customerId, int|string $linkId, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/customers/%s/billing-link/invitations/%s/accept', $customerId, $linkId), [], $options);
    }

    /**
     * @throws ApiException
     */
    public function declineLinkInvitation(int|string $customerId, int|string $linkId, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/customers/%s/billing-link/invitations/%s/decline', $customerId, $linkId), [], $options);
    }

    /**
     * The customers this one pays for (`billing_links`); `status` filters: invited, active, declined or ended.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function clients(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/customers/%s/billing-clients', $customerId), $query, 'billing_links', $options);
    }

    /**
     * Offers to pay for another customer: `customer_code` or `customer_email` (its owner), and `mode`
     * (`ordered_by_payer`, the default, or `everything`). Answers the link, or 202 `{status: sent}` for an address.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function addClient(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/customers/%s/billing-clients', $customerId), $data, $options);
    }

    /**
     * @throws ApiException
     */
    public function client(int|string $customerId, int|string $linkId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/customers/%s/billing-clients/%s', $customerId, $linkId), [], $options);
    }

    /**
     * What this customer pays for: `ordered_by_payer` or `everything`.
     *
     * @throws ApiException
     */
    public function updateClient(int|string $customerId, int|string $linkId, string $mode, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->path('commerce/customers/%s/billing-clients/%s', $customerId, $linkId), ['mode' => $mode], $options);
    }

    /**
     * @throws ApiException
     */
    public function removeClient(int|string $customerId, int|string $linkId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('commerce/customers/%s/billing-clients/%s', $customerId, $linkId), $options);
    }

    /**
     * Accepts a client's request to be paid for.
     *
     * @throws ApiException
     */
    public function acceptClient(int|string $customerId, int|string $linkId, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/customers/%s/billing-clients/%s/accept', $customerId, $linkId), [], $options);
    }

    /**
     * @throws ApiException
     */
    public function declineClient(int|string $customerId, int|string $linkId, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/customers/%s/billing-clients/%s/decline', $customerId, $linkId), [], $options);
    }
}
