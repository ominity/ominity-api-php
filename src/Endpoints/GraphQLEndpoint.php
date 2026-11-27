<?php

namespace Ominity\Api\Endpoints;

use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\OminityApiClient;

class GraphQLEndpoint
{
    /**
     * @var OminityApiClient
     */
    protected $client;

    /**
     * @param OminityApiClient $client
     */
    public function __construct(OminityApiClient $client)
    {
        $this->client = $client;
    }

    /**
     * Run a GraphQL query (`POST /graphql`).
     *
     * The schema is generated from the API's list endpoints: filters (`where` with AND/OR/NOT),
     * `orderBy`, `search` and paging mean what they mean on the REST endpoints. Introspect it for
     * the available types.
     *
     * GraphQL needs an API key; a user access token is refused (403). Errors in the query itself
     * come back in the result's `errors` (with HTTP 200), as GraphQL does: check them yourself.
     *
     * @param string $query The GraphQL document.
     * @param array $variables Variables for the document.
     * @param string|null $operationName The operation to run when the document has several.
     * @return \stdClass The GraphQL result: `data` and, when something went wrong, `errors`.
     * @throws ApiException
     */
    public function query($query, array $variables = [], $operationName = null)
    {
        if (! is_string($query) || trim($query) === '') {
            throw new ApiException("A GraphQL query is required.");
        }

        $body = ['query' => $query];

        if (! empty($variables)) {
            $body['variables'] = $variables;
        }

        if ($operationName !== null && $operationName !== '') {
            $body['operationName'] = (string) $operationName;
        }

        return $this->client->performHttpCall(OminityApiClient::HTTP_POST, 'graphql', json_encode($body));
    }
}
