<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Account;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The signed-in user's passkeys (`account/passkeys`). Adding one needs a sign-in of the last 10 minutes.
 */
final class PasskeysEndpoint extends Endpoint
{
    /**
     * @throws ApiException
     */
    public function list(?RequestOptions $options = null): Page
    {
        return $this->getPage('account/passkeys', [], 'passkeys', $options);
    }

    /**
     * A WebAuthn registration challenge: pass `publicKey` to `navigator.credentials.create()`.
     *
     * @param array<string, mixed> $data E.g. `origin`.
     * @throws ApiException
     */
    public function challenge(array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource('account/passkeys/challenge', $data, $options);
    }

    /**
     * Registers the answer to {@see challenge()}.
     *
     * @param array<string, mixed> $data E.g. `challengeId`, `credential`, `name`.
     * @throws ApiException
     */
    public function create(array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('account/passkeys', $data, $options);
    }

    /**
     * @throws ApiException
     */
    public function rename(int|string $passkeyId, string $name, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->path('account/passkeys/%s', $passkeyId), ['name' => $name], $options);
    }

    /**
     * @throws ApiException
     */
    public function delete(int|string $passkeyId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('account/passkeys/%s', $passkeyId), $options);
    }
}
