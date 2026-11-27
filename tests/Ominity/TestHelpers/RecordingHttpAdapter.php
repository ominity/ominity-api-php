<?php

namespace Tests\Ominity\TestHelpers;

use Ominity\Api\HttpAdapter\HttpAdapterInterface;

/**
 * Returns queued responses and records every request, so endpoint tests can assert the method, URL and body.
 */
class RecordingHttpAdapter implements HttpAdapterInterface
{
    /**
     * @var array<int, \stdClass|string|null>
     */
    private $responses;

    /**
     * @var array<int, array{method: string, url: string, headers: array, body: string|null}>
     */
    public $requests = [];

    /**
     * @param \stdClass|string|null ...$responses Decoded JSON responses, returned in order.
     */
    public function __construct(...$responses)
    {
        $this->responses = $responses;
    }

    public function send($httpMethod, $url, $headers, $httpBody)
    {
        $this->requests[] = ['method' => $httpMethod, 'url' => $url, 'headers' => $headers, 'body' => $httpBody];

        return array_shift($this->responses);
    }

    public function versionString()
    {
        return null;
    }

    /**
     * @return array{method: string, url: string, headers: array, body: string|null}
     */
    public function lastRequest()
    {
        return end($this->requests);
    }

    /**
     * @return array|null
     */
    public function lastBody()
    {
        $body = $this->lastRequest()['body'];

        return $body === null ? null : json_decode($body, true);
    }
}
