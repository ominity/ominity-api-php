<?php

declare(strict_types=1);

namespace Ominity\Api\Admin\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\ReadEndpoint;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * Orders on the Admin API (`commerce/orders`): reads, and drafting, changing, confirming and cancelling them. Each
 * write answers with the order as its read shows it; `executionId()` names the execution, and a refusal is an
 * `ApiException` with the action's code (`order.lines_locked`, ...). Fields are camelCase.
 */
final class OrdersEndpoint extends ReadEndpoint
{
    public function __construct(BaseClient $client)
    {
        parent::__construct($client, 'commerce/orders');
    }

    /**
     * A draft order: `customerId` or `email`, `currencyId`, `channelId` (the default channel when left out), ...
     *
     * @param array<string, mixed> $order
     * @throws ApiException
     */
    public function create(array $order, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->basePath, $order, $options);
    }

    /**
     * Contact, channel, language and the billing and shipping addresses (`billingAddressStreet`, ...).
     *
     * @param array<string, mixed> $changes
     * @throws ApiException
     */
    public function update(int|string $orderId, array $changes, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->path('commerce/orders/%s', $orderId), $changes, $options);
    }

    /** @throws ApiException */
    public function changeStatus(int|string $orderId, string $status, bool $automations = true, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/orders/%s/status', $orderId), ['status' => $status, 'automations' => $automations], $options);
    }

    /** @throws ApiException */
    public function cancel(int|string $orderId, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/orders/%s/cancel', $orderId), [], $options);
    }

    /**
     * Places a draft: `mandateId` or `paymentMethodId`, `redirectUrl`, `language`. With a mandate request the answer
     * has `mandateRequestId` and `mandateRequestUrl`.
     *
     * @param array<string, mixed> $payment
     * @throws ApiException
     */
    public function confirm(int|string $orderId, array $payment = [], ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/orders/%s/confirm', $orderId), $payment, $options);
    }

    /**
     * A line: `type` (`product` or `custom`), `productId` or `name`, `quantity`, `unitAmount`, `taxGroupId` or
     * `taxRateOverride`, ...
     *
     * @param array<string, mixed> $line
     * @throws ApiException
     */
    public function addLine(int|string $orderId, array $line, ?RequestOptions $options = null): Resource
    {
        return $this->postResource($this->path('commerce/orders/%s/lines', $orderId), $line, $options);
    }

    /**
     * @param array<string, mixed> $line
     * @throws ApiException
     */
    public function updateLine(int|string $orderId, int|string $lineId, array $line, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->path('commerce/orders/%s/lines/%s', $orderId, $lineId), $line, $options);
    }

    /** @throws ApiException */
    public function removeLine(int|string $orderId, int|string $lineId, ?RequestOptions $options = null): Resource
    {
        return $this->deleteResource($this->path('commerce/orders/%s/lines/%s', $orderId, $lineId), $options);
    }

    /** @throws ApiException */
    public function setShipping(int|string $orderId, ?int $shippingMethodId, ?float $shippingAmountOverride = null, ?RequestOptions $options = null): Resource
    {
        return $this->putResource($this->path('commerce/orders/%s/shipping', $orderId), ['shippingMethodId' => $shippingMethodId, 'shippingAmountOverride' => $shippingAmountOverride], $options);
    }
}
