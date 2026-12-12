<?php

declare(strict_types=1);

namespace Ominity\Api\Client;

use Ominity\Api\HttpAdapter\HttpResponse;

/**
 * A response of the API: status, headers, the raw body, the decoded JSON body (when it is JSON) and its metadata.
 */
final readonly class Response
{
    /**
     * @param array<string, string> $headers Lower-case names.
     * @param array<mixed>|null $data The decoded JSON body; null for an empty or non-JSON body.
     */
    public function __construct(
        public int $status,
        public array $headers,
        public string $body,
        public ?array $data,
        public ResponseMetadata $meta,
    ) {
    }

    /**
     * @throws ApiException When a successful JSON answer cannot be decoded.
     */
    public static function fromHttpResponse(HttpResponse $response): self
    {
        $data = null;

        if (self::isJson($response->header('content-type')) && trim($response->body) !== '') {
            try {
                $decoded = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
                $data = is_array($decoded) ? $decoded : ['value' => $decoded];
            } catch (\JsonException $e) {
                if ($response->status < 400) {
                    throw new ApiException(
                        'Unable to decode the API response: ' . $e->getMessage(),
                        status: $response->status,
                        executionId: $response->header('x-execution-id'),
                        previous: $e,
                    );
                }
            }
        }

        return new self(
            $response->status,
            $response->headers,
            $response->body,
            $data,
            ResponseMetadata::from($response->status, $response->headers, $data),
        );
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function contentType(): ?string
    {
        return $this->header('content-type');
    }

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    private static function isJson(?string $contentType): bool
    {
        if ($contentType === null) {
            return false;
        }

        $contentType = strtolower($contentType);

        return str_contains($contentType, 'application/json')
            || str_contains($contentType, '+json');
    }
}
