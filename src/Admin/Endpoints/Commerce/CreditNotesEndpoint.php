<?php

declare(strict_types=1);

namespace Ominity\Api\Admin\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\HttpMethod;
use Ominity\Api\Client\ReadEndpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;
use Ominity\Api\Client\Response;

/**
 * Credit notes on the Admin API (`commerce/credit-notes`): reads, drafts, issuing, sending and the PDF, with the
 * invoice scopes. Crediting an invoice's lines is {@see InvoicesEndpoint::credit()}.
 */
final class CreditNotesEndpoint extends ReadEndpoint
{
    public function __construct(BaseClient $client)
    {
        parent::__construct($client, 'commerce/credit-notes');
    }

    /**
     * A draft: the billing details, `invoiceDate`, `currencyId` and `items`.
     *
     * @param array<string, mixed> $creditNote
     * @throws ApiException
     */
    public function create(array $creditNote, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->basePath, $creditNote, $options);
    }

    /**
     * @param array<string, mixed> $creditNote
     * @throws ApiException
     */
    public function update(int|string $creditNoteId, array $creditNote, ?RequestOptions $options = null): Resource
    {
        return $this->putResource($this->path('commerce/credit-notes/%s', $creditNoteId), $creditNote, $options);
    }

    /** @throws ApiException */
    public function delete(int|string $creditNoteId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('commerce/credit-notes/%s', $creditNoteId), $options);
    }

    /** @throws ApiException */
    public function issue(int|string $creditNoteId, bool $send = false, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/credit-notes/%s/issue', $creditNoteId), ['send' => $send], $options);
    }

    /** @throws ApiException */
    public function send(int|string $creditNoteId, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/credit-notes/%s/send', $creditNoteId), [], $options);
    }

    /**
     * The PDF (`$response->body`): the current copy, or with `$original` the file as issued.
     *
     * @throws ApiException
     */
    public function pdf(int|string $creditNoteId, bool $original = false, ?string $language = null, ?RequestOptions $options = null): Response
    {
        return $this->client->request(
            HttpMethod::Get,
            $this->path('commerce/credit-notes/%s/pdf', $creditNoteId),
            array_filter(['rendition' => $original ? 'original' : null, 'lang' => $language]),
            options: $options,
            accept: 'application/pdf',
        );
    }
}
