<h1 align="center">Ominity API client for PHP</h1>

## Requirements ##
To use the Ominity API client, the following things are required:

+ PHP >= 7.0
+ Up-to-date OpenSSL (or other SSL/TLS toolkit)

## Installation ##
### Using Composer ###

The easiest way to install the Ominity API client is by using [Composer](http://getcomposer.org/doc/00-intro.md). You can require it with the following command:

```bash
composer require ominity/ominity-api-php
```

### Manual Installation ###
If you're not familiar with using composer we've added a ZIP file to the releases containing the API client and all the packages normally installed by composer.
Download the ``ominity-api-php.zip`` from the [releases page](https://github.com/ominity/ominity-api-php/releases).

Include the ``vendor/autoload.php``

## Usage ##

Initializing the Ominity API client, and setting your endpoint and API key.

```php
$ominity = new \Ominity\Api\OminityApiClient();
$ominity->setApiEndpoint("https://ominity.example.com/api");
$ominity->setApiKey("q48fd94qs98fd4sqf89fza9sqd89f4");
```

With the `OminityApiClient` you can now access any of the following endpoints by selecting them as a property of the client:

### Tracking events ###

The PHP client now exposes the public tracking endpoint under `tracking->events`.

```php
$result = $ominity->tracking->events->track([
    'event' => 'page_view',
    'timestamp' => gmdate(DATE_ATOM),
    'visitorId' => '648cd59e-8f79-40a7-a4de-1fb65b42c00c',
    'url' => 'https://shop.example.com/products/lounge-chair',
    'metadata' => [
        'origin_resource' => [
            'resource' => 'page',
            'id' => 42,
            'slug' => 'lounge-chair',
        ],
    ],
]);

$visitorId = $result->visitorId;
```

When proxying browser events through your own backend, you can preserve the real
visitor IP and user agent on the next request:

```php
$ominity
    ->addRequestHeaders([
        'X-Forwarded-For' => '203.0.113.10',
        'X-Real-IP' => '203.0.113.10',
        'X-Ominity-Client-IP' => '203.0.113.10',
        'User-Agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
    ])
    ->tracking->events->track([
        'event' => 'page_view',
        'timestamp' => gmdate(DATE_ATOM),
    ]);
```

### Filtering, sorting and paging ###

List methods (`page()`, `all()`, `iterator()`) take the API's query parameters as an array. Filters accept explicit
operators and a word search; `sort` and `include` take a comma-separated string or an array.

```php
$orders = $ominity->commerce->orders->page(1, 50, [
    'filter' => [
        'status' => ['open', 'paid'],          // filter[status][0]=open&filter[status][1]=paid
        'totalAmount' => ['gte' => 100],       // filter[totalAmount][gte]=100
        'search' => 'Northwind',               // every word must match
    ],
    'sort' => '-createdAt',
    'include' => ['lines', 'payments'],
]);

foreach ($ominity->commerce->orders->iterator(null, 250) as $order) {
    // follows `_links.next` until the last page
}
```

`count` on a collection is the total the API reports for the whole list; `first()` and `last()` look at the items of the
page (and return `null` for an empty page).

### API keys and scopes ###

API keys are their own principals. A **channel key** (created on a channel) uses the channel's API, as storefronts do.
An **admin key** can only do what the scopes selected for it allow. These SDK methods need an admin key with a scope:

| Method | Scope |
|---|---|
| `commerce->invoices->create()`, `->update()` | `commerce.invoices.view` + `commerce.invoices.edit` (`commerce.invoices.issue` / `.send` for `issue` / `send`) |
| `commerce->orders->update()` | `commerce.orders.view` + `commerce.orders.edit` |
| `commerce->customers->subscriptions->createFor()` / `createForId()` | `subscriptions.edit` |
| `modules->bookings->move()` | `bookings.manage` |

`graphql->query()` needs an API key (a user access token gets a 403).

### Handling errors ###

Every failed call throws an `ApiException`. Besides the message, HTTP status (`getCode()`) and `getField()`, it exposes:

```php
try {
    $ominity->commerce->orders->page(1, 500, ['filter' => ['colour' => 'red']]);
} catch (\Ominity\Api\Exceptions\ApiException $exception) {
    // 400: every problem with the filter, sort, include or paging parameters
    foreach ($exception->getQueryErrors() as $error) {
        // ['parameter' => 'filter[colour]', 'code' => '…', 'message' => '…', 'allowed' => [...], 'suggestion' => 'color']
    }

    $exception->getErrors();    // the raw `errors`: the list above, or field => messages on a 422
    $exception->getErrorCode(); // a machine-readable code when the API sends one, e.g. `order.not_cancellable`
}
```

### Moving bookings ###

`PATCH /modules/bookings/{booking}` moves a booking (and its participants) to another occurrence; it no longer changes
the customer, status or custom fields.

```php
$booking = $ominity->modules->bookings->move($bookingId, $eventOccurrenceId, [
    'resetParticipants' => false,
    'notify' => true,          // email the customer a new confirmation
    'ignoreCapacity' => false,
]);
```

Customers move their own booking through a reschedule request (`modules->bookings->reschedule()`).

### Phone numbers ###

Users have a phone number in international format (E.164) that they verify with a texted code (API 2.0, SDK 1.6.0).

```php
// Set (or remove with null) the number; a changed number is unverified.
$user = $ominity->users->update($userId, ['phone' => '+32470123456']);

// Text a 6-digit code (valid 10 minutes). Pass the visitor's IP for rate limiting.
$ominity->users->phone->sendVerificationForId($userId, ['ipAddress' => $request->ip()]);

// Confirm the code: the returned user has phoneVerifiedAt set.
$user = $ominity->users->phone->verifyForId($userId, $code);
$user->isPhoneVerified(); // true
```

Sending answers 422 when the user has no number, it is already verified, texts can't be sent, or a code was sent too
recently; a wrong or expired code answers 422 on `code`.

### Upgrading to 1.5.0 ###

- **Bookings.** `BookingEndpoint::update()` and `Booking::update()` are deprecated: they now call `move()` with the
  `eventOccurrenceId` (the misspelt `eventOccurenceId` is still read) and send nothing else. Without an occurrence id,
  `BookingEndpoint::update()` throws before calling the API. Moving needs an admin key with `bookings.manage`.
- **`Booking::$eventOccurrenceId`** holds the occurrence id the API sends. `$booking->eventOccurenceId` (misspelt, never
  filled before) now reads the same value; `eventOccurence()` still works and `eventOccurrence()` is the new name.
- **Filter, sort and include names** follow the API's canonical names (`filter[categoryId]`, `filter[customerId]`,
  `sort=createdAt`, …). The old names still work as deprecated aliases on the API, so existing calls keep working.
  `filter[published]=false` now means "not published" on pages and products (it used to be ignored).
- **Paging.** `commerce->customers->orders->allForId()` returns the first 250 orders (the endpoint is paginated now);
  use `iteratorForId()` for every order. A `limit` above 250 or an unknown filter is a 400 listing every problem.
- **Resource names.** Module records carry their full `resource` name (`bookings_booking`, `blog_post`,
  `form_submission`, `knowledgebase_article`, …); content entries carry their content type's resource key.
- **New:** `commerce->invoices->create()` / `->update()`, `commerce->orders->update()`,
  `commerce->customers->orders->cancelFor()` / `cancelForId()`, `commerce->customers->subscriptions->createFor()` /
  `createForId()`, `cms->pageComponents->getFor()` / `getForId()`, `cms->pageComponents->fields->getForId()`,
  `modules->bookings->move()`, `graphql->query()`, `ApiException::getErrors()` / `getQueryErrors()` / `getErrorCode()`,
  `me->get()` (the `User` of a user access token, or the `ApiKey` itself for a key-only request: `kind`, `channelId`,
  `scopes`, `hasScope()`).
- **Fixed:** `first()` / `last()` on an empty collection return `null`, and `last()` no longer uses the API total;
  backward iteration (`iterator(..., true)`) follows `previous` links; a list without `_embedded` items is empty instead
  of an error; `users->oauthaccounts` called `users{id}/oauthaccounts`; PHP 8.4 "implicitly nullable" deprecations.

### Enabling debug mode ###

When troubleshooting, it can be highly beneficial to have access to the submitted request within the `ApiException`. To safeguard against inadvertently exposing sensitive request data in your local application logs, the debugging feature is initially turned off.

To enable debugging and inspect the request:

```php
/** @var $ominity \Ominity\Api\OminityApiClient */
$ominity->enableDebugging();

try {
    $ominity->commerce->products->get(1);
} catch (\Ominity\Api\Exceptions\ApiException $exception) {
    $request = $exception->getRequest();
}
```

If you are recording instances of `ApiException`, the request details will be included in the logs. It is vital to ensure that no sensitive information is retained within these logs and to perform cleanup after debugging is complete.

To disable debugging again:

```php
/** @var $ominity \Ominity\Api\OminityApiClient */
$ominity->disableDebugging();
```

## License ##
[BSD (Berkeley Software Distribution) License](https://opensource.org/licenses/bsd-license.php).
Copyright (c) 2024, Ominity
