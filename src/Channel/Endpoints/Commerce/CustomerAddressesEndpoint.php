<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * A customer's addresses (`commerce/customers/{customer}/addresses`).
 */
final class CustomerAddressesEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/customers/%s/addresses', $customerId), $query, 'addresses', $options);
    }

    /**
     * @throws ApiException
     */
    public function get(int|string $customerId, int|string $addressId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/customers/%s/addresses/%s', $customerId, $addressId), [], $options);
    }

    /**
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function create(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/customers/%s/addresses', $customerId), $data, $options);
    }

    /**
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function update(int|string $customerId, int|string $addressId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->path('commerce/customers/%s/addresses/%s', $customerId, $addressId), $data, $options);
    }

    /**
     * @throws ApiException
     */
    public function delete(int|string $customerId, int|string $addressId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('commerce/customers/%s/addresses/%s', $customerId, $addressId), $options);
    }
}
