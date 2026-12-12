<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Auth;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Signing in on the Channel API (`auth/…`), for a storefront client of the key's channel (Settings → OAuth2
 * credentials): email codes, passkeys, passwords with a second step for accounts with MFA, the hosted sign-in page and
 * social providers (authorization code with PKCE), sign-up, email verification, password reset and invitations.
 *
 * Token methods return {@see Tokens}; they do not change the client. Send the access token yourself:
 * `$channel->setAccessToken($tokens->accessToken)`.
 */
final class AuthEndpoint extends Endpoint
{
    /**
     * Emails a one-time code (and, with `$redirectUrl`, a link carrying it). Always answers 202 with `expiresAt` and
     * `resendAvailableAt`, whether or not the address has an account.
     *
     * @param string|null $redirectUrl Where the link in the email leads; on one of the channel's domains.
     * @throws ApiException
     */
    public function sendEmailCode(string $email, ?string $redirectUrl = null, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/email-codes', array_filter([
            'email' => $email,
            'redirectUrl' => $redirectUrl,
        ], fn (mixed $value): bool => $value !== null), $options);
    }

    /**
     * A WebAuthn challenge for the page's origin: `hasPasskeys`, `challengeId`, `expiresAt`, `publicKey` (pass it to
     * `navigator.credentials.get()`).
     *
     * @throws ApiException
     */
    public function passkeyChallenge(string $origin, ?string $email = null, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/passkeys/challenge', array_filter([
            'origin' => $origin,
            'email' => $email,
        ], fn (mixed $value): bool => $value !== null), $options);
    }

    /**
     * `POST auth/token` with any grant. Prefer the named methods below.
     *
     * @param array<string, mixed> $parameters `grant_type`, `client_id` and the grant's own fields.
     * @throws ApiException
     * @throws MfaRequiredException When a password sign-in needs a second factor.
     */
    public function token(array $parameters, ?RequestOptions $options = null): Tokens
    {
        return Tokens::fromResource($this->postResource('auth/token', $parameters, $options));
    }

    /**
     * Exchanges an emailed code for tokens (`grant_type=email_code`).
     *
     * @param array<string, mixed> $parameters Extra fields, e.g. `scope`.
     * @throws ApiException
     */
    public function exchangeEmailCode(string $clientId, string $email, string $code, array $parameters = []): Tokens
    {
        return $this->token([
            'grant_type' => 'email_code',
            'client_id' => $clientId,
            'email' => $email,
            'code' => $code,
        ] + $parameters);
    }

    /**
     * Exchanges a passkey answer for tokens (`grant_type=passkey`).
     *
     * @param string|array<mixed> $credential `PublicKeyCredential.toJSON()`, as a JSON string or decoded.
     * @param array<string, mixed> $parameters
     * @throws ApiException
     */
    public function exchangePasskey(string $clientId, string $challengeId, string|array $credential, array $parameters = []): Tokens
    {
        return $this->token([
            'grant_type' => 'passkey',
            'client_id' => $clientId,
            'challenge_id' => $challengeId,
            'credential' => is_array($credential) ? json_encode($credential, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) : $credential,
        ] + $parameters);
    }

    /**
     * New tokens for a refresh token (`grant_type=refresh_token`). The used refresh token stops working.
     *
     * @param array<string, mixed> $parameters
     * @throws ApiException
     */
    public function refresh(string $clientId, string $refreshToken, array $parameters = []): Tokens
    {
        return $this->token([
            'grant_type' => 'refresh_token',
            'client_id' => $clientId,
            'refresh_token' => $refreshToken,
        ] + $parameters);
    }

    /**
     * Signs in with a password (`grant_type=password`, the address as `username`), when the channel signs in with
     * passwords (`unsupported_grant_type` otherwise). An account with MFA answers {@see MfaRequiredException}; an
     * account that has not confirmed its address yet `400` with `errorCode` `email_not_verified`; repeated wrong
     * passwords `429` with `Retry-After`.
     *
     * @param array<string, mixed> $parameters
     * @throws MfaRequiredException
     * @throws ApiException
     */
    public function signInWithPassword(string $clientId, string $email, string $password, array $parameters = []): Tokens
    {
        return $this->token([
            'grant_type' => 'password',
            'client_id' => $clientId,
            'username' => $email,
            'password' => $password,
        ] + $parameters);
    }

    /**
     * Sends the code of the account's `email` or `sms` method for the second step of a password sign-in. Answers 202
     * without a body. At most 5 codes per account in 15 minutes.
     *
     * @param string $clientId The storefront client the sign-in started with.
     * @throws ApiException
     */
    public function sendMfaCode(string $clientId, string $mfaToken, string $method, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/mfa/send', [
            'client_id' => $clientId,
            'mfa_token' => $mfaToken,
            'method' => $method,
        ], $options);
    }

    /**
     * Finishes a password sign-in (`grant_type=mfa`) with a code of one of the account's methods
     * ({@see MfaRequiredException::methodNames()}: `authenticator`, `email`, `sms`) or, with `recovery_code`, a
     * recovery code. An `mfa_token` lasts 10 minutes and takes 5 wrong codes.
     *
     * @param array<string, mixed> $parameters
     * @throws ApiException
     */
    public function exchangeMfaCode(string $clientId, string $mfaToken, string $method, string $code, array $parameters = []): Tokens
    {
        return $this->token([
            'grant_type' => 'mfa',
            'client_id' => $clientId,
            'mfa_token' => $mfaToken,
            'method' => $method,
            'code' => $code,
        ] + $parameters);
    }

    /**
     * Exchanges the code of the hosted sign-in page or a social provider for tokens
     * (`grant_type=authorization_code` with PKCE).
     *
     * @param array<string, mixed> $parameters
     * @throws ApiException
     */
    public function exchangeAuthorizationCode(string $clientId, string $code, string $redirectUri, string $codeVerifier, array $parameters = []): Tokens
    {
        return $this->token([
            'grant_type' => 'authorization_code',
            'client_id' => $clientId,
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'code_verifier' => $codeVerifier,
        ] + $parameters);
    }

    /**
     * The URL of the channel's hosted sign-in page (`/sign-in/{channel}/authorize`, on the installation, not under
     * the API prefix). Send the user there; they come back on `$redirectUri` with `code` and `state` (or `error`), and
     * the code goes to {@see exchangeAuthorizationCode()}. `$redirectUri` must be one of the storefront client's
     * redirect URIs.
     *
     * @param int|string $channelId The channel's numeric id: `$channel->channel->get()->id`.
     * @param Pkce|string $codeChallenge A {@see Pkce} pair or its S256 challenge.
     * @param string|list<string>|null $scope
     * @param array<string, string> $parameters Extra query parameters, e.g. `prompt` or `login_hint`.
     */
    public function authorizationUrl(
        int|string $channelId,
        string $clientId,
        string $redirectUri,
        Pkce|string $codeChallenge,
        ?string $state = null,
        string|array|null $scope = null,
        array $parameters = [],
    ): string {
        if (! preg_match('/^[1-9][0-9]*$/', (string) $channelId)) {
            throw new \InvalidArgumentException('The hosted sign-in page takes the channel\'s numeric id.');
        }

        $query = array_filter([
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'code_challenge' => $codeChallenge instanceof Pkce ? $codeChallenge->challenge : $codeChallenge,
            'code_challenge_method' => Pkce::METHOD,
            'state' => $state,
            'scope' => is_array($scope) ? implode(' ', $scope) : $scope,
        ], fn (mixed $value): bool => $value !== null && $value !== '') + $parameters;

        return $this->client->baseUrl() . '/' . $this->path('sign-in/%s/authorize', $channelId)
            . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Revokes the access token of this client and its refresh token (204).
     *
     * @throws ApiException
     */
    public function signOut(?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/sign-out', [], $options);
    }

    /**
     * Creates an account: `email`, `password` (required when the channel signs in with passwords, ignored otherwise),
     * `firstName`, `lastName`, `language`, `phone` (international format), `marketingTopics`, `consentText` and
     * `redirectUrl` (the link in the code email, on one of the channel's domains).
     *
     * Always answers 202 with `emailVerification` (true or false), also for an address that already has an account,
     * and never signs in. With `emailVerification` the address gets a code: {@see exchangeEmailCode()} confirms it and
     * signs in, {@see confirmEmailVerification()} only confirms it. A channel that takes no new accounts answers 403
     * (`sign_up.disabled`).
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function signUp(array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/sign-up', $data, $options);
    }

    /**
     * Emails the verification code of an account that signed up and has not confirmed its address yet. Always
     * answers 202 without a body.
     *
     * @param string|null $redirectUrl Where the link in the email leads; on one of the channel's domains.
     * @throws ApiException
     */
    public function resendEmailVerification(string $email, ?string $redirectUrl = null, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/email-verification', array_filter([
            'email' => $email,
            'redirectUrl' => $redirectUrl,
        ], fn (mixed $value): bool => $value !== null), $options);
    }

    /**
     * Confirms an address with the code from the email (204); a wrong code answers 422
     * (`email_verification.invalid_code`). {@see exchangeEmailCode()} confirms it and signs in at once.
     *
     * @throws ApiException
     */
    public function confirmEmailVerification(string $email, string $code, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/email-verification/confirm', ['email' => $email, 'code' => $code], $options);
    }

    /**
     * Emails a password reset link when the channel signs in with passwords (403 `password.unavailable` otherwise).
     * The link is `$redirectUrl` (one of the channel's domains) with `token` and `uid` added: pass both to
     * {@see confirmPasswordReset()}. Always answers 202 without a body.
     *
     * @throws ApiException
     */
    public function requestPasswordReset(string $email, string $redirectUrl, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/password-reset', ['email' => $email, 'redirectUrl' => $redirectUrl], $options);
    }

    /**
     * Sets a new password with the reset link's `token` and `uid` (or the address as `$email`) and answers 204. Signs
     * the account out everywhere and confirms its address.
     *
     * @throws ApiException
     */
    public function confirmPasswordReset(string $token, string $password, ?string $uid = null, ?string $email = null, ?RequestOptions $options = null): Resource
    {
        if (($uid === null || $uid === '') && ($email === null || $email === '')) {
            throw new \InvalidArgumentException('Send the reset link\'s uid or the email address with the token.');
        }

        return $this->postResource('auth/password-reset/confirm', array_filter([
            'token' => $token,
            'uid' => $uid,
            'email' => $email,
            'password' => $password,
        ], fn (mixed $value): bool => $value !== null && $value !== ''), $options);
    }

    /**
     * The channel's social sign-in providers (`social_providers`).
     *
     * @throws ApiException
     */
    public function socialProviders(?RequestOptions $options = null): Page
    {
        return $this->getPage('auth/social-providers', [], 'social_providers', $options);
    }

    /**
     * Starts a social sign-in: answers `url`, the provider's page to send the visitor to. The provider returns to
     * Ominity, which redirects to `$redirectUri` (one of the storefront client's redirect URIs, exact match) with
     * `code` and `state` (or `error`: `access_denied`, `account_exists`, `sign_up_disabled`); exchange the code with
     * {@see exchangeAuthorizationCode()}.
     *
     * @param string $provider The provider's key from {@see socialProviders()}, e.g. `google`.
     * @param array<string, mixed> $data Extra fields, e.g. `scope`.
     * @throws ApiException
     */
    public function authorizeSocialProvider(
        string $provider,
        string $clientId,
        string $redirectUri,
        Pkce|string $codeChallenge,
        ?string $state = null,
        array $data = [],
        ?RequestOptions $options = null,
    ): Resource {
        return $this->postResource($this->path('auth/social-providers/%s/authorize', $provider), array_filter([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'code_challenge' => $codeChallenge instanceof Pkce ? $codeChallenge->challenge : $codeChallenge,
            'code_challenge_method' => Pkce::METHOD,
            'state' => $state,
        ], fn (mixed $value): bool => $value !== null) + $data, $options);
    }

    /**
     * What a customer invitation of this channel is for: `status` (pending, accepted, revoked, expired), `expiresAt`,
     * `makesOwner` and `_embedded` `customer`, `invitedBy` and `role`. Accept it signed in with
     * `$channel->account->acceptInvitation($token)`.
     *
     * @throws ApiException
     */
    public function invitation(string $token, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('auth/invitations/%s', $token), [], $options);
    }
}
