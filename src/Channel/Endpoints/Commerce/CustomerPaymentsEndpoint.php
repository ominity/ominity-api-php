<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * A customer's payments (`commerce/customers/{customer}/payments`). Route contract §10.4 of channel-api-clients.md.
 */
final class CustomerPaymentsEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/customers/%s/payments', $customerId), $query, 'payments', $options);
    }

    /**
     * @throws ApiException
     */
    public function get(int|string $customerId, int|string $paymentId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/customers/%s/payments/%s', $customerId, $paymentId), [], $options);
    }
}
