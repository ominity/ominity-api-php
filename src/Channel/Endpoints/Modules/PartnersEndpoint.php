<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Modules;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The Partners module (`extensions/partners/customers/{customer}/…`): delegated access between partners and their clients.
 *
 * - as a partner: its partner profile (`partner`), access grants it holds (`partner/access-grants`) and client
 *   accounts it creates (`partner/clients`);
 * - as a client: the access it grants partners (`access-grants`) and its policy for access requests.
 */
final class PartnersEndpoint extends Endpoint
{
    /**
     * @throws ApiException
     */
    public function partner(int|string $customerId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('extensions/partners/customers/%s/partner', $customerId), [], $options);
    }

    /**
     * Makes the customer a partner.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function becomePartner(int|string $customerId, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/partners/customers/%s/partner', $customerId), $data, $options);
    }

    /**
     * The access grants the partner holds on its clients (`accessGrants`); `status` filters: requested, active,
     * expired, ended or declined.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function partnerAccessGrants(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('extensions/partners/customers/%s/partner/access-grants', $customerId), $query, 'accessGrants', $options);
    }

    /**
     * Requests access to a client: `clientCode` or `clientEmail`, `name`, `roleIds`, `permissions`,
     * `durationDays` and `autoExtend`.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function requestAccess(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/partners/customers/%s/partner/access-grants', $customerId), $data, $options);
    }

    /**
     * @throws ApiException
     */
    public function partnerAccessGrant(int|string $customerId, int|string $grantId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('extensions/partners/customers/%s/partner/access-grants/%s', $customerId, $grantId), [], $options);
    }

    /**
     * Which of the partner's users work on the grant: `assignments`, each with `roleId` or `userId` and optional
     * `permissions`.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function updateAssignments(int|string $customerId, int|string $grantId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->putResource($this->path('extensions/partners/customers/%s/partner/access-grants/%s/assignments', $customerId, $grantId), $data, $options);
    }

    /**
     * Gives up an access grant.
     *
     * @throws ApiException
     */
    public function releaseAccessGrant(int|string $customerId, int|string $grantId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('extensions/partners/customers/%s/partner/access-grants/%s', $customerId, $grantId), $options);
    }

    /**
     * Creates a client account managed by the partner: `name`, `type`, `email`, `phone`, `companyVat`,
     * `ownerEmail`, `acceptUrl` (with `{token}`), `language`, `accessName`, `roleIds`, `permissions`,
     * `durationDays` and `autoExtend`.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function createClient(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/partners/customers/%s/partner/clients', $customerId), $data, $options);
    }

    /**
     * Invites the owner of a client account the partner created: `ownerEmail`, `acceptUrl` and `language`.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function inviteClientOwner(int|string $customerId, int|string $clientId, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/partners/customers/%s/partner/clients/%s/owner-invitation', $customerId, $clientId), $data, $options);
    }

    /**
     * The access the customer grants partners (`accessGrants`); `status` filters as for the partner's list.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function accessGrants(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('extensions/partners/customers/%s/access-grants', $customerId), $query, 'accessGrants', $options);
    }

    /**
     * Grants a partner access: `partnerCode`, `name`, `roleIds`, `permissions`, `durationDays` and
     * `autoExtend`.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function grantAccess(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/partners/customers/%s/access-grants', $customerId), $data, $options);
    }

    /**
     * Finds the partner with this customer code, to show before granting access.
     *
     * @throws ApiException
     */
    public function lookupPartner(int|string $customerId, string $code, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('extensions/partners/customers/%s/access-grants/partner-lookup', $customerId), ['code' => $code], $options);
    }

    /**
     * @throws ApiException
     */
    public function accessGrant(int|string $customerId, int|string $grantId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('extensions/partners/customers/%s/access-grants/%s', $customerId, $grantId), [], $options);
    }

    /**
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function approveAccessGrant(int|string $customerId, int|string $grantId, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/partners/customers/%s/access-grants/%s/approve', $customerId, $grantId), $data, $options);
    }

    /**
     * @throws ApiException
     */
    public function declineAccessGrant(int|string $customerId, int|string $grantId, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/partners/customers/%s/access-grants/%s/decline', $customerId, $grantId), [], $options);
    }

    /**
     * Narrows what a partner may do: `permissions` to take away.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function narrowAccessGrant(int|string $customerId, int|string $grantId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('extensions/partners/customers/%s/access-grants/%s/narrow', $customerId, $grantId), $data, $options);
    }

    /**
     * Revokes a partner's access.
     *
     * @throws ApiException
     */
    public function revokeAccessGrant(int|string $customerId, int|string $grantId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('extensions/partners/customers/%s/access-grants/%s', $customerId, $grantId), $options);
    }

    /**
     * Whether partners may ask for access (`accessRequests`: `anyone` or `nobody`).
     *
     * @throws ApiException
     */
    public function accessRequestPolicy(int|string $customerId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('extensions/partners/customers/%s/access-request-policy', $customerId), [], $options);
    }

    /**
     * @param string $accessRequests `anyone` or `nobody`.
     * @throws ApiException
     */
    public function updateAccessRequestPolicy(int|string $customerId, string $accessRequests, ?RequestOptions $options = null): Resource
    {
        return $this->putResource($this->path('extensions/partners/customers/%s/access-request-policy', $customerId), ['accessRequests' => $accessRequests], $options);
    }
}
