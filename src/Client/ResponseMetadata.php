<?php

declare(strict_types=1);

namespace Ominity\Api\Client;

/**
 * What a response says besides its resource: the execution that handled it, the requester context, rate limits and
 * the language and cost of the answer.
 */
final readonly class ResponseMetadata
{
    /**
     * @param array<string, mixed>|null $context The `_context` block of a Channel API answer: `channelId`,
     *                                           `language`, `currency`, `signedIn`, `customerId`, `priceDisplay`.
     */
    public function __construct(
        public int $status,
        public ?string $executionId = null,
        public ?array $context = null,
        public ?RateLimit $rateLimit = null,
        public ?string $contentLanguage = null,
        public ?int $queryCost = null,
        public ?string $idempotencyKey = null,
        public ?string $etag = null,
    ) {
    }

    /**
     * @param array<string, string> $headers Lower-case names.
     * @param array<mixed>|null $data The decoded body.
     */
    public static function from(int $status, array $headers, ?array $data): self
    {
        $context = isset($data['_context']) && is_array($data['_context']) ? $data['_context'] : null;
        $cost = $headers['ominity-query-cost'] ?? null;

        return new self(
            status: $status,
            executionId: $headers['x-execution-id'] ?? null,
            context: $context,
            rateLimit: RateLimit::fromHeaders($headers),
            contentLanguage: $headers['content-language'] ?? null,
            queryCost: $cost !== null && is_numeric($cost) ? (int) $cost : null,
            idempotencyKey: $headers['idempotency-key'] ?? null,
            etag: $headers['etag'] ?? null,
        );
    }
}
