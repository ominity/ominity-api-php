<?php

declare(strict_types=1);

namespace Tests\Ominity\TestHelpers;

use Ominity\Api\HttpAdapter\HttpResponse;
use Ominity\Api\HttpAdapter\ResponseAwareHttpAdapterInterface;

/**
 * Answers queued responses (or a default one) and records every request, for the 2.0 clients.
 */
final class MockHttpAdapter implements ResponseAwareHttpAdapterInterface
{
    /**
     * @var list<HttpResponse>
     */
    private array $responses;

    /**
     * @var list<array{method: string, url: string, headers: array<string, string>, body: string|null}>
     */
    public array $requests = [];

    public function __construct(HttpResponse ...$responses)
    {
        $this->responses = array_values($responses);
    }

    /**
     * @param array<mixed>|null $data
     * @param array<string, string> $headers
     */
    public static function json(?array $data, int $status = 200, array $headers = [], string $contentType = 'application/hal+json'): HttpResponse
    {
        return new HttpResponse(
            $status,
            ['Content-Type' => $contentType] + $headers,
            $data === null ? '' : json_encode($data, JSON_THROW_ON_ERROR),
        );
    }

    public function queue(HttpResponse ...$responses): self
    {
        foreach ($responses as $response) {
            $this->responses[] = $response;
        }

        return $this;
    }

    public function sendRequest(string $httpMethod, string $url, array $headers, ?string $httpBody): HttpResponse
    {
        $this->requests[] = ['method' => $httpMethod, 'url' => $url, 'headers' => $headers, 'body' => $httpBody];

        return array_shift($this->responses) ?? self::json(['id' => 1]);
    }

    public function versionString(): string
    {
        return 'Mock/1';
    }

    /**
     * @return array{method: string, url: string, headers: array<string, string>, body: string|null}
     */
    public function last(): array
    {
        $last = end($this->requests);

        if ($last === false) {
            throw new \LogicException('No request was sent.');
        }

        return $last;
    }

    /**
     * @return array<mixed>|null
     */
    public function lastBody(): ?array
    {
        $body = $this->last()['body'];

        return $body === null ? null : json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }

    public function lastHeader(string $name): ?string
    {
        foreach ($this->last()['headers'] as $header => $value) {
            if (strcasecmp($header, $name) === 0) {
                return $value;
            }
        }

        return null;
    }

    /**
     * The path and query after the API prefix, e.g. `commerce/products?limit=10`.
     */
    public function lastPath(string $prefix = '/api/channel/v1/'): string
    {
        $url = $this->last()['url'];
        $position = strpos($url, $prefix);

        return $position === false ? $url : substr($url, $position + strlen($prefix));
    }
}
