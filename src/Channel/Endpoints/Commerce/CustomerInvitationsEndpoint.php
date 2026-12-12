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
 * Needs `customer.users.manage`.
 */
final class CustomerInvitationsEndpoint extends Endpoint
{
    /**
     * `customer_user_invitations`, paginated.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/customers/%s/invitations', $customerId), $query, 'customer_user_invitations', $options);
    }

    /**
     * Emails an invitation (201), also to an address without an account. 409 when the person already belongs to the
     * customer or has an open invitation.
     *
     * @param int $roleId One of {@see CustomersEndpoint::roles()}.
     * @param string $acceptUrl The storefront's invitation page, on one of the channel's domains; `{token}` becomes
     *        the invitation's token, e.g. `https://shop.example.test/invitations/{token}`.
     * @param string|null $language The email's language; the request's by default.
     * @throws ApiException
     */
    public function create(int|string $customerId, string $email, int $roleId, string $acceptUrl, ?string $language = null, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/customers/%s/invitations', $customerId), array_filter([
            'email' => $email,
            'roleId' => $roleId,
            'acceptUrl' => $acceptUrl,
            'language' => $language,
        ], fn (mixed $value): bool => $value !== null), $options);
    }

    /**
     * Revokes an open invitation (204).
     *
     * @throws ApiException
     */
    public function revoke(int|string $customerId, int|string $invitationId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('commerce/customers/%s/invitations/%s', $customerId, $invitationId), $options);
    }
}
