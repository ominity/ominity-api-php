<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Modules;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The Affiliates module (`affiliates/customers/{customer}/…`), for the customer of the signed-in user:
 *
 * - as a client: its affiliate (`affiliate`), looking one up, and the invitations of affiliates;
 * - as an affiliate: its clients (`affiliate-clients`) and how it is settled (`affiliate-settlement`).
 */
final class AffiliatesEndpoint extends Endpoint
{
    /**
     * The customer's affiliate.
     *
     * @throws ApiException
     */
    public function affiliate(int|string $customerId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('affiliates/customers/%s/affiliate', $customerId), [], $options);
    }

    /**
     * Links the customer to an affiliate.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function setAffiliate(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('affiliates/customers/%s/affiliate', $customerId), $data, $options);
    }

    /**
     * @throws ApiException
     */
    public function removeAffiliate(int|string $customerId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('affiliates/customers/%s/affiliate', $customerId), $options);
    }

    /**
     * Finds an affiliate to link to (e.g. by code).
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function lookup(int|string $customerId, array $query, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('affiliates/customers/%s/affiliate/lookup', $customerId), $query, $options);
    }

    /**
     * Invitations of affiliates to become the customer's affiliate.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function invitations(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('affiliates/customers/%s/affiliate/invitations', $customerId), $query, null, $options);
    }

    /**
     * @throws ApiException
     */
    public function acceptInvitation(int|string $customerId, int|string $relationshipId, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('affiliates/customers/%s/affiliate/invitations/%s/accept', $customerId, $relationshipId), [], $options);
    }

    /**
     * @throws ApiException
     */
    public function declineInvitation(int|string $customerId, int|string $relationshipId, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('affiliates/customers/%s/affiliate/invitations/%s/decline', $customerId, $relationshipId), [], $options);
    }

    /**
     * How the affiliate is settled.
     *
     * @throws ApiException
     */
    public function settlement(int|string $customerId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('affiliates/customers/%s/affiliate-settlement', $customerId), [], $options);
    }

    /**
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function updateSettlement(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->putResource($this->path('affiliates/customers/%s/affiliate-settlement', $customerId), $data, $options);
    }

    /**
     * The affiliate's clients.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function clients(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('affiliates/customers/%s/affiliate-clients', $customerId), $query, null, $options);
    }

    /**
     * Invites an existing customer to become a client.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function addClient(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('affiliates/customers/%s/affiliate-clients', $customerId), $data, $options);
    }

    /**
     * Creates a new customer account as a client.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function createClientAccount(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('affiliates/customers/%s/affiliate-clients/accounts', $customerId), $data, $options);
    }

    /**
     * Invites the owner of a client account the affiliate created.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function inviteClientOwner(int|string $customerId, int|string $clientId, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('affiliates/customers/%s/affiliate-clients/accounts/%s/owner-invitation', $customerId, $clientId), $data, $options);
    }

    /**
     * @throws ApiException
     */
    public function client(int|string $customerId, int|string $relationshipId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('affiliates/customers/%s/affiliate-clients/%s', $customerId, $relationshipId), [], $options);
    }

    /**
     * @throws ApiException
     */
    public function removeClient(int|string $customerId, int|string $relationshipId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('affiliates/customers/%s/affiliate-clients/%s', $customerId, $relationshipId), $options);
    }

    /**
     * Who pays for the client.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function updateClientBilling(int|string $customerId, int|string $relationshipId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->putResource($this->path('affiliates/customers/%s/affiliate-clients/%s/billing', $customerId, $relationshipId), $data, $options);
    }
}
