<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * A customer's payment mandates (`commerce/customers/{customer}/mandates`). Needs `mandates.view`; `mandates`,
 * paginated. Revoking needs `mandates.manage` and answers 204.
 */
final class CustomerMandatesEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/customers/%s/mandates', $customerId), $query, 'mandates', $options);
    }

    /**
     * @throws ApiException
     */
    public function get(int|string $customerId, int|string $mandateId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/customers/%s/mandates/%s', $customerId, $mandateId), [], $options);
    }

    /**
     * @throws ApiException
     */
    public function revoke(int|string $customerId, int|string $mandateId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('commerce/customers/%s/mandates/%s', $customerId, $mandateId), $options);
    }
}
