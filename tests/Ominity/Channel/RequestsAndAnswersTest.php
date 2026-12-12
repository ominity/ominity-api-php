<?php

declare(strict_types=1);

namespace Tests\Ominity\Channel;

use Ominity\Api\Channel\ChannelClient;
use Ominity\Api\Channel\Endpoints\Modules\FormsEndpoint;
use Ominity\Api\Client\Resource;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Ominity\TestHelpers\MockHttpAdapter;

/**
 * Bodies the Channel API's controllers validate, and answers read as the controllers and resources give them.
 */
final class RequestsAndAnswersTest extends TestCase
{
    /**
     * @return iterable<string, array{\Closure(ChannelClient): mixed, array<string, mixed>}>
     */
    public static function bodies(): iterable
    {
        yield 'password' => [fn (ChannelClient $x) => $x->account->changePassword('old horse', 'new horse'), ['currentPassword' => 'old horse', 'password' => 'new horse']];
        yield 'first password' => [fn (ChannelClient $x) => $x->account->changePassword(null, 'new horse'), ['password' => 'new horse']];
        yield 'passkey challenge' => [fn (ChannelClient $x) => $x->account->passkeys->challenge('https://shop.example.test'), ['origin' => 'https://shop.example.test']];
        yield 'passkey create' => [
            fn (ChannelClient $x) => $x->account->passkeys->create('ch-1', '{"id":"cred","response":{}}', 'Laptop'),
            ['challengeId' => 'ch-1', 'credential' => ['id' => 'cred', 'response' => []], 'name' => 'Laptop'],
        ];
        yield 'mfa sms' => [fn (ChannelClient $x) => $x->account->mfa->enable('sms', '+32470123456'), ['phone' => '+32470123456']];
        yield 'member role' => [fn (ChannelClient $x) => $x->commerce->customers->users->update(4, 7, 2), ['roleId' => 2]];
        yield 'invitation' => [
            fn (ChannelClient $x) => $x->commerce->customers->invitations->create(4, 'sam@northwind.example', 2, 'https://shop.example.test/invitations/{token}', 'nl'),
            ['email' => 'sam@northwind.example', 'roleId' => 2, 'acceptUrl' => 'https://shop.example.test/invitations/{token}', 'language' => 'nl'],
        ];
        yield 'customer settings' => [
            fn (ChannelClient $x) => $x->commerce->customers->updateSettings(4, ['documents.deliveryMethod' => 'peppol']),
            ['settings' => ['documents.deliveryMethod' => 'peppol']],
        ];
        yield 'billing client mode' => [fn (ChannelClient $x) => $x->commerce->customers->billing->updateClient(4, 2, 'everything'), ['mode' => 'everything']];
        yield 'order payment' => [
            fn (ChannelClient $x) => $x->commerce->orders->createPayment(501, 3, 'https://shop.example.test/done', ['issuerId' => 9]),
            ['paymentMethodId' => 3, 'redirectUrl' => 'https://shop.example.test/done', 'issuerId' => 9],
        ];
        yield 'order cancel' => [fn (ChannelClient $x) => $x->commerce->orders->cancel(501), []];
        yield 'form submit' => [
            fn (ChannelClient $x) => $x->forms->submit(3, ['name' => 'Jamie'], 'captcha-token'),
            ['data' => ['name' => 'Jamie'], 'recaptchaToken' => 'captcha-token'],
        ];
        yield 'form upload' => [
            fn (ChannelClient $x) => $x->forms->createUpload(3, 'resume', 'resume.pdf', 'application/pdf', 184320),
            ['field' => 'resume', 'filename' => 'resume.pdf', 'mimeType' => 'application/pdf', 'size' => 184320],
        ];
        yield 'affiliate' => [fn (ChannelClient $x) => $x->affiliates->setAffiliate(4, '7K4-Q9X-PT3'), ['affiliateCode' => '7K4-Q9X-PT3']];
        yield 'affiliate settlement' => [fn (ChannelClient $x) => $x->affiliates->updateSettlement(4, 'credit'), ['method' => 'credit']];
        yield 'affiliate client billing' => [fn (ChannelClient $x) => $x->affiliates->updateClientBilling(4, 6, 'off'), ['billing' => 'off']];
        yield 'access request policy' => [fn (ChannelClient $x) => $x->partners->updateAccessRequestPolicy(4, 'nobody'), ['accessRequests' => 'nobody']];
        yield 'partner assignments' => [
            fn (ChannelClient $x) => $x->partners->updateAssignments(4, 9, ['assignments' => [['roleId' => 2, 'permissions' => null]]]),
            ['assignments' => [['roleId' => 2, 'permissions' => null]]],
        ];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('bodies')]
    public function testBody(\Closure $call, array $body): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(['id' => 1]));

        $call(new ChannelClient('https://shop.example.test', 'pk_a', 'user-token', $http));

        $this->assertSame($body, $http->lastBody() ?? []);
    }

    /**
     * @return iterable<string, array{\Closure(ChannelClient): \Ominity\Api\Client\Page, string}>
     */
    public static function lists(): iterable
    {
        yield 'offers' => [fn (ChannelClient $x) => $x->commerce->products->offers(12), 'offers'];
        yield 'payment methods' => [fn (ChannelClient $x) => $x->commerce->paymentMethods->list(), 'paymentMethods'];
        yield 'passkeys' => [fn (ChannelClient $x) => $x->account->passkeys->list(), 'userPasskeys'];
        yield 'mfa methods' => [fn (ChannelClient $x) => $x->account->mfa->list(), 'userMfaMethods'];
        yield 'recovery codes' => [fn (ChannelClient $x) => $x->account->mfa->recoveryCodes(), 'userRecoveryCodes'];
        yield 'sign-ins' => [fn (ChannelClient $x) => $x->account->signIns(), 'userLogins'];
        yield 'groups' => [fn (ChannelClient $x) => $x->commerce->customers->groups(4), 'customerGroups'];
        yield 'roles' => [fn (ChannelClient $x) => $x->commerce->customers->roles(4), 'customerUserRoles'];
        yield 'members' => [fn (ChannelClient $x) => $x->commerce->customers->users->list(4), 'customerUsers'];
        yield 'invitations' => [fn (ChannelClient $x) => $x->commerce->customers->invitations->list(4), 'customerUserInvitations'];
        yield 'billing clients' => [fn (ChannelClient $x) => $x->commerce->customers->billing->clients(4), 'billingLinks'];
        yield 'passages' => [fn (ChannelClient $x) => $x->knowledgebase->passages('returns'), 'knowledgebasePassages'];
        yield 'affiliate clients' => [fn (ChannelClient $x) => $x->affiliates->clients(4), 'relationships'];
        yield 'access grants' => [fn (ChannelClient $x) => $x->partners->accessGrants(4), 'accessGrants'];
        yield 'social providers' => [fn (ChannelClient $x) => $x->auth->socialProviders(), 'socialProviders'];
        yield 'shipping methods' => [fn (ChannelClient $x) => $x->commerce->carts->shippingMethods('c-1'), 'shippingMethods'];
        yield 'product groups' => [fn (ChannelClient $x) => $x->commerce->productGroups->list(), 'productGroups'];
        yield 'blog posts' => [fn (ChannelClient $x) => $x->blog->posts->list(), 'blogPosts'];
        yield 'bookings occurrences' => [fn (ChannelClient $x) => $x->bookings->occurrences(5), 'bookingsEventOccurrences'];
    }

    #[DataProvider('lists')]
    public function testListsReadTheirKey(\Closure $call, string $key): void
    {
        // Another list first: the key decides, not the order.
        $http = new MockHttpAdapter(MockHttpAdapter::json([
            '_embedded' => ['other' => [['id' => 99]], $key => [['id' => 1], ['id' => 2]]],
            'count' => 2,
        ]));

        $page = $call(new ChannelClient('https://shop.example.test', 'pk_a', 'user-token', $http));

        $this->assertSame([1, 2], array_map(fn (Resource $item): mixed => $item->id, $page->items()));
    }

    public function testTheCustomerPermissionsAreOneResource(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json([
            'resource' => 'customer_user_permission_catalog',
            'groups' => [['key' => 'orders', 'name' => 'Orders']],
            'permissions' => [['key' => 'customer.orders.view', 'group' => 'orders', 'name' => 'View orders']],
        ], 200, [], 'application/json'));

        $catalog = (new ChannelClient('https://shop.example.test', 'pk_a', 'user-token', $http))->commerce->customers->permissions();

        $this->assertSame('customer.orders.view', $catalog->get('permissions.0.key'));
    }

    public function testNewRecoveryCodesAreListed(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json([
            '_embedded' => ['userRecoveryCodes' => [['code' => 'ab12-cd34'], ['code' => 'ef56-gh78']]],
            'count' => 2,
        ], 201));

        $codes = (new ChannelClient('https://shop.example.test', 'pk_a', 'user-token', $http))->account->mfa->regenerateRecoveryCodes();

        $this->assertSame(['ab12-cd34', 'ef56-gh78'], array_map(fn (Resource $code): mixed => $code->code, $codes));
    }

    public function testATrackingEventGetsATimestampAndAnswersTheVisitor(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(['visitorId' => '648cd59e-8f79-40a7-a4de-1fb65b42c00c'], 202, [], 'application/json'));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $answer = $channel->tracking->sendEvent(['event' => 'page_view', 'url' => 'https://shop.example.test/']);

        $body = $http->lastBody() ?? [];
        $this->assertSame('page_view', $body['event']);
        $this->assertIsString($body['timestamp']);
        $this->assertNotFalse(\DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $body['timestamp']));
        $this->assertSame('648cd59e-8f79-40a7-a4de-1fb65b42c00c', $answer->visitorId);

        $channel->tracking->sendEvent(['event' => 'click', 'timestamp' => '2026-12-12T10:20:30Z']);
        $this->assertSame('2026-12-12T10:20:30Z', ($http->lastBody() ?? [])['timestamp']);
    }

    public function testAFileAnswerComesFromTheUpload(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json([
            'key' => 'forms/tmp/4/01jf3q7r8m2x5v9c6b1n0k4t2y.pdf',
            'url' => 'https://files.example.test/forms/tmp/4/01jf3q7r8m2x5v9c6b1n0k4t2y.pdf?X-Amz-Signature=x',
            'method' => 'PUT',
            'headers' => ['Content-Type' => 'application/pdf'],
            'expiresAt' => '2026-12-12T10:35:00+00:00',
            'field' => 'resume',
            'filename' => 'resume.pdf',
            'mimeType' => 'application/pdf',
            'size' => 184320,
        ], 201, [], 'application/json'));

        $upload = (new ChannelClient('https://shop.example.test', 'pk_a', null, $http))->forms->createUpload(4, 'resume', 'resume.pdf', 'application/pdf', 184320);

        $this->assertSame(
            ['key' => 'forms/tmp/4/01jf3q7r8m2x5v9c6b1n0k4t2y.pdf', 'filename' => 'resume.pdf', 'mimeType' => 'application/pdf', 'size' => 184320],
            FormsEndpoint::fileAnswer($upload),
        );
    }

    public function testAMenuIsFoundByItsExactIdentifier(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(['_embedded' => ['menus' => [['id' => 3, 'identifier' => 'header']]], 'count' => 1]));

        $menu = (new ChannelClient('https://shop.example.test', 'pk_a', null, $http))->cms->menus->findByIdentifier('header', ['include' => 'rendered']);

        $this->assertSame(3, $menu?->id);
        $this->assertSame('cms/menus?limit=1&include=rendered&filter%5Bidentifier%5D%5Beq%5D=header', $http->lastPath());

        $none = (new ChannelClient('https://shop.example.test', 'pk_a', null, new MockHttpAdapter(MockHttpAdapter::json(['_embedded' => ['menus' => []], 'count' => 0]))))
            ->cms->menus->findByIdentifier('footer');
        $this->assertNull($none);
    }

    public function testAResolvedRouteCarriesItsPage(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json([
            'resource' => 'route',
            'name' => 'page',
            'locale' => 'nl',
            'parameters' => ['id' => 12, 'slug' => 'over-ons'],
            'alternates' => ['en' => ['name' => 'page', 'locale' => 'en', 'parameters' => ['id' => 12, 'slug' => 'about-us']]],
            '_embedded' => ['page' => ['resource' => 'page', 'id' => 12, 'slug' => 'over-ons']],
        ]));

        $route = (new ChannelClient('https://shop.example.test', 'pk_a', null, $http))->cms->routes->resolve('/over-ons', ['include' => 'content']);

        $this->assertSame('cms/routes/resolve?path=%2Fover-ons&include=content', $http->lastPath());
        $this->assertSame('about-us', $route->get('alternates.en.parameters.slug'));
        $page = $route->embedded('page');
        $this->assertInstanceOf(Resource::class, $page);
        $this->assertSame(12, $page->id);
    }
}
