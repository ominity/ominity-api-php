<?php

declare(strict_types=1);

namespace Ominity\Api\Client;

/**
 * A resource of the API as it was answered: its fields, `_links`, `_embedded` resources and the response metadata.
 *
 * Fields read as properties or array keys (`$product->name`, `$product['name']`) or by dot path
 * (`$order->get('amount.total.value')`). A resource is immutable.
 *
 * The 2.0 clients return generic resources on purpose: the Channel API shows each resource through its
 * `channelFields()` projection, which grows with the platform, so every field the API sends is available here without
 * a client release. Field names are those of the API (camelCase).
 *
 * @implements \ArrayAccess<string, mixed>
 * @implements \IteratorAggregate<string, mixed>
 */
class Resource implements \ArrayAccess, \IteratorAggregate, \JsonSerializable
{
    /**
     * @param array<string, mixed> $attributes
     */
    final public function __construct(
        protected readonly array $attributes,
        protected readonly ?ResponseMetadata $meta = null,
    ) {
    }

    public static function fromResponse(Response $response): static
    {
        $data = $response->data ?? [];

        return new static(array_is_list($data) && $data !== [] ? ['items' => $data] : $data, $response->meta);
    }

    public function __get(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }

    public function __isset(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    /**
     * Read a field by dot path: `get('amount.total.value')`.
     */
    public function get(string $path, mixed $default = null): mixed
    {
        if (array_key_exists($path, $this->attributes)) {
            return $this->attributes[$path];
        }

        $value = $this->attributes;
        foreach (explode('.', $path) as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public function has(string $path): bool
    {
        $missing = new \stdClass();

        return $this->get($path, $missing) !== $missing;
    }

    public function id(): int|string|null
    {
        $id = $this->attributes['id'] ?? null;

        return is_int($id) || is_string($id) ? $id : null;
    }

    /**
     * The `href` of a link, e.g. `link('checkout')` for a payment's checkout page.
     */
    public function link(string $relation): ?string
    {
        $links = $this->links();
        $link = $links[$relation] ?? null;

        if (is_array($link) && isset($link['href']) && is_string($link['href'])) {
            return $link['href'];
        }

        return is_string($link) ? $link : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function links(): array
    {
        $links = $this->attributes['_links'] ?? [];

        return is_array($links) ? $links : [];
    }

    /**
     * An embedded resource (`_embedded.customer`) or list of resources (`_embedded.lines`); null when absent.
     *
     * @return Resource|list<Resource>|null
     */
    public function embedded(string $key): Resource|array|null
    {
        $embedded = $this->attributes['_embedded'][$key] ?? null;

        if (! is_array($embedded)) {
            return null;
        }

        if (array_is_list($embedded)) {
            return array_values(array_map(
                fn (mixed $item): Resource => new Resource(is_array($item) ? $item : ['value' => $item]),
                $embedded,
            ));
        }

        return new Resource($embedded);
    }

    /**
     * The requester context the API answered in (`_context`): channel, language, currency, signed in, customer.
     *
     * @return array<string, mixed>|null
     */
    public function context(): ?array
    {
        $context = $this->attributes['_context'] ?? null;

        return is_array($context) ? $context : $this->meta?->context;
    }

    /**
     * Status, execution id, rate limits and more of the response this resource came from; null for embedded resources.
     */
    public function meta(): ?ResponseMetadata
    {
        return $this->meta;
    }

    /**
     * The execution that handled the write that answered this resource (`X-Execution-Id`).
     */
    public function executionId(): ?string
    {
        return $this->meta?->executionId;
    }

    /**
     * The `ETag` of the response, for `RequestOptions::ifMatch()` where the API offers it.
     */
    public function etag(): ?string
    {
        return $this->meta?->etag;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->attributes;
    }

    public function isEmpty(): bool
    {
        return $this->attributes === [];
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->attributes[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->attributes[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new \LogicException('A resource is immutable.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new \LogicException('A resource is immutable.');
    }

    /**
     * @return \ArrayIterator<string, mixed>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->attributes);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->attributes;
    }
}
