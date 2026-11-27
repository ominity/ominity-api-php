<?php

namespace Ominity\Api\Resources;

class ApiKey extends BaseResource
{
    public const KIND_CHANNEL = 'channel';

    public const KIND_ADMIN = 'admin';

    /**
     * Always 'api_key'
     *
     * @var string
     */
    public $resource;

    /**
     * Id of the API key.
     *
     * @var int
     */
    public $id;

    /**
     * `channel`: the Channel API of its channel. `admin`: the Admin API, limited to its scopes.
     *
     * @var string
     */
    public $kind;

    /**
     * Description given to the key when it was created.
     *
     * @var string|null
     */
    public $description;

    /**
     * The channel of a channel key; null for an admin key.
     *
     * @var int|null
     */
    public $channelId;

    /**
     * The admin permission keys an admin key may use (`*` and `commerce.*` wildcards); empty for a channel key.
     *
     * @var string[]
     */
    public $scopes = [];

    /**
     * @var string|null
     */
    public $lastUsedAt;

    /**
     * @var string
     */
    public $updatedAt;

    /**
     * @var string
     */
    public $createdAt;

    /**
     * @var \stdClass
     */
    public $_links;

    /**
     * @return bool
     */
    public function isChannelKey()
    {
        return $this->kind === self::KIND_CHANNEL;
    }

    /**
     * @return bool
     */
    public function isAdminKey()
    {
        return $this->kind === self::KIND_ADMIN;
    }

    /**
     * Whether the key holds the scope, directly or through a wildcard (`*`, `commerce.*`). The API decides; this
     * only lets you check before calling.
     *
     * @param string $scope An admin permission key, e.g. `commerce.orders.view`.
     * @return bool
     */
    public function hasScope($scope)
    {
        foreach ((array) $this->scopes as $granted) {
            if ($granted === '*' || $granted === $scope) {
                return true;
            }

            if (substr($granted, -2) === '.*' && strpos($scope, substr($granted, 0, -1)) === 0) {
                return true;
            }
        }

        return false;
    }
}
