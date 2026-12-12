<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Auth;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Signing in on the Channel API (`auth/…`), for a storefront client of the key's channel.
 *
 * Built today: email codes, passkeys, `email_code` / `passkey` / `refresh_token` grants and sign-out. The other
 * methods follow the route contract of channel-api-clients.md §10.1–§10.2 (password, MFA, authorization code with
 * PKCE, sign-up, email verification, password reset, social providers, invitations), which the platform is building
 * now; until an installation has them they answer 404 or `unsupported_grant_type`.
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
     * Signs in with a password (`grant_type=password`), for storefront clients of the key's channel. An account with
     * MFA answers {@see MfaRequiredException}. Route contract §10.1.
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
            'email' => $email,
            'password' => $password,
        ] + $parameters);
    }

    /**
     * Sends the MFA code of a password sign-in by `sms` or `email`. Route contract §10.1.
     *
     * @throws ApiException
     */
    public function sendMfaCode(string $mfaToken, string $method, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/mfa/send', ['mfa_token' => $mfaToken, 'method' => $method], $options);
    }

    /**
     * Finishes a password sign-in with a code of an MFA method or a recovery code (`grant_type=mfa`).
     * Route contract §10.1.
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
     * (`grant_type=authorization_code` with PKCE). Route contract §10.1–§10.2.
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
     * the API prefix). Send the user there; they come back on `$redirectUri` with `code` and `state`.
     * Route contract §10.2.
     *
     * @param string $channel The channel as the hosted page knows it (its id or handle).
     * @param Pkce|string $codeChallenge A {@see Pkce} pair or its S256 challenge.
     * @param string|list<string>|null $scope
     * @param array<string, string> $parameters Extra query parameters, e.g. `prompt` or `login_hint`.
     */
    public function authorizationUrl(
        string $channel,
        string $clientId,
        string $redirectUri,
        Pkce|string $codeChallenge,
        ?string $state = null,
        string|array|null $scope = null,
        array $parameters = [],
    ): string {
        $query = array_filter([
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'code_challenge' => $codeChallenge instanceof Pkce ? $codeChallenge->challenge : $codeChallenge,
            'code_challenge_method' => Pkce::METHOD,
            'state' => $state,
            'scope' => is_array($scope) ? implode(' ', $scope) : $scope,
        ], fn (mixed $value): bool => $value !== null && $value !== '') + $parameters;

        return $this->client->baseUrl() . '/' . $this->path('sign-in/%s/authorize', $channel)
            . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Revokes the access token of this client and its refresh token.
     *
     * @throws ApiException
     */
    public function signOut(?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/sign-out', [], $options);
    }

    /**
     * Creates a user: `email`, `password` (optional when the channel signs in without passwords), `name`,
     * `language`, `phone` (E.164), marketing consent. Route contract §10.1.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function signUp(array $data, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/sign-up', $data, $options);
    }

    /**
     * Sends the email verification again. Route contract §10.1.
     *
     * @param array<string, mixed> $data E.g. `redirectUrl`.
     * @throws ApiException
     */
    public function resendEmailVerification(string $email, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/email-verification', ['email' => $email] + $data, $options);
    }

    /**
     * Confirms an email address with the token from the email. Route contract §10.1.
     *
     * @throws ApiException
     */
    public function confirmEmailVerification(string $token, ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/email-verification/confirm', ['token' => $token], $options);
    }

    /**
     * Emails a password reset link on one of the channel's domains. Route contract §10.1.
     *
     * @param array<string, mixed> $data E.g. `redirectUrl`.
     * @throws ApiException
     */
    public function requestPasswordReset(string $email, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/password-reset', ['email' => $email] + $data, $options);
    }

    /**
     * Sets a new password with the token from the reset email. Route contract §10.1.
     *
     * @param array<string, mixed> $data E.g. `email`.
     * @throws ApiException
     */
    public function confirmPasswordReset(string $token, string $password, array $data = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource('auth/password-reset/confirm', ['token' => $token, 'password' => $password] + $data, $options);
    }

    /**
     * The channel's enabled social providers (id, name, icon). Route contract §10.1.
     *
     * @throws ApiException
     */
    public function socialProviders(?RequestOptions $options = null): Page
    {
        return $this->getPage('auth/social-providers', [], 'social_providers', $options);
    }

    /**
     * The URL of a social provider's sign-in. The provider returns to Ominity, which redirects to `$redirectUri`
     * (an allowed redirect URI of the storefront client) with an authorization code for
     * {@see exchangeAuthorizationCode()}. Route contract §10.1.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function authorizeSocialProvider(
        string $provider,
        string $redirectUri,
        Pkce|string $codeChallenge,
        ?string $state = null,
        array $data = [],
        ?RequestOptions $options = null,
    ): Resource {
        return $this->postResource($this->path('auth/social-providers/%s/authorize', $provider), array_filter([
            'redirect_uri' => $redirectUri,
            'code_challenge' => $codeChallenge instanceof Pkce ? $codeChallenge->challenge : $codeChallenge,
            'code_challenge_method' => Pkce::METHOD,
            'state' => $state,
        ], fn (mixed $value): bool => $value !== null) + $data, $options);
    }

    /**
     * What a customer invitation is for (customer name, inviter, role). Accept it signed in with
     * `$channel->account->acceptInvitation($token)`. Route contract §10.1.
     *
     * @throws ApiException
     */
    public function invitation(string $token, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('auth/invitations/%s', $token), [], $options);
    }
}
