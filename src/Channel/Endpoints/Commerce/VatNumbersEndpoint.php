<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * VAT number validation (`commerce/vat-numbers/{number}`): valid, name, address, exempt. Public, cached and
 * rate-limited. Route contract §10.5 of channel-api-clients.md.
 */
final class VatNumbersEndpoint extends Endpoint
{
    /**
     * @param string $vatNumber With its country prefix, e.g. `BE0123456749`.
     * @throws ApiException
     */
    public function validate(string $vatNumber, ?RequestOptions $options = null): Resource
    {
        $vatNumber = strtoupper((string) preg_replace('/[\s.\-]/', '', $vatNumber));

        return $this->getResource($this->path('commerce/vat-numbers/%s', $vatNumber), [], $options);
    }
}
