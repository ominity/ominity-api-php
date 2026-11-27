<?php

namespace Tests\Ominity\Api;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Response;
use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\OminityApiClient;
use PHPUnit\Framework\TestCase;

class ApiExceptionTest extends TestCase
{
    private const QUERY_ERROR = '{
        "status": 400,
        "title": "Bad Request",
        "detail": "filter[colour]: Unknown filter `colour`. Did you mean `color`? (and 1 more)",
        "errors": [
            {"parameter": "filter[colour]", "code": "unknown_filter", "message": "Unknown filter `colour`.", "allowed": ["color", "status"], "suggestion": "color"},
            {"parameter": "limit", "code": "limit_too_large", "message": "The maximum allowed limit is 250."}
        ],
        "_links": {"documentation": {"href": "https://docs.ominity.com/overview/handling-errors", "type": "text/html"}}
    }';

    /**
     * @param Response $response
     * @return ApiException
     */
    private function thrownFor(Response $response)
    {
        $guzzle = $this->createMock(Client::class);
        $guzzle->method('send')->willReturn($response);

        $client = new OminityApiClient($guzzle);
        $client->setApiKey('testfoobarfoobarfoobarfoobarfoob');

        try {
            $client->performHttpCall('GET', 'commerce/orders?filter[colour]=red&limit=500');
        } catch (ApiException $exception) {
            return $exception;
        }

        $this->fail('No ApiException was thrown.');
    }

    public function testQueryErrorsOfA400AreExposed()
    {
        $exception = $this->thrownFor(new Response(400, ['Content-Type' => 'application/hal+json'], self::QUERY_ERROR));

        $this->assertSame(400, $exception->getCode());
        $this->assertSame('filter[colour]', $exception->getField());
        $this->assertSame([
            [
                'parameter' => 'filter[colour]',
                'code' => 'unknown_filter',
                'message' => 'Unknown filter `colour`.',
                'allowed' => ['color', 'status'],
                'suggestion' => 'color',
            ],
            [
                'parameter' => 'limit',
                'code' => 'limit_too_large',
                'message' => 'The maximum allowed limit is 250.',
                'allowed' => null,
                'suggestion' => null,
            ],
        ], $exception->getQueryErrors());
        $this->assertCount(2, $exception->getErrors());
        $this->assertStringContainsString('Did you mean `color`?', $exception->getMessage());
        $this->assertStringContainsString('limit: The maximum allowed limit is 250.', $exception->getMessage());
        $this->assertSame('https://docs.ominity.com/overview/handling-errors', $exception->getDocumentationUrl());
    }

    public function testCodedValidationErrorsOfA422AreExposed()
    {
        $exception = $this->thrownFor(new Response(422, ['Content-Type' => 'application/hal+json'], '{
            "status": 422,
            "title": "Unprocessable Entity",
            "detail": "Validation failed for the request",
            "code": "order.not_cancellable",
            "errors": {"order": ["The order could not be cancelled."]}
        }'));

        $this->assertSame('order.not_cancellable', $exception->getErrorCode());
        $this->assertSame(['order' => ['The order could not be cancelled.']], $exception->getErrors());
        $this->assertSame([], $exception->getQueryErrors());
        $this->assertSame('order', $exception->getField());
        $this->assertStringContainsString('order: The order could not be cancelled.', $exception->getMessage());
    }

    public function testGraphQLErrorListsAreSummarised()
    {
        $exception = $this->thrownFor(new Response(403, ['Content-Type' => 'application/json'], '{"errors": [{"message": "GraphQL needs an API key; user access tokens cannot use it."}]}'));

        $this->assertSame(403, $exception->getCode());
        $this->assertStringContainsString('(403: Forbidden): GraphQL needs an API key', $exception->getMessage());
        $this->assertNull($exception->getField());
    }

    public function testTheCurlAdapterPathReadsTheSamePayload()
    {
        $body = json_decode(self::QUERY_ERROR);
        $error = ApiException::describeErrorPayload($body, 400);
        $exception = (new ApiException('x', 400, $error['field']))->setErrorPayload($body);

        $this->assertSame('filter[colour]', $error['field']);
        $this->assertSame('color', $exception->getQueryErrors()[0]['suggestion']);
        $this->assertNull($exception->getErrorCode());
    }
}
