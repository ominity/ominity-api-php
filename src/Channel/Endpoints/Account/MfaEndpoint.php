<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Account;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The signed-in user's two-factor methods and recovery codes (`account/mfa-methods`, `account/recovery-codes`).
 * Methods are `authenticator`, `email` and `sms`. Changes need a sign-in of the last 10 minutes.
 */
final class MfaEndpoint extends Endpoint
{
    /**
     * The methods the account has (on, or being set up) and the ones it can add (`isEnabled: false`, no dates):
     * `user_mfa_methods`.
     *
     * @throws ApiException
     */
    public function list(?RequestOptions $options = null): Page
    {
        return $this->getPage('account/mfa-methods', [], 'user_mfa_methods', $options);
    }

    /**
     * Starts adding a method (201): `authenticator` answers its QR code and secret, `email` and `sms` send a code.
     * Confirm it with {@see confirm()}.
     *
     * @param string|null $phone For `sms`: the number, in international format.
     * @throws ApiException
     */
    public function enable(string $method, ?string $phone = null, ?RequestOptions $options = null): Resource
    {
        return $this->postResource(
            $this->path('account/mfa-methods/%s', $method),
            $phone === null ? [] : ['phone' => $phone],
            $options,
        );
    }

    /**
     * Turns the method on with a code from it.
     *
     * @throws ApiException
     */
    public function confirm(string $method, string $code, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('account/mfa-methods/%s/confirm', $method), ['code' => $code], $options);
    }

    /**
     * Removes a method (204).
     *
     * @throws ApiException
     */
    public function disable(string $method, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('account/mfa-methods/%s', $method), $options);
    }

    /**
     * The account's recovery codes, masked (the last two characters); used ones have `usedAt`
     * (`user_recovery_codes`).
     *
     * @throws ApiException
     */
    public function recoveryCodes(?RequestOptions $options = null): Page
    {
        return $this->getPage('account/recovery-codes', [], 'user_recovery_codes', $options);
    }

    /**
     * Replaces the recovery codes (201). The answer is the only time the codes are shown in full.
     *
     * @return list<Resource>
     * @throws ApiException
     */
    public function regenerateRecoveryCodes(?RequestOptions $options = null): array
    {
        $codes = $this->postResource('account/recovery-codes', [], $options)->embedded('user_recovery_codes');

        return is_array($codes) ? $codes : [];
    }
}
