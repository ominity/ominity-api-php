<?php

declare(strict_types=1);

namespace Tests\Ominity\Channel;

use Ominity\Api\Channel\Auth\Pkce;
use Ominity\Api\Channel\Auth\Tokens;
use Ominity\Api\Channel\ChannelClient;
use PHPUnit\Framework\TestCase;
use Tests\Ominity\TestHelpers\MockHttpAdapter;

final class AuthTest extends TestCase
{
    private const TOKENS = ['token_type' => 'Bearer', 'expires_in' => 3600, 'access_token' => 'access-1', 'refresh_token' => 'refresh-1'];

    public function testPkceChallengeMatchesTheRfcExample(): void
    {
        // RFC 7636, appendix B.
        $pkce = Pkce::fromVerifier('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk');

        $this->assertSame('E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM', $pkce->challenge);
        $this->assertSame('S256', $pkce->method);
        $this->assertTrue($pkce->matches('E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM'));
    }

    public function testANewPkcePairIsRandomAndValid(): void
    {
        $first = Pkce::create();
        $second = Pkce::create(128);

        $this->assertSame(64, strlen($first->verifier));
        $this->assertSame(128, strlen($second->verifier));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9\-._~]{43,128}$/', $first->verifier);
        $this->assertNotSame($first->verifier, Pkce::create()->verifier);
        $this->assertSame(Pkce::challengeFor($first->verifier), $first->challenge);
        $this->assertDoesNotMatchRegularExpression('/[+\/=]/', $first->challenge);
    }

    public function testAnInvalidVerifierIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Pkce::fromVerifier('too-short');
    }

    public function testAStateIsRandomUrlSafe(): void
    {
        $state = Pkce::state();

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9\-_]{22}$/', $state);
        $this->assertNotSame($state, Pkce::state());
    }

    public function testTheHostedSignInUrl(): void
    {
        $channel = new ChannelClient('https://shop.example.test/', 'pk_a', null, new MockHttpAdapter());
        $pkce = Pkce::fromVerifier('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk');

        $url = $channel->auth->authorizationUrl(7, 'client-1', 'https://shop.example.test/callback', $pkce, 'xyz', ['openid', 'profile'], ['login_hint' => 'jamie@northwind.example']);

        $this->assertSame(
            'https://shop.example.test/sign-in/7/authorize?response_type=code&client_id=client-1'
            . '&redirect_uri=https%3A%2F%2Fshop.example.test%2Fcallback&code_challenge=E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM'
            . '&code_challenge_method=S256&state=xyz&scope=openid%20profile&login_hint=jamie%40northwind.example',
            $url,
        );
    }

    public function testEmailCodeSignIn(): void
    {
        $http = new MockHttpAdapter(
            MockHttpAdapter::json(['expiresAt' => '2026-12-12T10:00:00+00:00', 'resendAvailableAt' => '2026-12-12T09:51:00+00:00'], 202, [], 'application/json'),
            MockHttpAdapter::json(self::TOKENS, 200, [], 'application/json'),
        );
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $sent = $channel->auth->sendEmailCode('jamie@northwind.example', 'https://shop.example.test/sign-in');
        $this->assertSame('auth/email-codes', $http->lastPath());
        $this->assertSame(['email' => 'jamie@northwind.example', 'redirectUrl' => 'https://shop.example.test/sign-in'], $http->lastBody());
        $this->assertSame(202, $sent->meta()?->status);

        $tokens = $channel->auth->exchangeEmailCode('client-1', 'jamie@northwind.example', '482913');
        $this->assertSame('auth/token', $http->lastPath());
        $this->assertSame(['grant_type' => 'email_code', 'client_id' => 'client-1', 'email' => 'jamie@northwind.example', 'code' => '482913'], $http->lastBody());
        $this->assertSame('access-1', $tokens->accessToken);
        $this->assertSame('refresh-1', $tokens->refreshToken);
        $this->assertSame(3600, $tokens->expiresIn);
        $this->assertFalse($channel->hasAccessToken(), 'Token methods do not change the client.');
    }

    /**
     * @return iterable<string, array{\Closure(ChannelClient): mixed, array<string, mixed>}>
     */
    public static function grants(): iterable
    {
        yield 'passkey' => [
            fn (ChannelClient $c) => $c->auth->exchangePasskey('c', 'ch-1', ['id' => 'cred']),
            ['grant_type' => 'passkey', 'client_id' => 'c', 'challenge_id' => 'ch-1', 'credential' => '{"id":"cred"}'],
        ];
        yield 'refresh' => [
            fn (ChannelClient $c) => $c->auth->refresh('c', 'r-1'),
            ['grant_type' => 'refresh_token', 'client_id' => 'c', 'refresh_token' => 'r-1'],
        ];
        yield 'password' => [
            fn (ChannelClient $c) => $c->auth->signInWithPassword('c', 'jamie@northwind.example', 'pw'),
            ['grant_type' => 'password', 'client_id' => 'c', 'username' => 'jamie@northwind.example', 'password' => 'pw'],
        ];
        yield 'mfa' => [
            fn (ChannelClient $c) => $c->auth->exchangeMfaCode('c', 'mfa_1', 'authenticator', '123456'),
            ['grant_type' => 'mfa', 'client_id' => 'c', 'mfa_token' => 'mfa_1', 'method' => 'authenticator', 'code' => '123456'],
        ];
        yield 'authorization_code' => [
            fn (ChannelClient $c) => $c->auth->exchangeAuthorizationCode('c', 'code-1', 'https://shop.example.test/cb', 'verifier'),
            ['grant_type' => 'authorization_code', 'client_id' => 'c', 'code' => 'code-1', 'redirect_uri' => 'https://shop.example.test/cb', 'code_verifier' => 'verifier'],
        ];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('grants')]
    public function testGrants(\Closure $call, array $body): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(self::TOKENS, 200, [], 'application/json'));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $tokens = $call($channel);

        $this->assertInstanceOf(Tokens::class, $tokens);
        $this->assertSame('POST', $http->last()['method']);
        $this->assertSame('auth/token', $http->lastPath());
        $this->assertSame($body, $http->lastBody());
    }

    public function testATokenAnswerWithoutAnAccessTokenIsRefused(): void
    {
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, new MockHttpAdapter(MockHttpAdapter::json(['token_type' => 'Bearer'])));

        $this->expectException(\UnexpectedValueException::class);

        $channel->auth->refresh('c', 'r');
    }

    public function testTokensExpireAndRoundTrip(): void
    {
        $issuedAt = new \DateTimeImmutable('2026-12-12 10:00:00');
        $tokens = new Tokens('a', 'Bearer', 3600, 'r', null, $issuedAt);

        $this->assertEquals(new \DateTimeImmutable('2026-12-12 11:00:00'), $tokens->expiresAt());
        $this->assertFalse($tokens->isExpired(30, new \DateTimeImmutable('2026-12-12 10:30:00')));
        $this->assertTrue($tokens->isExpired(30, new \DateTimeImmutable('2026-12-12 10:59:45')));

        $restored = Tokens::fromArray($tokens->toArray());
        $this->assertSame('r', $restored->refreshToken);
        $this->assertEquals($tokens->expiresAt(), $restored->expiresAt());
    }

    public function testSocialSignInStartsWithTheChallenge(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(['url' => 'https://accounts.example/authorize?x=1']));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);
        $pkce = Pkce::create();

        $answer = $channel->auth->authorizeSocialProvider('google', 'client-1', 'https://shop.example.test/cb', $pkce, 'st');

        $this->assertSame('auth/social-providers/google/authorize', $http->lastPath());
        $this->assertSame([
            'client_id' => 'client-1',
            'redirect_uri' => 'https://shop.example.test/cb',
            'code_challenge' => $pkce->challenge,
            'code_challenge_method' => 'S256',
            'state' => 'st',
        ], $http->lastBody());
        $this->assertSame('https://accounts.example/authorize?x=1', $answer->url);
    }

    public function testTheHostedSignInPageTakesTheNumericChannelId(): void
    {
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, new MockHttpAdapter());

        $this->expectException(\InvalidArgumentException::class);

        $channel->auth->authorizationUrl('main-shop', 'client-1', 'https://shop.example.test/callback', Pkce::create());
    }

    /**
     * @return iterable<string, array{\Closure(ChannelClient): mixed, string, array<string, mixed>}>
     */
    public static function bodies(): iterable
    {
        yield 'mfa send' => [
            fn (ChannelClient $c) => $c->auth->sendMfaCode('client-1', 'mfa_1', 'sms'),
            'auth/mfa/send',
            ['client_id' => 'client-1', 'mfa_token' => 'mfa_1', 'method' => 'sms'],
        ];
        yield 'sign up' => [
            fn (ChannelClient $c) => $c->auth->signUp(['email' => 'jamie@northwind.example', 'password' => 'correct horse', 'firstName' => 'Jamie']),
            'auth/sign-up',
            ['email' => 'jamie@northwind.example', 'password' => 'correct horse', 'firstName' => 'Jamie'],
        ];
        yield 'resend verification' => [
            fn (ChannelClient $c) => $c->auth->resendEmailVerification('jamie@northwind.example', 'https://shop.example.test/verify'),
            'auth/email-verification',
            ['email' => 'jamie@northwind.example', 'redirectUrl' => 'https://shop.example.test/verify'],
        ];
        yield 'confirm verification' => [
            fn (ChannelClient $c) => $c->auth->confirmEmailVerification('jamie@northwind.example', '482913'),
            'auth/email-verification/confirm',
            ['email' => 'jamie@northwind.example', 'code' => '482913'],
        ];
        yield 'password reset' => [
            fn (ChannelClient $c) => $c->auth->requestPasswordReset('jamie@northwind.example', 'https://shop.example.test/reset'),
            'auth/password-reset',
            ['email' => 'jamie@northwind.example', 'redirectUrl' => 'https://shop.example.test/reset'],
        ];
        yield 'password reset confirm with uid' => [
            fn (ChannelClient $c) => $c->auth->confirmPasswordReset('tok', 'another horse', '4Lq8zP3xT'),
            'auth/password-reset/confirm',
            ['token' => 'tok', 'uid' => '4Lq8zP3xT', 'password' => 'another horse'],
        ];
        yield 'password reset confirm with email' => [
            fn (ChannelClient $c) => $c->auth->confirmPasswordReset('tok', 'another horse', email: 'jamie@northwind.example'),
            'auth/password-reset/confirm',
            ['token' => 'tok', 'email' => 'jamie@northwind.example', 'password' => 'another horse'],
        ];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('bodies')]
    public function testBodies(\Closure $call, string $path, array $body): void
    {
        $http = new MockHttpAdapter(new \Ominity\Api\HttpAdapter\HttpResponse(202, [], ''));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $call($channel);

        $this->assertSame('POST', $http->last()['method']);
        $this->assertSame($path, $http->lastPath());
        $this->assertSame($body, $http->lastBody());
    }

    public function testAPasswordResetNeedsTheUidOrTheAddress(): void
    {
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, new MockHttpAdapter());

        $this->expectException(\InvalidArgumentException::class);

        $channel->auth->confirmPasswordReset('tok', 'another horse');
    }

    public function testSignUpAnswersWhetherTheAddressNeedsVerification(): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(['emailVerification' => true], 202, [], 'application/json'));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $answer = $channel->auth->signUp(['email' => 'jamie@northwind.example']);

        $this->assertTrue($answer->emailVerification);
        $this->assertSame(202, $answer->meta()?->status);
    }
}
