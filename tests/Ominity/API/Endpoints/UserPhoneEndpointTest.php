<?php

namespace Tests\Ominity\Api\Endpoints;

use Ominity\Api\Resources\Users\User;

class UserPhoneEndpointTest extends EndpointTestCase
{
    public function testTheNumberIsSetWithAnUpdate()
    {
        $client = $this->client($this->json('{"resource": "user", "id": 7, "email": "ann@example.com", "phone": "+32470123456", "phoneVerifiedAt": null}'));

        $user = $client->users->update(7, ['phone' => '+32 470 12 34 56']);

        $this->assertRequest('PATCH', 'users/7', ['phone' => '+32 470 12 34 56']);
        $this->assertSame('+32470123456', $user->phone);
        $this->assertFalse($user->isPhoneVerified());
    }

    public function testACodeIsSentAndVerified()
    {
        $client = $this->client(
            $this->json('{"expiresAt": "2026-12-01T10:10:00+00:00"}'),
            $this->json('{"resource": "user", "id": 7, "phone": "+32470123456", "phoneVerifiedAt": "2026-12-01T10:02:00+00:00"}')
        );

        $sent = $client->users->phone->sendVerificationForId(7, ['ipAddress' => '203.0.113.10']);
        $this->assertRequest('POST', 'users/7/phone/verification', ['ipAddress' => '203.0.113.10']);
        $this->assertSame('2026-12-01T10:10:00+00:00', $sent->expiresAt);

        $user = $client->users->phone->verifyForId(7, '123456');
        $this->assertRequest('POST', 'users/7/phone/verify', ['code' => '123456']);
        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue($user->isPhoneVerified());
    }
}
