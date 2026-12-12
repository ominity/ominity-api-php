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
     * `firstName`, `lastName`, `language` and `phone` (international format, stored in E.164).
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function update(array $data, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource('account', $data, $options);
    }

    /**
     * The customers the user owns or belongs to (`customers`); one of them goes in `Ominity-Customer`
     * (`setCustomer()`).
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function customers(array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage('account/customers', $query, 'customers', $options);
    }

    /**
     * A customer the user owns, when the channel allows self-service accounts (403
     * `customer.self_service_disabled` otherwise): `type` (`business`, the default, or `private`) and `name` (required
     * for a business). Needs a verified email address. Answers the customer (201).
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
     * Gives or withdraws consent per topic; needs a verified email address (409 otherwise). The visitor's IP address
     * is the request's (or the one forwarded with `setVisitor()`), never one in `$data`.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function updateContactPreferences(array $data, ?RequestOptions $options = null): Resource
    {
        return $this->putResource('account/contact-preferences', $data, $options);
    }

    /**
     * Changes the password (204) and signs the account out everywhere except this session. `$currentPassword` is
     * required when the account has a password; without one, a sign-in of the last 10 minutes is.
     *
     * @throws ApiException
     */
    public function changePassword(?string $currentPassword, string $newPassword, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource('account/password', array_filter([
            'currentPassword' => $currentPassword,
            'password' => $newPassword,
        ], fn (?string $value): bool => $value !== null), $options);
    }

    /**
     * Texts a verification code to the account's phone number (set it with {@see update()}). Answers 202 with
     * `expiresAt`.
     *
     * @throws ApiException
     */
    public function sendPhoneVerification(?RequestOptions $options = null): Resource
    {
        return $this->postResource('account/phone/verification', [], $options);
    }

    /**
     * Checks the texted code; answers `phone` and `phoneVerified`.
     *
     * @throws ApiException
     */
    public function verifyPhone(string $code, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('account/phone/verify', ['code' => $code], $options);
    }

    /**
     * The account's sign-ins, newest first (`user_logins`): when, how (`method`), on which channel, roughly where and
     * on what device.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function signIns(array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage('account/sign-ins', $query, 'user_logins', $options);
    }

    /**
     * Joins the customer of an invitation of this channel (see `$channel->auth->invitation($token)`), for the user it
     * was sent to (403 otherwise; 409 when it is no longer open). Answers the membership.
     *
     * @throws ApiException
     */
    public function acceptInvitation(string $token, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('account/invitations/%s/accept', $token), [], $options);
    }
}
