<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Cms;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\ReadEndpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Menus (`cms/menus`); `include=rendered` gives the item tree in the request's language.
 */
final class MenusEndpoint extends ReadEndpoint
{
    public function __construct(BaseClient $client)
    {
        parent::__construct($client, 'cms/menus', 'menus');
    }

    /**
     * The menu with exactly this identifier (`filter[identifier][eq]=`; the plain `filter[identifier]=` matches
     * part of it), or null.
     *
     * @param array<string, mixed> $query E.g. `['include' => 'rendered']`.
     * @throws ApiException
     */
    public function findByIdentifier(string $identifier, array $query = [], ?RequestOptions $options = null): ?Resource
    {
        $query['filter'] = ['identifier' => ['eq' => $identifier]] + (is_array($query['filter'] ?? null) ? $query['filter'] : []);

        return $this->list(['limit' => 1] + $query, $options)->items()[0] ?? null;
    }
}
