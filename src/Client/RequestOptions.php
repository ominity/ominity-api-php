<?php

declare(strict_types=1);

namespace Ominity\Api\Client;

/**
 * Options for one call: its own idempotency key, an `If-Match` precondition and extra headers.
 *
 * ```php
 * $channel->commerce->carts->checkout($cartId, [], RequestOptions::idempotent($orderAttemptId));
 * ```
 */
final readonly class RequestOptions
{
    /**
     * @param string|null $idempotencyKey Used instead of a generated key on a write. Reuse it when you retry the
     *                                    same write yourself, so the API answers with the first outcome.
     * @param string|null $ifMatch        An `ETag` the resource must still have (`Resource::etag()`), where the API
     *                                    offers it; otherwise the write answers 412.
     * @param array<string, string> $headers Extra headers; they win over the client's own.
     */
    public function __construct(
        public ?string $idempotencyKey = null,
        public ?string $ifMatch = null,
        public array $headers = [],
    ) {
    }

    public static function idempotent(string $idempotencyKey): self
    {
        return new self(idempotencyKey: $idempotencyKey);
    }

    public static function ifMatch(string $etag): self
    {
        return new self(ifMatch: $etag);
    }

    public function withHeader(string $name, string $value): self
    {
        return new self($this->idempotencyKey, $this->ifMatch, [$name => $value] + $this->headers);
    }
}
