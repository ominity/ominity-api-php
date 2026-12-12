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
     * `user_passkeys`, newest first.
     *
     * @throws ApiException
     */
    public function list(?RequestOptions $options = null): Page
    {
        return $this->getPage('account/passkeys', [], 'user_passkeys', $options);
    }

    /**
     * A WebAuthn registration challenge for one of the channel's origins: `challengeId`, `expiresAt` and `publicKey`
     * (pass it to `navigator.credentials.create()`).
     *
     * @throws ApiException
     */
    public function challenge(string $origin, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('account/passkeys/challenge', ['origin' => $origin], $options);
    }

    /**
     * Saves the browser's answer to {@see challenge()} (201).
     *
     * @param string|array<mixed> $credential `PublicKeyCredential.toJSON()`, as a JSON string or decoded.
     * @throws ApiException
     */
    public function create(string $challengeId, string|array $credential, ?string $name = null, ?RequestOptions $options = null): Resource
    {
        if (is_string($credential)) {
            $credential = json_decode($credential, true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($credential)) {
                throw new \InvalidArgumentException('The passkey credential is not a JSON object.');
            }
        }

        return $this->postResource('account/passkeys', array_filter([
            'challengeId' => $challengeId,
            'credential' => $credential,
            'name' => $name,
        ], fn (mixed $value): bool => $value !== null), $options);
    }

    /**
     * @throws ApiException
     */
    public function rename(int|string $passkeyId, string $name, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->path('account/passkeys/%s', $passkeyId), ['name' => $name], $options);
    }

    /**
     * Removes a passkey (204).
     *
     * @throws ApiException
     */
    public function delete(int|string $passkeyId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('account/passkeys/%s', $passkeyId), $options);
    }
}
