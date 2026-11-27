<?php

namespace Ominity\Api\Endpoints\Commerce;

use Ominity\Api\Endpoints\CollectionEndpointAbstract;
use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\Resources\Commerce\Invoice;
use Ominity\Api\Resources\Commerce\InvoiceCollection;
use Ominity\Api\Resources\LazyCollection;

class InvoiceEndpoint extends CollectionEndpointAbstract
{
    protected $resourcePath = "commerce/invoices";

    /**
     * Get the object that is used by this API. Every API uses one type of object.
     *
     * @return \Ominity\Api\Resources\BaseResource
     */
    protected function getResourceObject()
    {
        return new Invoice($this->client);
    }

    /**
     * Get the collection object that is used by this API. Every API uses one type of collection object.
     *
     * @param int $count
     * @param \stdClass $_links
     *
     * @return \Ominity\Api\Resources\BaseCollection
     */
    protected function getResourceCollectionObject($count, $_links)
    {
        return new InvoiceCollection($this->client, $count, $_links);
    }

    /**
     * Create a draft invoice.
     *
     * Totals and VAT are calculated from the lines. Pass `issue => true` to issue it right away
     * (it gets its number), and `send => true` to also send it to the customer.
     *
     * Needs an admin API key with the `commerce.invoices.view` and `commerce.invoices.edit` scopes
     * (`commerce.invoices.issue` / `commerce.invoices.send` for those flags).
     *
     * @param array $data customerId, currency, invoicedAt, dueAt, email, companyName, companyVat, taxExempt,
     *                    billingAddress (firstName, lastName, street, number, additional, postalCode, city,
     *                    region, country), notes, lines (title, description, quantity, unitAmount, taxGroupId),
     *                    issue, send.
     * @param array $filters
     *
     * @return Invoice
     * @throws ApiException
     */
    public function create(array $data, array $filters = [])
    {
        return $this->rest_create($data, $filters);
    }

    /**
     * Change a draft invoice.
     *
     * Fields left out keep their value; `lines`, when given, replaces the invoice's lines (a line
     * with the `id` of an existing line keeps it). An issued invoice cannot be changed (422).
     * `issue` and `send` work as on create().
     *
     * Needs an admin API key with the `commerce.invoices.view` and `commerce.invoices.edit` scopes.
     *
     * @param int $invoiceId
     * @param array $data
     *
     * @return Invoice
     * @throws ApiException
     */
    public function update($invoiceId, array $data)
    {
        return $this->rest_update($invoiceId, $data);
    }

    /**
     * Retrieve an invoice from the API.
     *
     * Will throw a ApiException if the page id is invalid or the resource cannot be found.
     *
     * @param string $invoiceId
     * @param array $parameters
     *
     * @return Invoice
     * @throws ApiException
     */
    public function get($invoiceId, array $parameters = [])
    {
        return $this->rest_read($invoiceId, $parameters);
    }

    /**
     * Retrieve an invoice PDF from the API.
     *
     * Will throw a ApiException if the page id is invalid or the resource cannot be found.
     *
     * @param string $invoiceId
     * @param array $parameters
     *
     * @return string
     * @throws ApiException
     */
    public function pdf($invoiceId, array $parameters = [])
    {
        return $this->rest_download($invoiceId, $parameters, "application/pdf");
    }

    /**
     * Retrieves a collection of invoices from the API.
     *
     * @param string $page The page number to request
     * @param int $limit
     * @param array $parameters
     *
     * @return InvoiceCollection
     * @throws ApiException
     */
    public function page($page = null, $limit = null, array $parameters = [])
    {
        return $this->rest_list($page, $limit, $parameters);
    }

    /**
     * This is a wrapper method for page
     *
     * @param array $parameters
     *
     * @return InvoiceCollection
     * @throws ApiException
     */
    public function all(array $parameters = [])
    {
        return $this->page(null, null, $parameters);
    }

    /**
     * Create an iterator for iterating over pages retrieved from the API.
     *
     * @param string $page The page number to request
     * @param int $limit
     * @param array $parameters
     * @param bool $iterateBackwards Set to true for reverse order iteration (default is false).
     *
     * @return LazyCollection
     */
    public function iterator(?string $page = null, ?int $limit = null, array $parameters = [], bool $iterateBackwards = false): LazyCollection
    {
        return $this->rest_iterator($page, $limit, $parameters, $iterateBackwards);
    }
}