<?php

namespace Ominity\Api\Resources\Commerce;

use Ominity\Api\Resources\BaseResource;
use Ominity\Api\Types\SubscriptionChangeStatus;
use Ominity\Api\Types\SubscriptionChangeType;

/**
 * A quoted, scheduled or applied plan change or cancellation of a subscription.
 */
class SubscriptionChange extends BaseResource
{
    /**
     * Always 'subscription_change'
     *
     * @var string
     */
    public $resource;

    /**
     * Id of the change; pass it as `quoteId` to confirm the quote.
     *
     * @var string
     */
    public $id;

    /**
     * @var int
     */
    public $subscriptionId;

    /**
     * 'change' for a plan change, 'cancel' for a cancellation.
     *
     * @see SubscriptionChangeType
     * @var string
     */
    public $type;

    /**
     * For example 'upgrade' or 'downgrade'.
     *
     * @var string|null
     */
    public $direction;

    /**
     * @see SubscriptionChangeStatus
     * @var string
     */
    public $status;

    /**
     * 'immediate' or 'period_end'.
     *
     * @see \Ominity\Api\Types\SubscriptionChangeTiming
     * @var string|null
     */
    public $timing;

    /**
     * UTC datetime the change takes effect in ISO-8601 format.
     *
     * @var string|null
     */
    public $effectiveAt;

    /**
     * The current plan: productId, offerId, intervalId, recurringAmount and quantity.
     *
     * @var \stdClass
     */
    public $from;

    /**
     * The new plan: productId, offerId, intervalId, recurringAmount and quantity. Empty for a cancellation.
     *
     * @var \stdClass
     */
    public $to;

    /**
     * The money part of the quote: lines (type, description, amount, tax, taxRate), charge, credit and settlement.
     *
     * @var \stdClass
     */
    public $quote;

    /**
     * Warning codes, for example 'notice_period_applies'.
     *
     * @var string[]
     */
    public $warnings;

    /**
     * UTC datetime until which the quote can be confirmed, in ISO-8601 format.
     *
     * @var string|null
     */
    public $quoteExpiresAt;

    /**
     * The order to pay for an immediate upgrade.
     *
     * @var int|null
     */
    public $orderId;

    /**
     * @var string|null
     */
    public $createdAt;

    /**
     * @var \stdClass
     */
    public $_links;

    /**
     * @return bool
     */
    public function isCancellation()
    {
        return $this->type === SubscriptionChangeType::CANCEL;
    }

    /**
     * @return bool
     */
    public function isQuoted()
    {
        return $this->status === SubscriptionChangeStatus::QUOTED;
    }

    /**
     * Confirmed and waiting for its effective date.
     *
     * @return bool
     */
    public function isPending()
    {
        return $this->status === SubscriptionChangeStatus::PENDING;
    }

    /**
     * Confirmed, waiting for the order in `checkoutUrl()` to be paid.
     *
     * @return bool
     */
    public function isAwaitingPayment()
    {
        return $this->status === SubscriptionChangeStatus::AWAITING_PAYMENT;
    }

    /**
     * @return bool
     */
    public function isApplied()
    {
        return $this->status === SubscriptionChangeStatus::APPLIED;
    }

    /**
     * API URL of the order to pay for an immediate upgrade, if there is one.
     *
     * @return string|null
     */
    public function checkoutUrl()
    {
        if (empty($this->_links->checkout)) {
            return null;
        }

        return $this->_links->checkout->href;
    }
}
