<?php

declare(strict_types=1);

namespace Ominity\Api\Client;

/**
 * One page of a list. Lists are page-based: 25 per page by default, at most 100 (`limit`).
 *
 * Iterate the page itself for its items, or {@see iterate()} for every item of this page and the pages after it,
 * fetched lazily one page at a time:
 *
 * ```php
 * foreach ($channel->commerce->products->list(['limit' => 100])->iterate() as $product) { ... }
 * ```
 *
 * The next page is requested with the same path and query and `page + 1`, not by following `_links.next`, so it
 * always goes to the configured base URL.
 *
 * @implements \IteratorAggregate<int, Resource>
 */
final class Page implements \IteratorAggregate, \Countable
{
    public const DEFAULT_LIMIT = 25;

    public const MAX_LIMIT = 100;

    /**
     * @param list<Resource> $items
     * @param \Closure(int): Page $fetchPage Fetches another page of the same list.
     * @param array<string, mixed> $links
     */
    public function __construct(
        private readonly array $items,
        private readonly int $total,
        private readonly int $page,
        private readonly int $limit,
        private readonly array $links,
        private readonly ?ResponseMetadata $meta,
        private readonly \Closure $fetchPage,
    ) {
    }

    /**
     * @param \Closure(int): Page $fetchPage
     */
    public static function fromResponse(Response $response, int $page, int $limit, ?string $resourceKey, \Closure $fetchPage): self
    {
        $data = $response->data ?? [];
        $rows = self::rows($data, $resourceKey);
        $items = [];

        foreach ($rows as $row) {
            $items[] = new Resource(is_array($row) ? $row : ['value' => $row]);
        }

        $total = isset($data['count']) && is_numeric($data['count']) ? (int) $data['count'] : count($items);
        $links = isset($data['_links']) && is_array($data['_links']) ? $data['_links'] : [];

        return new self($items, $total, $page, $limit, $links, $response->meta, $fetchPage);
    }

    /**
     * @return list<Resource>
     */
    public function items(): array
    {
        return $this->items;
    }

    /**
     * The number of items in the whole list (`count` of the answer).
     */
    public function total(): int
    {
        return $this->total;
    }

    public function page(): int
    {
        return $this->page;
    }

    public function limit(): int
    {
        return $this->limit;
    }

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / max(1, $this->limit)));
    }

    public function hasNext(): bool
    {
        if (array_key_exists('next', $this->links)) {
            return $this->links['next'] !== null;
        }

        return $this->page * $this->limit < $this->total;
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function next(): ?self
    {
        return $this->hasNext() ? ($this->fetchPage)($this->page + 1) : null;
    }

    public function previous(): ?self
    {
        return $this->hasPrevious() ? ($this->fetchPage)($this->page - 1) : null;
    }

    /**
     * Every item from this page on, fetching the next pages only when the loop reaches them.
     *
     * @return \Generator<int, Resource>
     */
    public function iterate(): \Generator
    {
        $page = $this;

        while ($page !== null) {
            foreach ($page->items as $item) {
                yield $item;
            }

            $page = $page->next();
        }
    }

    public function meta(): ?ResponseMetadata
    {
        return $this->meta;
    }

    /**
     * @return array<string, mixed>
     */
    public function links(): array
    {
        return $this->links;
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function count(): int
    {
        return count($this->items);
    }

    /**
     * @return \ArrayIterator<int, Resource>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    private static function rows(array $data, ?string $resourceKey): array
    {
        $embedded = $data['_embedded'] ?? null;

        if (is_array($embedded)) {
            if ($resourceKey !== null && isset($embedded[$resourceKey]) && is_array($embedded[$resourceKey])) {
                return $embedded[$resourceKey];
            }

            foreach ($embedded as $value) {
                if (is_array($value) && array_is_list($value)) {
                    return $value;
                }
            }

            return [];
        }

        if (isset($data['data']) && is_array($data['data']) && array_is_list($data['data'])) {
            return $data['data'];
        }

        return array_is_list($data) ? $data : [];
    }
}
