<?php

namespace Ominity\Api\Endpoints;

use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\OminityApiClient;
use Ominity\Api\Resources\ApiKey;
use Ominity\Api\Resources\ResourceFactory;
use Ominity\Api\Resources\Users\User;

class MeEndpoint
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
     * Who the request authenticates as (`GET /me`): the user of a user access token, or the API key itself when the
     * request uses only an API key.
     *
     * @return User|ApiKey
     * @throws ApiException
     */
    public function get()
    {
        $result = $this->client->performHttpCall(OminityApiClient::HTTP_GET, 'me');

        switch ($result->resource ?? null) {
            case 'user':
                return ResourceFactory::createFromApiResult($result, new User($this->client));
            case 'api_key':
                return ResourceFactory::createFromApiResult($result, new ApiKey($this->client));
            default:
                throw new ApiException("Unexpected resource '" . ($result->resource ?? '') . "' from /me.");
        }
    }
}
