<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Endpoints\Commerce;

use Ominity\Api\Client\ApiException;
use Ominity\Api\Client\BaseClient;
use Ominity\Api\Client\Endpoint;
use Ominity\Api\Client\Page;
use Ominity\Api\Client\RequestOptions;
use Ominity\Api\Client\Resource;

/**
 * A customer of the signed-in user (`commerce/customers/{customer}`), with the permissions of the user's role.
 * A customer the user neither owns nor belongs to answers 404; a role without the permission 403.
 *
 * Update, groups, roles, permissions and the users, invitations, mandates and payments sub-endpoints follow the route
 * contract of channel-api-clients.md §10.4.
 */
final class CustomersEndpoint extends Endpoint
{
    public CustomerAddressesEndpoint $addresses;

    public CustomerUsersEndpoint $users;

    public CustomerInvitationsEndpoint $invitations;

    public CustomerMandatesEndpoint $mandates;

    public CustomerPaymentsEndpoint $payments;

    public BillingEndpoint $billing;

    public function __construct(BaseClient $client)
    {
        parent::__construct($client);

        $this->addresses = new CustomerAddressesEndpoint($client);
        $this->users = new CustomerUsersEndpoint($client);
        $this->invitations = new CustomerInvitationsEndpoint($client);
        $this->mandates = new CustomerMandatesEndpoint($client);
        $this->payments = new CustomerPaymentsEndpoint($client);
        $this->billing = new BillingEndpoint($client);
    }

    /**
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function get(int|string $customerId, array $query = [], ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/customers/%s', $customerId), $query, $options);
    }

    /**
     * Route contract §10.4.
     *
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function update(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->path('commerce/customers/%s', $customerId), $data, $options);
    }

    /**
     * The customer's orders: of this channel, or of every channel when the channel's order-history setting says so.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function orders(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/customers/%s/orders', $customerId), $query, 'orders', $options);
    }

    /**
     * Issued invoices of the customer.
     *
     * @param array<string, mixed> $query
     * @throws ApiException
     */
    public function invoices(int|string $customerId, array $query = [], ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/customers/%s/invoices', $customerId), $query, 'invoices', $options);
    }

    /**
     * Settings the customer may edit (document delivery today): own value and what applies without it.
     *
     * @throws ApiException
     */
    public function settings(int|string $customerId, ?RequestOptions $options = null): Resource
    {
        return $this->getResource($this->path('commerce/customers/%s/settings', $customerId), [], $options);
    }

    /**
     * @param array<string, mixed> $data
     * @throws ApiException
     */
    public function updateSettings(int|string $customerId, array $data, ?RequestOptions $options = null): Resource
    {
        return $this->patchResource($this->path('commerce/customers/%s/settings', $customerId), $data, $options);
    }

    /**
     * The customer's groups. Route contract §10.4.
     *
     * @throws ApiException
     */
    public function groups(int|string $customerId, ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/customers/%s/groups', $customerId), [], 'groups', $options);
    }

    /**
     * The roles members can have. Route contract §10.4.
     *
     * @throws ApiException
     */
    public function roles(int|string $customerId, ?RequestOptions $options = null): Page
    {
        return $this->getPage($this->path('commerce/customers/%s/roles', $customerId), [], 'roles', $options);
    }

    /**
     * Every customer permission a role can hold (`commerce/customer-permissions`). Route contract §10.4.
     *
     * @throws ApiException
     */
    public function permissions(?RequestOptions $options = null): Page
    {
        return $this->getPage('commerce/customer-permissions', [], 'permissions', $options);
    }
}
