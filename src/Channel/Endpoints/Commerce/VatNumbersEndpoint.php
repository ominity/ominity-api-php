<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * VAT number checks (`commerce/vat-numbers/{number}`): `vatNumber`, `countryCode`, `isValid`, `isTaxExempt` (as
 * checkout decides) and `validatedAt`. Public, checked with VIES and remembered for a while; 60 checks per hour per
 * visitor. A number that is not a VAT number answers 422 (`vat_number.invalid_format`).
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
