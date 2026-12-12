<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Auth;

use Ominity\Api\Client\Resource;
use Ominity\Api\Client\ResponseMetadata;

/**
 * The tokens `POST auth/token` answers. Send `accessToken` as the bearer ({@see \Ominity\Api\Channel\ChannelClient::setAccessToken()});
 * keep `refreshToken` to get new tokens: a used refresh token stops working, so store the new one every time.
 */
final readonly class Tokens
{
    public function __construct(
        public string $accessToken,
        public string $tokenType = 'Bearer',
        public ?int $expiresIn = null,
        public ?string $refreshToken = null,
        public ?string $scope = null,
        public \DateTimeImmutable $issuedAt = new \DateTimeImmutable(),
        public ?ResponseMetadata $meta = null,
    ) {
    }

    public static function fromResource(Resource $resource): self
    {
        $accessToken = $resource->get('access_token');

        if (! is_string($accessToken) || $accessToken === '') {
            throw new \UnexpectedValueException('The token answer has no access_token.');
        }

        $expiresIn = $resource->get('expires_in');
        $refreshToken = $resource->get('refresh_token');
        $scope = $resource->get('scope');
        $tokenType = $resource->get('token_type');

        return new self(
            accessToken: $accessToken,
            tokenType: is_string($tokenType) ? $tokenType : 'Bearer',
            expiresIn: is_numeric($expiresIn) ? (int) $expiresIn : null,
            refreshToken: is_string($refreshToken) && $refreshToken !== '' ? $refreshToken : null,
            scope: is_string($scope) && $scope !== '' ? $scope : null,
            meta: $resource->meta(),
        );
    }

    public function expiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresIn === null ? null : $this->issuedAt->modify("+{$this->expiresIn} seconds");
    }

    /**
     * True when the access token expires within `$leewaySeconds` (refresh it before then).
     */
    public function isExpired(int $leewaySeconds = 30, ?\DateTimeImmutable $now = null): bool
    {
        $expiresAt = $this->expiresAt();

        if ($expiresAt === null) {
            return false;
        }

        return ($now ?? new \DateTimeImmutable())->modify("+{$leewaySeconds} seconds") >= $expiresAt;
    }

    /**
     * @return array{access_token: string, token_type: string, expires_in: int|null, refresh_token: string|null, scope: string|null, issued_at: int}
     */
    public function toArray(): array
    {
        return [
            'access_token' => $this->accessToken,
            'token_type' => $this->tokenType,
            'expires_in' => $this->expiresIn,
            'refresh_token' => $this->refreshToken,
            'scope' => $this->scope,
            'issued_at' => $this->issuedAt->getTimestamp(),
        ];
    }

    /**
     * Restores tokens kept with {@see toArray()} (in a session, for example).
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $resource = new Resource($data);
        $tokens = self::fromResource($resource);
        $issuedAt = $data['issued_at'] ?? null;

        if (! is_int($issuedAt)) {
            return $tokens;
        }

        return new self(
            $tokens->accessToken,
            $tokens->tokenType,
            $tokens->expiresIn,
            $tokens->refreshToken,
            $tokens->scope,
            (new \DateTimeImmutable())->setTimestamp($issuedAt),
        );
    }
}
