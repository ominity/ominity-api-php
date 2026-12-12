<?php

declare(strict_types=1);

namespace Ominity\Api\Channel;

/**
 * The two kinds of Channel API keys.
 */
enum KeyKind: string
{
    /**
     * `pk_…`: safe in browsers and apps; public endpoints, and user endpoints with a user's access token.
     */
    case Publishable = 'channel_public';

    /**
     * The secret channel key: servers only. Required to forward the visitor's IP address and user agent.
     */
    case Secret = 'channel';

    public static function fromKey(string $key): self
    {
        return str_starts_with($key, 'pk_') ? self::Publishable : self::Secret;
    }
}
