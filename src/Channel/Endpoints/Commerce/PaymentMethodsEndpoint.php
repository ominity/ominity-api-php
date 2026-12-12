<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;

/**
 * The channel's payment methods (`commerce/payment-methods`).
 */
final class PaymentMethodsEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function list(array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage('commerce/payment-methods', $query, 'payment_methods', $options);
    }

    /**
     * The enabled issuers of an active method of the channel (banks, gift cards): `issuers`, paginated.
     *
     * @param array<string, mixed> $query E.g. `page`, `limit`.
     * @throws ApiException
     */
    public function issuers(int $paymentMethodId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/payment-methods/%s/issuers', $paymentMethodId), $query, 'issuers', $options);
    }
}
