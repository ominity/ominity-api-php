<?php

declare(strict_types=1);

namespace Ominity\Api\Channel;

use Ominity\Api\Channel\Auth\AuthEndpoint;
use Ominity\Api\Channel\Auth\MfaRequiredException;
use Ominity\Api\Channel\Endpoints\Account\AccountEndpoint;
use Ominity\Api\Channel\Endpoints\ChannelEndpoint;
use Ominity\Api\Channel\Endpoints\Cms\CmsEndpoints;
use Ominity\Api\Channel\Endpoints\Commerce\CommerceEndpoints;
use Ominity\Api\Channel\Endpoints\GraphQLEndpoint;
use Ominity\Api\Channel\Endpoints\Modules\AffiliatesEndpoint;
use Ominity\Api\Channel\Endpoints\Modules\BlogEndpoints;
use Ominity\Api\Channel\Endpoints\Modules\BookingsEndpoints;
use Ominity\Api\Channel\Endpoints\Modules\FormsEndpoint;
use Ominity\Api\Channel\Endpoints\Modules\KnowledgebaseEndpoints;
use Ominity\Api\Channel\Endpoints\Modules\ModuleEndpoint;
use Ominity\Api\Channel\Endpoints\Modules\PartnersEndpoint;
use Ominity\Api\Channel\Endpoints\Modules\SubscriptionsEndpoint;
use Ominity\Api\Channel\Endpoints\TrackingEndpoint;
use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\HttpMethod;
use Ominity\Api\Client\Resource;
use Ominity\Api\Client\Response;
use Ominity\Api\HttpAdapter\ResponseAwareHttpAdapterInterface;
use Ominity\Api\Idempotency\IdempotencyKeyGeneratorContract;

/**
 * The Channel API (`{baseUrl}/api/channel/v1`): what storefronts, apps and servers of one sales channel use.
 *
 * ```php
 * $channel = new ChannelClient('https://shop.example.test', 'pk_…');
 * $products = $channel->commerce->products->list(['limit' => 12]);
 * ```
 *
 * Credentials: the channel's key (publishable `pk_…` or secret) goes in `Ominity-Key`; a signed-in user's access
 * token goes in `Authorization: Bearer`, both at once.
 *
 * A client holds the context of one requester (customer, cart token, currency, visitor). In a long-lived process,
 * make one client per request or job, or `clone` a configured one and set the context on the copy.
 */
final class ChannelClient extends BaseClient
{
    public const API_PREFIX = '/api/channel/v1';

    public AuthEndpoint $auth;

    public AccountEndpoint $account;

    public ChannelEndpoint $channel;

    public CommerceEndpoints $commerce;

    public CmsEndpoints $cms;

    public TrackingEndpoint $tracking;

    public GraphQLEndpoint $graphql;

    public BlogEndpoints $blog;

    public KnowledgebaseEndpoints $knowledgebase;

    public BookingsEndpoints $bookings;

    public FormsEndpoint $forms;

    public SubscriptionsEndpoint $subscriptions;

    public AffiliatesEndpoint $affiliates;

    public PartnersEndpoint $partners;

    private ?string $key = null;

    private ?KeyKind $keyKind = null;

    /**
     * @var string|\Closure(): ?string|null
     */
    private string|\Closure|null $accessToken = null;

    private ?string $currency = null;

    private ?string $customer = null;

    private ?string $cartToken = null;

    private ?string $previewToken = null;

    private ?string $visitorIp = null;

    private ?string $visitorAgent = null;

    private ?string $visitorId = null;

    /**
     * @param string $baseUrl The installation, e.g. `https://shop.example.test` (the client adds `/api/channel/v1`).
     * @param string|null $key A publishable (`pk_…`) or secret channel key.
     * @param string|callable(): ?string|null $accessToken A user's access token, or a function that returns the current
     *        one (to refresh it when it expires).
     * @param ResponseAwareHttpAdapterInterface|\GuzzleHttp\ClientInterface|null $httpClient
     */
    public function __construct(
        string $baseUrl,
        ?string $key = null,
        string|callable|null $accessToken = null,
        mixed $httpClient = null,
        ?IdempotencyKeyGeneratorContract $idempotencyKeyGenerator = null,
    ) {
        parent::__construct($baseUrl, $httpClient, $idempotencyKeyGenerator);

        if ($key !== null) {
            $this->setKey($key);
        }

        $this->setAccessToken($accessToken);
        $this->initializeEndpoints();
    }

    public function __clone()
    {
        $this->initializeEndpoints();
    }

    public function prefix(): string
    {
        return self::API_PREFIX;
    }

    /**
     * The channel's publishable (`pk_…`) or secret key, sent as `Ominity-Key`.
     */
    public function setKey(string $key): static
    {
        $key = trim($key);

        if ($key === '' || preg_match('/\s/', $key)) {
            throw new \InvalidArgumentException('A Channel API key is a non-empty string without spaces.');
        }

        $this->key = $key;
        $this->keyKind = KeyKind::fromKey($key);

        if ($this->keyKind === KeyKind::Publishable && ($this->visitorIp !== null || $this->visitorAgent !== null)) {
            $this->visitorIp = null;
            $this->visitorAgent = null;
        }

        return $this;
    }

    public function keyKind(): ?KeyKind
    {
        return $this->keyKind;
    }

    public function hasSecretKey(): bool
    {
        return $this->keyKind === KeyKind::Secret;
    }

    /**
     * The signed-in user's access token (`Authorization: Bearer`), or a function returning the current one; null
     * signs out of this client.
     *
     * @param string|callable(): ?string|null $accessToken
     */
    public function setAccessToken(string|callable|null $accessToken): static
    {
        if (is_string($accessToken)) {
            $accessToken = self::clean($accessToken);
        } elseif ($accessToken !== null) {
            $accessToken = \Closure::fromCallable($accessToken);
        }

        $this->accessToken = $accessToken;

        return $this;
    }

    public function hasAccessToken(): bool
    {
        return $this->accessToken !== null;
    }

    /**
     * The currency of prices and new carts (`Ominity-Currency`), one the channel offers, e.g. `EUR`.
     */
    public function setCurrency(?string $currency): static
    {
        $currency = self::clean($currency);
        $this->currency = $currency === null ? null : strtoupper($currency);

        return $this;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    /**
     * The customer the signed-in user acts for (`Ominity-Customer`), one of `$channel->account->customers()`.
     */
    public function setCustomer(int|string|null $customerId): static
    {
        $this->customer = $customerId === null ? null : self::clean((string) $customerId);

        return $this;
    }

    public function getCustomer(): ?string
    {
        return $this->customer;
    }

    /**
     * The token of the visitor's cart (`Ominity-Cart-Token`, `ct_…`). Kept automatically from
     * `$channel->commerce->carts->create()`; store it with the cart id and set it again on later requests.
     */
    public function setCartToken(?string $cartToken): static
    {
        $this->cartToken = self::clean($cartToken);

        return $this;
    }

    public function getCartToken(): ?string
    {
        return $this->cartToken;
    }

    /**
     * A preview token (`Ominity-Preview`, `prv_…`) from a preview link: content reads show drafts for it.
     */
    public function setPreview(?string $previewToken): static
    {
        $this->previewToken = self::clean($previewToken);

        return $this;
    }

    public function getPreview(): ?string
    {
        return $this->previewToken;
    }

    /**
     * The visitor's IP address and user agent (`Ominity-Visitor-IP`, `Ominity-Visitor-Agent`), for a server calling
     * on a visitor's behalf: rate limits, captcha checks and sign-in records use them. Secret key only.
     */
    public function setVisitor(?string $ipAddress, ?string $userAgent = null): static
    {
        if (($ipAddress !== null || $userAgent !== null) && $this->keyKind === KeyKind::Publishable) {
            throw new \LogicException('Only a secret channel key may forward the visitor\'s IP address and user agent.');
        }

        $ipAddress = self::clean($ipAddress);

        if ($ipAddress !== null && filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
            throw new \InvalidArgumentException("'{$ipAddress}' is not an IP address.");
        }

        $this->visitorIp = $ipAddress;
        $this->visitorAgent = $userAgent === null ? null : self::clean(substr($userAgent, 0, 512));

        return $this;
    }

    /**
     * The visitor id for tracking (`Ominity-Visitor`).
     */
    public function setVisitorId(?string $visitorId): static
    {
        $this->visitorId = self::clean($visitorId);

        return $this;
    }

    /**
     * What the key is: kind, channel, expiry (`GET whoami`).
     *
     * @throws ApiException
     */
    public function whoami(): Resource
    {
        return Resource::fromResponse($this->request(HttpMethod::Get, 'whoami'));
    }

    /**
     * The routes of a module under its alias, for modules this library has no endpoint class for.
     */
    public function module(string $alias): ModuleEndpoint
    {
        return new ModuleEndpoint($this, $alias);
    }

    protected function authenticationHeaders(): array
    {
        if ($this->key === null) {
            throw new \LogicException('Set the channel\'s publishable or secret key first (setKey()).');
        }

        $headers = ['Ominity-Key' => $this->key];

        $accessToken = $this->accessToken instanceof \Closure ? ($this->accessToken)() : $this->accessToken;

        if (is_string($accessToken) && trim($accessToken) !== '') {
            $headers['Authorization'] = 'Bearer ' . self::clean($accessToken);
        }

        return $headers;
    }

    protected function contextHeaders(): array
    {
        $headers = parent::contextHeaders() + array_filter([
            'Ominity-Currency' => $this->currency,
            'Ominity-Customer' => $this->customer,
            'Ominity-Cart-Token' => $this->cartToken,
            'Ominity-Preview' => $this->previewToken,
            'Ominity-Visitor' => $this->visitorId,
        ], fn (?string $value): bool => $value !== null);

        if ($this->keyKind === KeyKind::Secret) {
            $headers += array_filter([
                'Ominity-Visitor-IP' => $this->visitorIp,
                'Ominity-Visitor-Agent' => $this->visitorAgent,
            ], fn (?string $value): bool => $value !== null);
        }

        return $headers;
    }

    protected function createException(Response $response, string $method, string $url): ApiException
    {
        $exception = parent::createException($response, $method, $url);

        return MfaRequiredException::matches($exception) ? MfaRequiredException::fromApiException($exception) : $exception;
    }

    private function initializeEndpoints(): void
    {
        $this->auth = new AuthEndpoint($this);
        $this->account = new AccountEndpoint($this);
        $this->channel = new ChannelEndpoint($this);
        $this->commerce = new CommerceEndpoints($this);
        $this->cms = new CmsEndpoints($this);
        $this->tracking = new TrackingEndpoint($this);
        $this->graphql = new GraphQLEndpoint($this);
        $this->blog = new BlogEndpoints($this);
        $this->knowledgebase = new KnowledgebaseEndpoints($this);
        $this->bookings = new BookingsEndpoints($this);
        $this->forms = new FormsEndpoint($this);
        $this->subscriptions = new SubscriptionsEndpoint($this);
        $this->affiliates = new AffiliatesEndpoint($this);
        $this->partners = new PartnersEndpoint($this);
    }
}
