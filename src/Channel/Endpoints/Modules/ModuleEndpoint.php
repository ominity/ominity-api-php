<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Modules;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The routes of any module, under its alias (`/api/channel/v1/{alias}/…`): for modules this library has no class
 * for. `$channel->module('loyalty')->get('customers/12/balance')`.
 */
final class ModuleEndpoint extends Endpoint
{
    public function __construct(BaseClient $client, private readonly string $alias)
    {
        if (! preg_match('/^[a-z0-9][a-z0-9_-]*$/', $alias)) {
            throw new \InvalidArgumentException("'{$alias}' is not a module alias.");
        }

        parent::__construct($client);
    }

    public function alias(): string
    {
        return $this->alias;
    }

    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function get(string $path, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->modulePath($path), $query, $options);
    }

    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(string $path, array $query = [], ?string $resourceKey = null, ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->modulePath($path), $query, $resourceKey, $options);
    }

    /**
     * @param array<mixed> $data
     * @throws ApiException
     */
    public function post(string $path, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->modulePath($path), $data, $options);
    }

    /**
     * @param array<mixed> $data
     * @throws ApiException
     */
    public function patch(string $path, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->modulePath($path), $data, $options);
    }

    /**
     * @param array<mixed> $data
     * @throws ApiException
     */
    public function put(string $path, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->putResource($this->modulePath($path), $data, $options);
    }

    /**
     * @throws ApiException
     */
    public function delete(string $path, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->modulePath($path), $options);
    }

    private function modulePath(string $path): string
    {
        $path = trim($path, '/');

        return $path === '' ? $this->alias : $this->alias . '/' . $path;
    }
}
