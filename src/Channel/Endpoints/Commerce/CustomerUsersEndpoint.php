<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The members of a customer (`commerce/customers/{customer}/users`). Route contract §10.4 of channel-api-clients.md.
 */
final class CustomerUsersEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/customers/%s/users', $customerId), $query, 'users', $options);
    }

    /**
     * E.g. a member's role.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function update(int|string $customerId, int|string $userId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->path('commerce/customers/%s/users/%s', $customerId, $userId), $data, $options);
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
