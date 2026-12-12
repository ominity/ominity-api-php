<?php

declare(strict_types=1);

namespace Ominity\Api\HttpAdapter;

/**
 * An HTTP adapter that hands back the whole response (status, headers, body) instead of a decoded body.
 *
 * The 2.0 clients need it; the built-in cURL and Guzzle adapters implement it next to the legacy
 * {@see HttpAdapterInterface}. An implementation never throws for an HTTP error status: it returns the response, and
 * the client turns 4xx and 5xx answers into {@see \Ominity\Api\Client\ApiException}. When no response was received
 * (DNS, connect, TLS, timeout), it throws {@see \Ominity\Api\Client\ConnectionException}.
 *
 * Retries of connection failures may happen inside the adapter; they resend the same headers, so a write keeps its
 * `Idempotency-Key`.
 */
interface ResponseAwareHttpAdapterInterface
{
    /**
     * @param array<string, string> $headers
     *
     * @throws \Ominity\Api\Client\ConnectionException
     */
    public function sendRequest(string $httpMethod, string $url, array $headers, ?string $httpBody): HttpResponse;

    /**
     * The name and version of the underlying HTTP client for the User-Agent, e.g. "Guzzle/7".
     *
     * @return string|null
     */
    public function versionString();
}
