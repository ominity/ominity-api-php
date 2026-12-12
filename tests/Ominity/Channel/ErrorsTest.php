<?php

declare(strict_types=1);

namespace Tests\Ominity\Channel;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use Ominity\Api\Channel\Auth\MfaRequiredException;
use Ominity\Api\Channel\ChannelClient;
use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\ConnectionException;
use Ominity\Api\HttpAdapter\HttpResponse;
use PHPUnit\Framework\TestCase;
use Tests\Ominity\TestHelpers\MockHttpAdapter;

final class ErrorsTest extends TestCase
{
    private function channel(MockHttpAdapter $http): ChannelClient
    {
        return new ChannelClient('https://shop.example.test', 'pk_a', null, $http);
    }

    public function testAHalProblemBecomesAnApiException(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json([
            'status' => 422,
            'code' => 'validation_failed',
            'title' => 'Unprocessable Entity',
            'detail' => 'Validation failed',
            'errors' => ['email' => ['The email field is required.'], 'country' => ['The country is not sold to.']],
            '_links' => ['documentation' => ['href' => 'https://docs.ominity.com/overview/handling-errors', 'type' => 'text/html']],
        ], 422, ['X-Execution-Id' => 'exe_42']));

        try {
            $this->channel($http)->commerce->carts->create(['country' => 'XX']);
            $this->fail('Expected an ApiException.');
        } catch (ApiException $e) {
            $this->assertSame(422, $e->status);
            $this->assertSame(422, $e->getCode());
            $this->assertSame('validation_failed', $e->errorCode);
            $this->assertSame('Unprocessable Entity', $e->title);
            $this->assertSame('Validation failed', $e->detail);
            $this->assertSame('https://docs.ominity.com/overview/handling-errors', $e->documentationUrl);
            $this->assertSame('exe_42', $e->executionId);
            $this->assertSame('email', $e->field());
            $this->assertSame(['The email field is required.'], $e->fieldErrors()['email']);
            $this->assertTrue($e->isValidationError());
            $this->assertSame('POST', $e->requestMethod);
            $this->assertSame('https://shop.example.test/api/channel/v1/commerce/carts', $e->requestUrl);
            $this->assertStringContainsString('422 Unprocessable Entity: Validation failed [validation_failed]', $e->getMessage());
            $this->assertStringContainsString('email: The email field is required.', $e->getMessage());
            $this->assertStringContainsString('exe_42', $e->getMessage());
        }
    }

    public function testRetryAfterOfARateLimit(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(
            ['status' => 429, 'code' => 'too_many_requests', 'title' => 'Too Many Requests', 'detail' => 'Slow down.'],
            429,
            ['Retry-After' => '17', 'X-RateLimit-Limit' => '120', 'X-RateLimit-Remaining' => '0'],
        ));

        try {
            $this->channel($http)->commerce->orders->createPayment(1, 2, 'https://shop.example.test');
            $this->fail('Expected an ApiException.');
        } catch (ApiException $e) {
            $this->assertTrue($e->isRateLimited());
            $this->assertSame(17, $e->retryAfter);
            $this->assertSame(0, $e->response?->meta->rateLimit?->remaining);
        }
    }

    public function testAnOAuthErrorIsReadTheSameWay(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(
            ['error' => 'invalid_client', 'error_description' => 'The client is not a storefront client of this channel.', 'message' => 'The client is not a storefront client of this channel.'],
            401,
            [],
            'application/json',
        ));

        try {
            $this->channel($http)->auth->exchangeEmailCode('client', 'jamie@northwind.example', '123456');
            $this->fail('Expected an ApiException.');
        } catch (ApiException $e) {
            $this->assertNotInstanceOf(MfaRequiredException::class, $e);
            $this->assertSame('invalid_client', $e->errorCode);
            $this->assertSame('The client is not a storefront client of this channel.', $e->detail);
            $this->assertSame('Unauthorized', $e->title);
            $this->assertTrue($e->isUnauthorized());
        }
    }

    public function testMfaRequiredCarriesTheMfaTokenAndMethods(): void
    {
        // The answer of POST auth/token (grant_type=password) for an account with MFA.
        $http = new MockHttpAdapter(MockHttpAdapter::json(
            [
                'error' => 'mfa_required',
                'error_description' => 'Enter a code from one of your two-factor methods.',
                'message' => 'Enter a code from one of your two-factor methods.',
                'mfa_token' => 'mfa_abc',
                'mfa_methods' => [['method' => 'authenticator', 'hint' => null], ['method' => 'sms', 'hint' => '•••• 56'], ['method' => 'recovery_code', 'hint' => null]],
            ],
            401,
            [],
            'application/json',
        ));

        try {
            $this->channel($http)->auth->signInWithPassword('client', 'jamie@northwind.example', 'correct horse');
            $this->fail('Expected an MfaRequiredException.');
        } catch (MfaRequiredException $e) {
            $this->assertSame('mfa_abc', $e->mfaToken);
            $this->assertSame(['authenticator', 'sms', 'recovery_code'], $e->methodNames());
            $this->assertSame('•••• 56', $e->hint('sms'));
            $this->assertNull($e->hint('authenticator'));
            $this->assertSame(401, $e->status);
            $this->assertSame('mfa_required', $e->errorCode);
        }
    }

    public function testAnUnverifiedAddressIsAnErrorCode(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(
            ['error' => 'email_not_verified', 'error_description' => 'The email address isn\'t verified yet.', 'message' => 'The email address isn\'t verified yet.'],
            400,
            [],
            'application/json',
        ));

        try {
            $this->channel($http)->auth->signInWithPassword('client', 'jamie@northwind.example', 'pw');
            $this->fail('Expected an ApiException.');
        } catch (ApiException $e) {
            $this->assertNotInstanceOf(MfaRequiredException::class, $e);
            $this->assertSame('email_not_verified', $e->errorCode);
            $this->assertSame(400, $e->status);
        }
    }

    public function testANonJsonErrorStillBecomesAnApiException(): void
    {
        $http = new MockHttpAdapter(new HttpResponse(502, ['Content-Type' => 'text/html'], '<html>Bad gateway</html>'));

        try {
            $this->channel($http)->channel->get();
            $this->fail('Expected an ApiException.');
        } catch (ApiException $e) {
            $this->assertSame(502, $e->status);
            $this->assertSame('Bad Gateway', $e->title);
            $this->assertTrue($e->isServerError());
            $this->assertSame('<html>Bad gateway</html>', $e->response?->body);
        }
    }

    public function testAnUndecodableSuccessIsAnApiException(): void
    {
        $http = new MockHttpAdapter(new HttpResponse(200, ['Content-Type' => 'application/hal+json'], '{not json'));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Unable to decode');

        $this->channel($http)->channel->get();
    }

    public function testAFailedConnectionIsAConnectionException(): void
    {
        $mock = new MockHandler([new ConnectException('Could not resolve host', new Request('GET', 'https://shop.example.test'))]);
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, new Client(['handler' => HandlerStack::create($mock)]));

        try {
            $channel->channel->get();
            $this->fail('Expected a ConnectionException.');
        } catch (ConnectionException $e) {
            $this->assertInstanceOf(ApiException::class, $e);
            $this->assertSame(0, $e->status);
            $this->assertStringContainsString('Could not resolve host', $e->getMessage());
        }
    }
}
