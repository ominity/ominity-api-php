<?php

namespace Tests\Ominity\Api\Endpoints;

use Ominity\Api\OminityApiClient;
use PHPUnit\Framework\TestCase;
use Tests\Ominity\TestHelpers\RecordingHttpAdapter;

abstract class EndpointTestCase extends TestCase
{
    /**
     * @var RecordingHttpAdapter
     */
    protected $adapter;

    /**
     * @param \stdClass|string|null ...$responses
     * @return OminityApiClient
     */
    protected function client(...$responses)
    {
        $this->adapter = new RecordingHttpAdapter(...$responses);

        $client = new OminityApiClient($this->adapter);
        $client->setApiKey('testfoobarfoobarfoobarfoobarfoob');

        return $client;
    }

    /**
     * @param string $json
     * @return \stdClass
     */
    protected function json($json)
    {
        return json_decode($json);
    }

    protected function assertRequest($method, $path, $body = null)
    {
        $request = $this->adapter->lastRequest();

        $this->assertSame($method, $request['method']);
        $this->assertSame(OminityApiClient::API_ENDPOINT . '/v1/' . $path, $request['url']);

        if (func_num_args() > 2) {
            $this->assertSame($body, $this->adapter->lastBody());
        }
    }
}
