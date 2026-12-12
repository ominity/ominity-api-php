<?php

declare(strict_types=1);

namespace Tests\Ominity\Channel;

use Ominity\Api\Channel\ChannelClient;
use PHPUnit\Framework\TestCase;
use Tests\Ominity\TestHelpers\MockHttpAdapter;

final class CartFlowTest extends TestCase
{
    private const CART = '0193b7c2-5f1e-7a4d-9c3b-2e8f6a1d4c70';

    public function testTheCartTokenOfANewCartIsKeptAndSentFromThenOn(): void
    {
        $http = new MockHttpAdapter(
            MockHttpAdapter::json(['token' => 'ct_secret', 'id' => self::CART, 'resource' => 'cart'], 201, ['X-Execution-Id' => 'exe_1']),
            MockHttpAdapter::json(['id' => self::CART, 'resource' => 'cart']),
            MockHttpAdapter::json(['id' => 501, 'resource' => 'order'], 201),
            MockHttpAdapter::json(['id' => 'tr_1', 'resource' => 'payment', '_links' => ['checkout' => ['href' => 'https://pay.example.test/tr_1']]], 201),
        );
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $cart = $channel->commerce->carts->create(['country' => 'BE', 'items' => [['productId' => 12, 'quantity' => 1]]]);

        $this->assertSame('commerce/carts', $http->lastPath());
        $this->assertNull($http->lastHeader('Ominity-Cart-Token'));
        $this->assertSame('ct_secret', $channel->getCartToken());
        $this->assertSame('exe_1', $cart->executionId());

        $channel->commerce->carts->get(self::CART);
        $this->assertSame('ct_secret', $http->lastHeader('Ominity-Cart-Token'));

        $order = $channel->commerce->carts->checkout(self::CART, ['notes' => 'Ring twice']);
        $this->assertSame('commerce/carts/' . self::CART . '/checkout', $http->lastPath());
        $this->assertSame('ct_secret', $http->lastHeader('Ominity-Cart-Token'));
        $this->assertNotNull($http->lastHeader('Idempotency-Key'));

        $payment = $channel->commerce->orders->createPayment($order->id() ?? 0, 3, 'https://shop.example.test/done');
        $this->assertSame('commerce/orders/501/payments', $http->lastPath());
        $this->assertSame(['paymentMethodId' => 3, 'redirectUrl' => 'https://shop.example.test/done'], $http->lastBody());
        $this->assertSame('https://pay.example.test/tr_1', $payment->link('checkout'));
    }

    public function testACartWithoutATokenLeavesTheKeptTokenAlone(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(['id' => self::CART], 201));
        $channel = (new ChannelClient('https://shop.example.test', 'pk_a', 'user-token', $http))->setCartToken('ct_old');

        $channel->commerce->carts->create(['country' => 'BE']);

        $this->assertSame('ct_old', $channel->getCartToken());
    }

    public function testAStoredTokenIsGivenBackOnALaterRequest(): void
    {
        $http = new MockHttpAdapter();
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $channel->setCartToken('ct_from_session')->commerce->carts->update(self::CART, ['shippingMethodId' => 2]);

        $this->assertSame('PATCH', $http->last()['method']);
        $this->assertSame('ct_from_session', $http->lastHeader('Ominity-Cart-Token'));
    }
}
