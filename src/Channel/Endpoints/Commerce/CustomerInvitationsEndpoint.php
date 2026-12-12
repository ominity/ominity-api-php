<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Invitations to join a customer (`commerce/customers/{customer}/invitations`). The invitee inspects one with
 * `$channel->auth->invitation($token)` and accepts it with `$channel->account->acceptInvitation($token)`.
 * Route contract §10.4 of channel-api-clients.md.
 */
final class CustomerInvitationsEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/customers/%s/invitations', $customerId), $query, 'invitations', $options);
    }

    /**
     * @param array<string, mixed> $data E.g. `email`, `role`.
     * @throws ApiException
     */
    public function create(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/customers/%s/invitations', $customerId), $data, $options);
    }

    /**
     * @throws ApiException
     */
    public function revoke(int|string $customerId, int|string $invitationId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('commerce/customers/%s/invitations/%s', $customerId, $invitationId), $options);
    }
}
