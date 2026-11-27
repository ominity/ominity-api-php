<?php

namespace Ominity\Api\Resources\Commerce;

use Ominity\Api\Resources\BaseResource;
use Ominity\Api\Resources\ResourceFactory;

/**
 * A plan the customer may change a subscription to, quoted at the default timing.
 */
class SubscriptionTransition extends BaseResource
{
    /**
     * @var int
     */
    public $productId;

    /**
     * The subscription offer to quote with `toOfferId`.
     *
     * @var int
     */
    public $offerId;

    /**
     * For example 'upgrade' or 'downgrade'.
     *
     * @var string|null
     */
    public $direction;

    /**
     * 'immediate' or 'period_end'.
     *
     * @var string|null
     */
    public $timing;

    /**
     * @var string|null
     */
    public $effectiveAt;

    /**
     * @var bool
     */
    public $allowed;

    /**
     * Reason codes when the change is not allowed.
     *
     * @var string[]
     */
    public $reasons;

    /**
     * Amount object containing the value and currency.
     *
     * @var \stdClass
     */
    public $charge;

    /**
     * @var \stdClass
     */
    public $product;

    /**
     * Get the target product.
     *
     * @return Product
     */
    public function product()
    {
        return ResourceFactory::createFromApiResult($this->product, new Product($this->client));
    }
}
