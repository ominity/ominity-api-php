<?php

declare(strict_types=1);

namespace Ominity\Api\HttpAdapter;

/**
 * A raw HTTP response as an adapter received it: the status, the headers and the body, whatever the status.
 *
 * Used by the 2.0 clients (`ChannelClient`, `AdminClient`), which read headers such as `X-Execution-Id` and
 * `Retry-After` and build their own errors.
 */
final readonly class HttpResponse
{
    /**
     * Header names are lower case; repeated headers are joined with ", ".
     *
     * @var array<string, string>
     */
    public array $headers;

    /**
     * @param array<string, string|list<string>> $headers
     */
    public function __construct(
        public int $status,
        array $headers,
        public string $body,
    ) {
        $normalized = [];

        foreach ($headers as $name => $value) {
            $normalized[strtolower((string) $name)] = is_array($value) ? implode(', ', $value) : $value;
        }

        $this->headers = $normalized;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }
}
