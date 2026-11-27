<?php

namespace Tests\Ominity\Api\Endpoints;

use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\Resources\ApiKey;
use Ominity\Api\Resources\Users\User;

class MeEndpointTest extends EndpointTestCase
{
    public function testAKeyOnlyRequestReturnsTheApiKey()
    {
        $client = $this->client($this->json('{
            "resource": "api_key",
            "id": 12,
            "kind": "admin",
            "description": "ERP sync",
            "channelId": null,
            "scopes": ["commerce.*"],
            "lastUsedAt": "2026-11-27T09:00:00+00:00",
            "updatedAt": "2026-11-01T00:00:00+00:00",
            "createdAt": "2026-11-01T00:00:00+00:00",
            "_links": {"self": {"href": "https://api.ominity.com/v1/me", "type": "application/hal+json"}}
        }'));

        $me = $client->me->get();

        $this->assertRequest('GET', 'me');
        $this->assertInstanceOf(ApiKey::class, $me);
        $this->assertTrue($me->isAdminKey());
        $this->assertNull($me->channelId);
        $this->assertTrue($me->hasScope('commerce.orders.view'));
        $this->assertFalse($me->hasScope('settings.api_keys.manage'));
    }

    public function testAUserTokenReturnsTheUser()
    {
        $client = $this->client($this->json('{"resource": "user", "id": 7, "firstName": "Ann", "lastName": "Peeters", "email": "ann@example.com"}'));

        $me = $client->me->get();

        $this->assertInstanceOf(User::class, $me);
        $this->assertSame('ann@example.com', $me->email);
    }

    public function testAnUnexpectedResourceIsRefused()
    {
        $client = $this->client($this->json('{"resource": "admin", "id": 1}'));

        $this->expectException(ApiException::class);

        $client->me->get();
    }
}
