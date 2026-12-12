<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Account;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The signed-in user's MFA methods and recovery codes (`account/mfa-methods`, `account/recovery-codes`).
 * Changes need a sign-in of the last 10 minutes. Route contract §10.3 of channel-api-clients.md.
 */
final class MfaEndpoint extends Endpoint
{
    /**
     * @throws ApiException
     */
    public function list(?RequestOptions $options = null): Page
    {
        return $this->getPage('account/mfa-methods', [], 'mfa_methods', $options);
    }

    /**
     * Starts enabling a method (e.g. `totp`, `sms`, `email`); answers its setup (TOTP secret / QR code).
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function enable(string $method, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('account/mfa-methods/%s', $method), $data, $options);
    }

    /**
     * Confirms a method with a code it produced.
     *
     * @throws ApiException
     */
    public function confirm(string $method, string $code, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('account/mfa-methods/%s/confirm', $method), ['code' => $code], $options);
    }

    /**
     * @throws ApiException
     */
    public function disable(string $method, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('account/mfa-methods/%s', $method), $options);
    }

    /**
     * How many recovery codes are left.
     *
     * @throws ApiException
     */
    public function recoveryCodes(?RequestOptions $options = null): Resource
    {
        return $this->getResource('account/recovery-codes', [], $options);
    }

    /**
     * New recovery codes; the answer is the only time they are shown.
     *
     * @throws ApiException
     */
    public function regenerateRecoveryCodes(?RequestOptions $options = null): Resource
    {
        return $this->postResource('account/recovery-codes', [], $options);
    }
}
