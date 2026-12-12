<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The members of a customer (`commerce/customers/{customer}/users`). `customer_users`, paginated.
 */
final class CustomerUsersEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/customers/%s/users', $customerId), $query, 'customer_users', $options);
    }

    /**
     * Gives a member another role (one of {@see CustomersEndpoint::roles()}).
     *
     * @throws ApiException
     */
    public function update(int|string $customerId, int|string $userId, int $roleId, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->path('commerce/customers/%s/users/%s', $customerId, $userId), ['roleId' => $roleId], $options);
    }

    /**
     * Removes a member from the customer.
     *
     * @throws ApiException
     */
    public function remove(int|string $customerId, int|string $userId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('commerce/customers/%s/users/%s', $customerId, $userId), $options);
    }
}
