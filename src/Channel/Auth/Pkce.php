<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Auth;

/**
 * A PKCE pair (RFC 7636) for the authorization code flow: keep the verifier (in the session), send the challenge.
 *
 * ```php
 * $pkce = Pkce::create();
 * $state = Pkce::state();
 * $url = $channel->auth->authorizationUrl('main', $clientId, $redirectUri, $pkce, $state);
 * // ... back on $redirectUri with ?code=…&state=…
 * $tokens = $channel->auth->exchangeAuthorizationCode($clientId, $code, $redirectUri, $pkce->verifier);
 * ```
 */
final readonly class Pkce
{
    public const METHOD = 'S256';

    private function __construct(
        public string $verifier,
        public string $challenge,
        public string $method = self::METHOD,
    ) {
    }

    /**
     * A new random verifier (43 to 128 characters, 64 by default) and its S256 challenge.
     */
    public static function create(int $length = 64): self
    {
        if ($length < 43 || $length > 128) {
            throw new \InvalidArgumentException('A PKCE code verifier is 43 to 128 characters long.');
        }

        $verifier = substr(self::base64Url(random_bytes((int) ceil($length * 3 / 4) + 1)), 0, $length);

        return self::fromVerifier($verifier);
    }

    public static function fromVerifier(string $verifier): self
    {
        if (! preg_match('/^[A-Za-z0-9\-._~]{43,128}$/', $verifier)) {
            throw new \InvalidArgumentException('A PKCE code verifier is 43 to 128 characters of A-Z, a-z, 0-9, "-", ".", "_" and "~".');
        }

        return new self($verifier, self::challengeFor($verifier));
    }

    /**
     * The S256 challenge of a verifier: BASE64URL(SHA256(verifier)) without padding.
     */
    public static function challengeFor(string $verifier): string
    {
        return self::base64Url(hash('sha256', $verifier, true));
    }

    /**
     * A random `state` value to protect the redirect against CSRF; compare it when the user comes back.
     */
    public static function state(int $bytes = 16): string
    {
        return self::base64Url(random_bytes(max(8, $bytes)));
    }

    public function matches(string $challenge): bool
    {
        return hash_equals($this->challenge, $challenge);
    }

    private static function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
