<?php

declare(strict_types=1);

namespace Ominity\Api\Client;

/**
 * No response was received: DNS, connect, TLS or a timeout. `status` is 0.
 *
 * A write may or may not have reached the API; retry it with the same `Idempotency-Key`
 * ({@see RequestOptions::idempotent()}) so it is applied once.
 */
class ConnectionException extends ApiException
{
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, previous: $previous);
    }
}
