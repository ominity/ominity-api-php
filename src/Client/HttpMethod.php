<?php

declare(strict_types=1);

namespace Ominity\Api\Client;

enum HttpMethod: string
{
    case Get = 'GET';
    case Post = 'POST';
    case Put = 'PUT';
    case Patch = 'PATCH';
    case Delete = 'DELETE';

    /**
     * Writes carry an `Idempotency-Key`; reads never do.
     */
    public function isWrite(): bool
    {
        return $this !== self::Get;
    }
}
