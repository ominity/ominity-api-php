<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Account;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * The signed-in user (`account/…`): needs a user access token.
 *
 * Password, phone verification, MFA, recovery codes, sign-ins, self-service customers and accepting invitations
 * follow the route contract of channel-api-clients.md §10.3.
 */
final class AccountEndpoint extends Endpoint
{
    public PasskeysEndpoint $passkeys;

    public MfaEndpoint $mfa;

    public function __construct(BaseClient $client)
    {
        parent::__construct($client);

        $this->passkeys = new PasskeysEndpoint($client);
        $this->mfa = new MfaEndpoint($client);
    }

    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function get(array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource('account', $query, $options);
    }

    /**
     * Name, language, phone (E.164).
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function update(array $data, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource('account', $data, $options);
    }

    /**
     * The customers the user owns or belongs to; one of them goes in `Ominity-Customer` (`setCustomer()`).
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function customers(array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage('account/customers', $query, 'customers', $options);
    }

    /**
     * A self-service customer the user owns, when the channel allows it. Route contract §10.3.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function createCustomer(array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('account/customers', $data, $options);
    }

    /**
     * Marketing consent per topic.
     *
     * @throws ApiException
     */
    public function contactPreferences(?RequestOptions $options = null): Resource
    {
        return $this->getResource('account/contact-preferences', [], $options);
    }

    /**
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function updateContactPreferences(array $data, ?RequestOptions $options = null): Resource
    {
        return $this->putResource('account/contact-preferences', $data, $options);
    }

    /**
     * Changes the password; the user's other tokens are revoked. Route contract §10.3.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function changePassword(string $currentPassword, string $newPassword, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->patchResource('account/password', [
            'currentPassword' => $currentPassword,
            'password' => $newPassword,
        ] + $data, $options);
    }

    /**
     * Texts a verification code to the account's phone (or `phone`, E.164). Route contract §10.3.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function sendPhoneVerification(array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource('account/phone/verification', $data, $options);
    }

    /**
     * Confirms the phone with the texted code. Route contract §10.3.
     *
     * @throws ApiException
     */
    public function verifyPhone(string $code, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('account/phone/verify', ['code' => $code], $options);
    }

    /**
     * Recent sign-ins: time, method, device, approximate place. Route contract §10.3.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function signIns(array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage('account/sign-ins', $query, 'sign_ins', $options);
    }

    /**
     * Joins the customer of an invitation (see `$channel->auth->invitation($token)`). Route contract §10.3.
     *
     * @throws ApiException
     */
    public function acceptInvitation(string $token, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('account/invitations/%s/accept', $token), [], $options);
    }
}
