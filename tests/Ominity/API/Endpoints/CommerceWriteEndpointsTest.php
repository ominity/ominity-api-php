<?php

namespace Tests\Ominity\Api\Endpoints;

use Ominity\Api\Resources\Commerce\Invoice;
use Ominity\Api\Resources\Commerce\Order;
use Ominity\Api\Resources\Commerce\Subscription;

class CommerceWriteEndpointsTest extends EndpointTestCase
{
    public function testCreateInvoice()
    {
        $client = $this->client($this->json('{"resource": "invoice", "id": 9, "status": "draft", "_links": {}}'));

        $data = [
            'customerId' => 1,
            'billingAddress' => ['firstName' => 'Ann', 'lastName' => 'Peeters', 'street' => 'Meir', 'number' => '1', 'postalCode' => '2000', 'city' => 'Antwerpen', 'country' => 'BE'],
            'lines' => [['title' => 'Consulting', 'quantity' => 2, 'unitAmount' => 100, 'taxGroupId' => 1]],
            'issue' => false,
        ];
        $invoice = $client->commerce->invoices->create($data);

        $this->assertRequest('POST', 'commerce/invoices', $data);
        $this->assertInstanceOf(Invoice::class, $invoice);
        $this->assertTrue($invoice->isDraft());
    }

    public function testUpdateInvoice()
    {
        $client = $this->client($this->json('{"resource": "invoice", "id": 9, "status": "draft", "_links": {}}'));

        $client->commerce->invoices->update(9, ['notes' => 'Thank you.', 'issue' => true, 'send' => true]);

        $this->assertRequest('PATCH', 'commerce/invoices/9', ['notes' => 'Thank you.', 'issue' => true, 'send' => true]);
    }

    public function testUpdateOrder()
    {
        $client = $this->client($this->json('{"resource": "order", "id": 12, "status": "shipped", "_links": {}}'));

        $order = $client->commerce->orders->update(12, ['status' => 'shipped', 'silent' => true]);

        $this->assertRequest('PATCH', 'commerce/orders/12', ['status' => 'shipped', 'silent' => true]);
        $this->assertInstanceOf(Order::class, $order);
        $this->assertTrue($order->isShipped());
    }

    public function testCancelACustomerOrder()
    {
        $client = $this->client($this->json('{"resource": "order", "id": 12, "status": "cancelled", "_links": {}}'));

        $order = $client->commerce->customers->orders->cancelForId(3, 12);

        $this->assertRequest('DELETE', 'commerce/customers/3/orders/12', null);
        $this->assertTrue($order->isCancelled());
    }

    public function testCreateACustomerSubscription()
    {
        $client = $this->client($this->json('{"resource": "subscription", "id": 4, "customerId": 3, "status": "active", "_links": {}}'));

        $data = [
            'productId' => 12,
            'intervalId' => 1,
            'recurringAmount' => ['value' => '29.00', 'currency' => 'EUR'],
            'recurringAmountType' => 'inclusive',
            'dueAt' => '2026-12-01',
            'reason' => 'Migrated from the previous billing system.',
        ];
        $subscription = $client->commerce->customers->subscriptions->createForId(3, $data);

        $this->assertRequest('POST', 'commerce/customers/3/subscriptions', $data);
        $this->assertInstanceOf(Subscription::class, $subscription);
    }
}
