<?php

declare(strict_types=1);

namespace Ominity\Api\Client;

use Ominity\Api\Exceptions\UnrecognizedClientException;
use Ominity\Api\HttpAdapter\Guzzle6And7HttpAdapter;
use Ominity\Api\HttpAdapter\HttpAdapterPicker;
use Ominity\Api\HttpAdapter\ResponseAwareHttpAdapterInterface;
use Ominity\Api\Idempotency\DefaultIdempotencyKeyGenerator;
use Ominity\Api\Idempotency\IdempotencyKeyGeneratorContract;

/**
 * What the Channel and Admin clients share: the base URL, the HTTP adapter, headers, idempotency and errors.
 *
 * The base URL is the installation (`https://shop.example.test`); each client adds its own prefix
 * (`/api/channel/v1`, `/api/admin/v1`).
 */
abstract class BaseClient
{
    /**
     * Version of this library.
     */
    public const CLIENT_VERSION = '2.0.0';

    private readonly string $baseUrl;

    private readonly ResponseAwareHttpAdapterInterface $http;

    private IdempotencyKeyGeneratorContract $idempotencyKeyGenerator;

    /**
     * @var list<string>
     */
    private array $versionStrings = [];

    private ?string $language = null;

    /**
     * @param string $baseUrl The installation, e.g. `https://shop.example.test`.
     * @param ResponseAwareHttpAdapterInterface|\GuzzleHttp\ClientInterface|null $httpClient Guzzle when installed,
     *        else cURL, when null.
     *
     * @throws UnrecognizedClientException
     */
    public function __construct(
        string $baseUrl,
        mixed $httpClient = null,
        ?IdempotencyKeyGeneratorContract $idempotencyKeyGenerator = null,
    ) {
        $baseUrl = rtrim(trim($baseUrl), '/');

        if (! preg_match('#^https?://[^/\s]+#i', $baseUrl)) {
            throw new \InvalidArgumentException("The base URL must be an http(s) URL of the installation, e.g. https://shop.example.test; got '{$baseUrl}'.");
        }

        $this->baseUrl = $baseUrl;
        $this->http = self::pickAdapter($httpClient);
        $this->idempotencyKeyGenerator = $idempotencyKeyGenerator ?? new DefaultIdempotencyKeyGenerator(32);

        $this->addVersionString('Ominity/' . self::CLIENT_VERSION);
        $this->addVersionString('PHP/' . PHP_VERSION);

        $adapterVersion = $this->http->versionString();
        if (is_string($adapterVersion) && $adapterVersion !== '') {
            $this->addVersionString($adapterVersion);
        }
    }

    /**
     * The path prefix of this API, e.g. `/api/channel/v1`.
     */
    abstract public function prefix(): string;

    /**
     * The credentials of the next request.
     *
     * @return array<string, string>
     */
    abstract protected function authenticationHeaders(): array;

    /**
     * Context headers of the next request.
     *
     * @return array<string, string>
     */
    protected function contextHeaders(): array
    {
        return $this->language !== null ? ['Accept-Language' => $this->language] : [];
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * The base URL with this API's prefix, e.g. `https://shop.example.test/api/channel/v1`.
     */
    public function apiUrl(): string
    {
        return $this->baseUrl . $this->prefix();
    }

    /**
     * The language of answers (`Accept-Language`), e.g. `nl` or `nl-BE`; null for the channel's default.
     */
    public function setLanguage(?string $language): static
    {
        $this->language = self::clean($language);

        return $this;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    /**
     * Adds a part to the User-Agent, e.g. "MyShop/1.2".
     */
    public function addVersionString(string $versionString): static
    {
        $this->versionStrings[] = str_replace([' ', "\t", "\n", "\r"], '-', $versionString);

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getVersionStrings(): array
    {
        return $this->versionStrings;
    }

    public function setIdempotencyKeyGenerator(IdempotencyKeyGeneratorContract $generator): static
    {
        $this->idempotencyKeyGenerator = $generator;

        return $this;
    }

    public function httpAdapter(): ResponseAwareHttpAdapterInterface
    {
        return $this->http;
    }

    /**
     * Send a request to a path of this API, e.g. `request('GET', 'commerce/products', ['limit' => 10])`.
     *
     * The extension point for endpoints this library doesn't cover yet: module routes (`{alias}/…`) and new
     * platform routes. Writes (POST, PUT, PATCH, DELETE) get an `Idempotency-Key`.
     *
     * @param array<string, mixed> $query Nested arrays become `filter[slug]=…`; lists become comma-separated values.
     * @param array<mixed>|null $body Sent as JSON.
     *
     * @throws ApiException
     */
    public function request(
        HttpMethod|string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        ?RequestOptions $options = null,
        string $accept = 'application/hal+json, application/json;q=0.9',
    ): Response {
        $method = $method instanceof HttpMethod ? $method : HttpMethod::from(strtoupper($method));
        $url = $this->url($path, $query);

        $headers = [
            'Accept' => $accept,
            'User-Agent' => implode(' ', $this->versionStrings),
        ];

        $httpBody = null;
        if ($body !== null) {
            $httpBody = $body === [] ? '{}' : json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
            $headers['Content-Type'] = 'application/json';
        }

        $headers = array_merge($headers, $this->authenticationHeaders(), $this->contextHeaders());

        if ($method->isWrite()) {
            $headers['Idempotency-Key'] = $options->idempotencyKey ?? (string) $this->idempotencyKeyGenerator->generate();
        }

        if ($options?->ifMatch !== null) {
            $headers['If-Match'] = $options->ifMatch;
        }

        foreach ($options->headers ?? [] as $name => $value) {
            $headers[$name] = $value;
        }

        $response = Response::fromHttpResponse($this->http->sendRequest($method->value, $url, $headers, $httpBody));

        if ($response->status >= 400) {
            throw $this->createException($response, $method->value, $url);
        }

        return $response;
    }

    /**
     * The full URL of a path of this API.
     *
     * @param array<string, mixed> $query
     */
    public function url(string $path, array $query = []): string
    {
        $url = $this->apiUrl() . '/' . ltrim($path, '/');
        $queryString = self::buildQuery($query);

        if ($queryString === '') {
            return $url;
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . $queryString;
    }

    /**
     * Builds a query string: nulls are left out, booleans are `true`/`false`, lists of scalars are joined with
     * commas (`include=offers,category`) and maps are nested (`filter[slug]=shirt`).
     *
     * @param array<mixed> $query
     */
    public static function buildQuery(array $query): string
    {
        return http_build_query(self::normalizeQuery($query), '', '&', PHP_QUERY_RFC3986);
    }

    protected function createException(Response $response, string $method, string $url): ApiException
    {
        return ApiException::fromResponse($response, $method, $url);
    }

    protected static function clean(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (preg_match('/[\r\n\0]/', $value)) {
            throw new \InvalidArgumentException('Header values must not contain line breaks.');
        }

        return $value;
    }

    /**
     * @param array<mixed> $query
     * @return array<mixed>
     */
    private static function normalizeQuery(array $query): array
    {
        $normalized = [];

        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }

            if (is_bool($value)) {
                $normalized[$key] = $value ? 'true' : 'false';
            } elseif ($value instanceof \BackedEnum) {
                $normalized[$key] = $value->value;
            } elseif (is_array($value)) {
                $scalars = array_filter($value, fn (mixed $item): bool => is_scalar($item));

                if (array_is_list($value) && count($scalars) === count($value)) {
                    $normalized[$key] = implode(',', array_map(
                        fn (mixed $item): string => is_bool($item) ? ($item ? 'true' : 'false') : (string) $item,
                        $value,
                    ));
                } else {
                    $normalized[$key] = self::normalizeQuery($value);
                }
            } else {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    /**
     * @throws UnrecognizedClientException
     */
    private static function pickAdapter(mixed $httpClient): ResponseAwareHttpAdapterInterface
    {
        if ($httpClient instanceof ResponseAwareHttpAdapterInterface) {
            return $httpClient;
        }

        if ($httpClient instanceof \GuzzleHttp\ClientInterface) {
            return new Guzzle6And7HttpAdapter($httpClient);
        }

        if ($httpClient === null) {
            $adapter = (new HttpAdapterPicker())->pickHttpAdapter(null);

            if ($adapter instanceof ResponseAwareHttpAdapterInterface) {
                return $adapter;
            }
        }

        throw new UnrecognizedClientException(
            'The HTTP client was not recognized: pass a Guzzle client or an adapter implementing '
            . ResponseAwareHttpAdapterInterface::class . '.'
        );
    }
}
