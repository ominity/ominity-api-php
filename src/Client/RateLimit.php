<?php

declare(strict_types=1);

namespace Ominity\Api\Client;

/**
 * The rate limit headers of a response (`X-RateLimit-*`, `Retry-After`).
 */
final readonly class RateLimit
{
    public function __construct(
        public ?int $limit,
        public ?int $remaining,
        public ?int $resetAt = null,
        public ?int $retryAfter = null,
    ) {
    }

    /**
     * @param array<string, string> $headers Lower-case names.
     */
    public static function fromHeaders(array $headers): ?self
    {
        $limit = self::int($headers['x-ratelimit-limit'] ?? null);
        $remaining = self::int($headers['x-ratelimit-remaining'] ?? null);
        $reset = self::int($headers['x-ratelimit-reset'] ?? null);
        $retryAfter = self::retryAfter($headers['retry-after'] ?? null);

        if ($limit === null && $remaining === null && $reset === null && $retryAfter === null) {
            return null;
        }

        return new self($limit, $remaining, $reset, $retryAfter);
    }

    /**
     * Seconds to wait from a `Retry-After` header: a number of seconds or an HTTP date.
     */
    public static function retryAfter(?string $value): ?int
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if (ctype_digit($value)) {
            return (int) $value;
        }

        $time = strtotime($value);

        return $time === false ? null : max(0, $time - time());
    }

    private static function int(?string $value): ?int
    {
        return $value !== null && is_numeric(trim($value)) ? (int) trim($value) : null;
    }
}
