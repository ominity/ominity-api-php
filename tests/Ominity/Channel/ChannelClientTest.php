<?php

declare(strict_types=1);

namespace Tests\Ominity\Channel;

use Ominity\Api\Channel\ChannelClient;
use Ominity\Api\Channel\KeyKind;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Exceptions\UnrecognizedClientException;
use Ominity\Api\HttpAdapter\Guzzle6And7HttpAdapter;
use PHPUnit\Framework\TestCase;
use Tests\Ominity\TestHelpers\MockHttpAdapter;
use Tests\Ominity\TestHelpers\RecordingHttpAdapter;

final class ChannelClientTest extends TestCase
{
    private MockHttpAdapter $http;

    protected function setUp(): void
    {
        $this->http = new MockHttpAdapter();
    }

    private function client(?string $key = 'pk_test_1234567890', mixed $token = null): ChannelClient
    {
        return new ChannelClient('https://shop.example.test/', $key, $token, $this->http);
    }

    public function testTheBaseUrlIsTheInstallationAndTheClientAddsItsPrefix(): void
    {
        $channel = $this->client();
        $channel->channel->get();

        $this->assertSame('https://shop.example.test', $channel->baseUrl());
        $this->assertSame('https://shop.example.test/api/channel/v1', $channel->apiUrl());
        $this->assertSame('GET', $this->http->last()['method']);
        $this->assertSame('https://shop.example.test/api/channel/v1/channel', $this->http->last()['url']);
    }

    public function testAnInvalidBaseUrlIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ChannelClient('shop.example.test', 'pk_x', null, $this->http);
    }

    public function testThePublishableKeyAndTheUserTokenAreSentTogether(): void
    {
        $this->client('pk_live_abc', 'user-access-token')->account->get();

        $this->assertSame('pk_live_abc', $this->http->lastHeader('Ominity-Key'));
        $this->assertSame('Bearer user-access-token', $this->http->lastHeader('Authorization'));
    }

    public function testWithoutATokenNoAuthorizationHeaderIsSent(): void
    {
        $this->client()->commerce->products->list();

        $this->assertNotNull($this->http->lastHeader('Ominity-Key'));
        $this->assertNull($this->http->lastHeader('Authorization'));
    }

    public function testATokenProviderIsAskedOnEveryRequest(): void
    {
        $tokens = ['first', 'second'];
        $channel = $this->client('pk_a', function () use (&$tokens): ?string {
            return array_shift($tokens);
        });

        $channel->account->get();
        $this->assertSame('Bearer first', $this->http->lastHeader('Authorization'));

        $channel->account->get();
        $this->assertSame('Bearer second', $this->http->lastHeader('Authorization'));

        $channel->account->get();
        $this->assertNull($this->http->lastHeader('Authorization'));
    }

    public function testKeysOfAnyFormatAreAcceptedAndTheirKindIsKnown(): void
    {
        $publishable = $this->client('pk_' . str_repeat('a', 40));
        $secret = $this->client('sk-some_secret.key/with+chars');

        $this->assertSame(KeyKind::Publishable, $publishable->keyKind());
        $this->assertSame(KeyKind::Secret, $secret->keyKind());
        $this->assertTrue($secret->hasSecretKey());
        $this->assertFalse($publishable->hasSecretKey());
    }

    public function testAKeyWithSpacesIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->client('pk_with space');
    }

    public function testARequestWithoutAKeyIsRefusedBeforeItIsSent(): void
    {
        $channel = $this->client(null);

        try {
            $channel->channel->get();
            $this->fail('Expected a LogicException.');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('key', $e->getMessage());
        }

        $this->assertSame([], $this->http->requests);
    }

    public function testContextHeaders(): void
    {
        $channel = $this->client()
            ->setCurrency('usd')
            ->setCustomer(42)
            ->setCartToken('ct_token')
            ->setLanguage('nl-BE')
            ->setPreview('prv_preview')
            ->setVisitorId('visitor-1');

        $channel->cms->pages->list();

        $this->assertSame('USD', $this->http->lastHeader('Ominity-Currency'));
        $this->assertSame('42', $this->http->lastHeader('Ominity-Customer'));
        $this->assertSame('ct_token', $this->http->lastHeader('Ominity-Cart-Token'));
        $this->assertSame('nl-BE', $this->http->lastHeader('Accept-Language'));
        $this->assertSame('prv_preview', $this->http->lastHeader('Ominity-Preview'));
        $this->assertSame('visitor-1', $this->http->lastHeader('Ominity-Visitor'));
        $this->assertNull($this->http->lastHeader('X-Channel-Id'));
    }

    public function testClearedContextIsNotSent(): void
    {
        $channel = $this->client()->setCurrency('EUR')->setCustomer(1)->setCartToken('ct_1');
        $channel->setCurrency(null)->setCustomer(null)->setCartToken(null);

        $channel->channel->get();

        $this->assertNull($this->http->lastHeader('Ominity-Currency'));
        $this->assertNull($this->http->lastHeader('Ominity-Customer'));
        $this->assertNull($this->http->lastHeader('Ominity-Cart-Token'));
    }

    public function testVisitorHeadersAreSentWithASecretKey(): void
    {
        $channel = $this->client('secret-channel-key')->setVisitor('203.0.113.9', 'Mozilla/5.0');
        $channel->forms->submit(3, ['name' => 'Jamie']);

        $this->assertSame('203.0.113.9', $this->http->lastHeader('Ominity-Visitor-IP'));
        $this->assertSame('Mozilla/5.0', $this->http->lastHeader('Ominity-Visitor-Agent'));
    }

    public function testAPublishableKeyCannotForwardTheVisitor(): void
    {
        $this->expectException(\LogicException::class);

        $this->client('pk_public')->setVisitor('203.0.113.9');
    }

    public function testVisitorIsDroppedWhenTheKeyBecomesPublishable(): void
    {
        $channel = $this->client('secret')->setVisitor('203.0.113.9');
        $channel->setKey('pk_public');
        $channel->channel->get();

        $this->assertNull($this->http->lastHeader('Ominity-Visitor-IP'));
    }

    public function testAnInvalidVisitorIpIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->client('secret')->setVisitor('not-an-ip');
    }

    public function testHeaderValuesWithLineBreaksAreRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->client()->setCartToken("ct_1\r\nX-Evil: 1");
    }

    public function testUserAgentAndAccept(): void
    {
        $this->client()->channel->get();

        $this->assertStringContainsString('Ominity/' . BaseClient::CLIENT_VERSION, (string) $this->http->lastHeader('User-Agent'));
        $this->assertStringContainsString('Mock/1', (string) $this->http->lastHeader('User-Agent'));
        $this->assertStringContainsString('application/hal+json', (string) $this->http->lastHeader('Accept'));
        $this->assertNull($this->http->lastHeader('Content-Type'));
    }

    public function testWritesAreSentAsJson(): void
    {
        $this->client()->commerce->carts->addItem('0193b7c2-5f1e-7a4d-9c3b-2e8f6a1d4c70', ['productId' => 12, 'quantity' => 2]);

        $this->assertSame('application/json', $this->http->lastHeader('Content-Type'));
        $this->assertSame(['productId' => 12, 'quantity' => 2], $this->http->lastBody());
    }

    public function testAnEmptyWriteBodyIsAnEmptyObject(): void
    {
        $this->client('pk_a', 'token')->auth->signOut();

        $this->assertSame('{}', $this->http->last()['body']);
    }

    public function testACloneHasItsOwnContextAndEndpoints(): void
    {
        $channel = $this->client()->setCustomer(1);
        $copy = (clone $channel)->setCustomer(2);

        $copy->commerce->customers->get(2);
        $this->assertSame('2', $this->http->lastHeader('Ominity-Customer'));

        $channel->commerce->customers->get(1);
        $this->assertSame('1', $this->http->lastHeader('Ominity-Customer'));
    }

    public function testWhoami(): void
    {
        $this->http->queue(MockHttpAdapter::json(['resource' => 'api_key', 'kind' => 'channel_public']));

        $key = $this->client()->whoami();

        $this->assertSame('whoami', $this->http->lastPath());
        $this->assertSame('channel_public', $key->kind);
    }

    public function testAGuzzleClientIsWrapped(): void
    {
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, new \GuzzleHttp\Client());

        $this->assertInstanceOf(Guzzle6And7HttpAdapter::class, $channel->httpAdapter());
    }

    public function testALegacyOnlyAdapterIsRefused(): void
    {
        $this->expectException(UnrecognizedClientException::class);

        new ChannelClient('https://shop.example.test', 'pk_a', null, new RecordingHttpAdapter());
    }

    public function testTheDefaultAdapterIsPickedWhenNoneIsGiven(): void
    {
        $channel = new ChannelClient('https://shop.example.test', 'pk_a');

        $this->assertInstanceOf(Guzzle6And7HttpAdapter::class, $channel->httpAdapter());
    }
}
