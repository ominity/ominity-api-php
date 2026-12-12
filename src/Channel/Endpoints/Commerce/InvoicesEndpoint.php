<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\HttpMethod;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;
use Ominity\Api\Client\Response;

/**
 * Issued invoices of the signed-in user's customers (`commerce/invoices/{invoice}`). List them with
 * `$channel->commerce->customers->invoices($customerId)`.
 */
final class InvoicesEndpoint extends Endpoint
{
    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function get(int|string $invoiceId, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/invoices/%s', $invoiceId), $query, $options);
    }

    /**
     * The invoice as a PDF: the bytes are `$response->body`.
     *
     * @throws ApiException
     */
    public function pdf(int|string $invoiceId, ?RequestOptions $options = null): Response
    {
        return $this->client->request(
            HttpMethod::Get,
            $this->path('commerce/invoices/%s/pdf', $invoiceId),
            options: $options,
            accept: 'application/pdf',
        );
    }
}
