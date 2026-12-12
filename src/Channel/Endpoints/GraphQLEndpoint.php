<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * GraphQL reads (`POST graphql`): the same reads and fields as REST. The cost of a query is in
 * `$result->meta()->queryCost` (`Ominity-Query-Cost`); GraphQL errors are in `$result->errors`.
 */
final class GraphQLEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $variables
     * @throws ApiException
     */
    public function query(string $query, array $variables = [], ?string $operationName = null, ?RequestOptions $options = null): Resource
    {
        $body = ['query' => $query];

        if ($variables !== []) {
            $body['variables'] = $variables;
        }

        if ($operationName !== null) {
            $body['operationName'] = $operationName;
        }

        return $this->postResource('graphql', $body, $options);
    }
}
