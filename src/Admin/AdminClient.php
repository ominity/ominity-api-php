<?php

declare(strict_types=1);

namespace Ominity\Api\Admin;

use Ominity\Api\Admin\Endpoints\Commerce\CreditNotesEndpoint;
use Ominity\Api\Admin\Endpoints\Commerce\InvoicesEndpoint;
use Ominity\Api\Admin\Endpoints\Commerce\OrdersEndpoint;
use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\HttpMethod;
use Ominity\Api\Client\ReadEndpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;
use Ominity\Api\HttpAdapter\ResponseAwareHttpAdapterInterface;
use Ominity\Api\Idempotency\IdempotencyKeyGeneratorContract;

/**
 * The Admin API (`{baseUrl}/api/admin/v1`): server-side work with an admin key and its scopes. Server use only.
 *
 * Every record type the key may read has a list and a single row ({@see records()}), and {@see graphql()} reads several
 * at once. {@see $orders}, {@see $invoices} and {@see $creditNotes} also write; more record types follow with the
 * Admin API's next phases, and {@see request()} calls any other route.
 *
 * ```php
 * $admin = new AdminClient('https://shop.example.test', $adminKey);
 * $orders = $admin->records('commerce/orders')->list(['filter' => ['status' => 'paid'], 'limit' => 50]);
 * $product = $admin->records('commerce/products')->get(42, ['include' => 'offers']);
 * $invoice = $admin->invoices->issue(1042, send: true);
 * ```
 */
final class AdminClient extends BaseClient
{
    public const API_PREFIX = '/api/admin/v1';

    /** Orders: reads, drafting, changing, confirming and cancelling. */
    public readonly OrdersEndpoint $orders;

    /** Invoices: reads, drafts, issuing, payments, crediting and the PDF. */
    public readonly InvoicesEndpoint $invoices;

    /** Credit notes: reads, drafts, issuing, sending and the PDF. */
    public readonly CreditNotesEndpoint $creditNotes;

    private ?string $key = null;

    /**
     * @param string $baseUrl The installation, e.g. `https://shop.example.test` (the client adds `/api/admin/v1`).
     * @param string|null $key An admin API key, sent as the bearer.
     * @param ResponseAwareHttpAdapterInterface|\GuzzleHttp\ClientInterface|null $httpClient
     */
    public function __construct(
        string $baseUrl,
        ?string $key = null,
        mixed $httpClient = null,
        ?IdempotencyKeyGeneratorContract $idempotencyKeyGenerator = null,
    ) {
        parent::__construct($baseUrl, $httpClient, $idempotencyKeyGenerator);

        $this->orders = new OrdersEndpoint($this);
        $this->invoices = new InvoicesEndpoint($this);
        $this->creditNotes = new CreditNotesEndpoint($this);

        if ($key !== null) {
            $this->setKey($key);
        }
    }

    public function prefix(): string
    {
        return self::API_PREFIX;
    }

    public function setKey(string $key): static
    {
        $key = trim($key);

        if ($key === '' || preg_match('/\s/', $key)) {
            throw new \InvalidArgumentException('An Admin API key is a non-empty string without spaces.');
        }

        if (str_starts_with($key, 'pk_')) {
            throw new \InvalidArgumentException('A publishable key (pk_…) is a Channel API key; the Admin API needs an admin key.');
        }

        $this->key = $key;

        return $this;
    }

    /**
     * The key itself: its kind, scopes and expiry (`GET whoami`).
     *
     * @throws ApiException
     */
    public function whoami(): Resource
    {
        return Resource::fromResponse($this->request(HttpMethod::Get, 'whoami'));
    }

    /**
     * The reads of a record type by its path (`commerce/products`, `commerce/orders`, `extensions/bookings/events`; the Admin API
     * reference lists them): `list()` with `filter`, `sort`, `include`, `search`, `page` and `limit` (at most 250), and
     * `get($id)`. The key needs the type's scope, or none for reference data.
     */
    public function records(string $path): ReadEndpoint
    {
        return new ReadEndpoint($this, trim($path, '/'));
    }

    /**
     * `POST graphql`: reads over the same record types, only those the key's scopes allow. GraphQL errors come back in
     * `errors`.
     *
     * @param array<string, mixed> $variables
     * @throws ApiException
     */
    public function graphql(string $query, array $variables = [], ?string $operationName = null, ?RequestOptions $options = null): Resource
    {
        $body = ['query' => $query];

        if ($variables !== []) {
            $body['variables'] = $variables;
        }

        if ($operationName !== null) {
            $body['operationName'] = $operationName;
        }

        return Resource::fromResponse($this->request(HttpMethod::Post, 'graphql', [], $body, $options));
    }

    protected function authenticationHeaders(): array
    {
        if ($this->key === null) {
            throw new \LogicException('Set the admin key first (setKey()).');
        }

        return ['Authorization' => 'Bearer ' . $this->key];
    }
}
