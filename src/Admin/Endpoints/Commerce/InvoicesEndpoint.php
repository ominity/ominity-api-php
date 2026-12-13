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
 * Invoices on the Admin API (`commerce/invoices`): reads, drafts, issuing, payments, crediting and the PDF. Each write
 * answers with the invoice as its read shows it (crediting with the credit note); `executionId()` names the
 * execution, and a refusal is an `ApiException` with the action's code (`invoice.not_draft`, ...). Pass
 * `RequestOptions::ifMatch($invoice->etag())` to refuse a change to an invoice that changed since it was read.
 */
final class InvoicesEndpoint extends ReadEndpoint
{
    public function __construct(BaseClient $client)
    {
        parent::__construct($client, 'commerce/invoices');
    }

    /**
     * A draft: the billing details (`firstName`, `addressStreet`, `addressCountryId`, ...), `currencyId` and `items`
     * (`title`, `quantity`, `unitAmount`, `taxGroupId`).
     *
     * @param array<string, mixed> $invoice
     * @throws ApiException
     */
    public function create(array $invoice, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->basePath, $invoice, $options);
    }

    /**
     * Replaces a draft: the same fields as {@see create()}; items with an `id` are kept.
     *
     * @param array<string, mixed> $invoice
     * @throws ApiException
     */
    public function update(int|string $invoiceId, array $invoice, ?RequestOptions $options = null): Resource
    {
        return $this->putResource($this->path('commerce/invoices/%s', $invoiceId), $invoice, $options);
    }

    /**
     * Deletes a draft that was never issued.
     *
     * @throws ApiException
     */
    public function delete(int|string $invoiceId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('commerce/invoices/%s', $invoiceId), $options);
    }

    /**
     * Numbers and issues a draft; `$send` also emails it (needs the `commerce.invoices.send` scope).
     *
     * @throws ApiException
     */
    public function issue(int|string $invoiceId, bool $send = false, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/invoices/%s/issue', $invoiceId), ['send' => $send], $options);
    }

    /**
     * Back to draft. `$acknowledged` confirms reopening an invoice that already went out over Peppol.
     *
     * @throws ApiException
     */
    public function reopen(int|string $invoiceId, string $reason, bool $acknowledged = false, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/invoices/%s/reopen', $invoiceId), ['reason' => $reason, 'acknowledged' => $acknowledged], $options);
    }

    /**
     * `unpaid`, `paid`, `credited`, `refunded` or `cancelled`.
     *
     * @throws ApiException
     */
    public function changeStatus(int|string $invoiceId, string $status, bool $automations = true, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/invoices/%s/status', $invoiceId), ['status' => $status, 'automations' => $automations], $options);
    }

    /**
     * Emails the invoice: `reminder`, `overdue`, `paid`, `credited`, `refunded` or `cancelled`.
     *
     * @throws ApiException
     */
    public function send(int|string $invoiceId, string $type, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/invoices/%s/send', $invoiceId), ['type' => $type], $options);
    }

    /**
     * A payment Ominity didn't collect (a transfer, cash): `amount`, `paymentMethodId`, `reference`, `paidAt`,
     * `description`. The answer has `paymentId`.
     *
     * @param array<string, mixed> $payment
     * @throws ApiException
     */
    public function recordPayment(int|string $invoiceId, array $payment, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/invoices/%s/payments', $invoiceId), $payment, $options);
    }

    /**
     * A checkout link for the customer to pay; the answer has `paymentId` and `checkoutUrl`.
     *
     * @throws ApiException
     */
    public function createPaymentLink(int|string $invoiceId, int $paymentMethodId, float $amount, ?string $redirectUrl = null, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/invoices/%s/payment-links', $invoiceId), array_filter(['paymentMethodId' => $paymentMethodId, 'amount' => $amount, 'redirectUrl' => $redirectUrl], fn (mixed $value): bool => $value !== null), $options);
    }

    /**
     * Charges one of the customer's mandates; the answer has `paymentId`.
     *
     * @throws ApiException
     */
    public function chargeMandate(int|string $invoiceId, int $mandateId, float $amount, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/invoices/%s/mandate-charges', $invoiceId), ['mandateId' => $mandateId, 'amount' => $amount], $options);
    }

    /**
     * Credits lines: `action` (`issue`, `credit_balance` or `credit_invoice`), `items` (`id`, `check`, `quantity`,
     * `unitAmount`), `notify`. Answers with the credit note.
     *
     * @param array<string, mixed> $credit
     * @throws ApiException
     */
    public function credit(int|string $invoiceId, array $credit, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/invoices/%s/credit-notes', $invoiceId), $credit, $options);
    }

    /**
     * `action` (`refund`, `credit` or `manual`), `payments`, `credit`, `creditnoteAction`, `items`, `orderAction`,
     * `notify`.
     *
     * @param array<string, mixed> $refund
     * @throws ApiException
     */
    public function refund(int|string $invoiceId, array $refund, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/invoices/%s/refund', $invoiceId), $refund, $options);
    }

    /**
     * The PDF (`$response->body`): the current copy, or with `$original` the file as issued. Drafts have none.
     *
     * @throws ApiException
     */
    public function pdf(int|string $invoiceId, bool $original = false, ?string $language = null, ?RequestOptions $options = null): Response
    {
        return $this->client->request(
            HttpMethod::Get,
            $this->path('commerce/invoices/%s/pdf', $invoiceId),
            array_filter(['rendition' => $original ? 'original' : null, 'lang' => $language]),
            options: $options,
            accept: 'application/pdf',
        );
    }
}
