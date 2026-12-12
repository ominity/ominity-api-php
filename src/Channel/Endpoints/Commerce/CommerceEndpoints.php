<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Channel\ChannelClient;
use Ominity\Api\Client\ReadEndpoint;

/**
 * Commerce on the Channel API (`commerce/…`): catalogue, carts and checkout, orders, payments, customers, invoices.
 */
final class CommerceEndpoints
{
    public ProductsEndpoint $products;

    public ReadEndpoint $categories;

    public ReadEndpoint $productGroups;

    /**
     * Published reviews of published products.
     */
    public ReadEndpoint $reviews;

    public CartsEndpoint $carts;

    public PaymentMethodsEndpoint $paymentMethods;

    public OrdersEndpoint $orders;

    public InvoicesEndpoint $invoices;

    public CustomersEndpoint $customers;

    public VatNumbersEndpoint $vatNumbers;

    public function __construct(ChannelClient $client)
    {
        $this->products = new ProductsEndpoint($client);
        $this->categories = new ReadEndpoint($client, 'commerce/categories', 'categories');
        $this->productGroups = new ReadEndpoint($client, 'commerce/product-groups', 'product_groups');
        $this->reviews = new ReadEndpoint($client, 'commerce/reviews', 'reviews');
        $this->carts = new CartsEndpoint($client);
        $this->paymentMethods = new PaymentMethodsEndpoint($client);
        $this->orders = new OrdersEndpoint($client);
        $this->invoices = new InvoicesEndpoint($client);
        $this->customers = new CustomersEndpoint($client);
        $this->vatNumbers = new VatNumbersEndpoint($client);
    }
}
