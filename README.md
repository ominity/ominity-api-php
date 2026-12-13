<h1 align="center">Ominity API client for PHP</h1>

PHP client for the Ominity **Channel API** (storefronts, apps and their servers) and **Admin API** (server-side
administration), plus the deprecated client of the legacy API.

| Client | API | Prefix |
| --- | --- | --- |
| `Ominity\Api\Channel\ChannelClient` | Channel API | `/api/channel/v1` |
| `Ominity\Api\Admin\AdminClient` | Admin API | `/api/admin/v1` |
| `Ominity\Api\OminityApiClient` (deprecated) | Legacy API | `/api/v1` |

Moving from 1.x? Read [UPGRADE-2.0.md](UPGRADE-2.0.md). What changed per release is in [CHANGELOG.md](CHANGELOG.md).

## Requirements

- PHP 8.2 or later with the `curl`, `json` and `openssl` extensions
- [Guzzle](https://docs.guzzlephp.org/) 7 is used when installed (with retries of failed connections); cURL otherwise

## Installation

```bash
composer require ominity/ominity-api-php
```

## The Channel API

The base URL is your installation; the client adds `/api/channel/v1`.

```php
use Ominity\Api\Channel\ChannelClient;

$channel = new ChannelClient('https://shop.example.test', 'pk_…');

$page = $channel->commerce->products->list(['limit' => 12, 'include' => ['offers']]);

foreach ($page as $product) {
    echo $product->id(), ' ', $product->title, PHP_EOL;
    $offers = $product->get('offers', []); // with include=offers: the product's offers, a field (not _embedded)
}
```

### Keys and tokens

- **Publishable key** (`pk_…`): safe in browsers and apps. Public endpoints (catalogue, content, cart, checkout,
  forms), and user endpoints together with a user's access token.
- **Secret key**: servers only. Needed to forward the visitor's IP address and user agent.

The key goes in `Ominity-Key`; a signed-in user's access token goes in `Authorization: Bearer`, both on the same
request.

```php
$channel = new ChannelClient('https://shop.example.test', $key, $accessToken);

// Or a function that returns the current token, e.g. after refreshing it:
$channel->setAccessToken(fn () => $session->freshAccessToken());
```

### Context

| Setter | Header | |
| --- | --- | --- |
| `setLanguage('nl-BE')` | `Accept-Language` | the channel's default when not set |
| `setCurrency('EUR')` | `Ominity-Currency` | one the channel offers |
| `setCustomer(42)` | `Ominity-Customer` | the customer the signed-in user acts for |
| `setCartToken('ct_…')` | `Ominity-Cart-Token` | kept automatically from `commerce->carts->create()` |
| `setPreview('prv_…')` | `Ominity-Preview` | drafts for a preview link |
| `setVisitor($ip, $userAgent)` | `Ominity-Visitor-IP`, `Ominity-Visitor-Agent` | secret key only |
| `setVisitorId($id)` | `Ominity-Visitor` | tracking |

A client holds one requester's context. In a long-lived process (queue workers, Octane), make a client per request or
job, or `clone` a configured client and set the context on the copy.

### Signing in

```php
$channel->auth->sendEmailCode('jamie@northwind.example', 'https://shop.example.test/sign-in');

$tokens = $channel->auth->exchangeEmailCode($storefrontClientId, 'jamie@northwind.example', $code);
$channel->setAccessToken($tokens->accessToken);

// Later: refresh tokens rotate, so keep the new refresh token every time.
$tokens = $channel->auth->refresh($storefrontClientId, $tokens->refreshToken);
```

Passkeys: `auth->passkeyChallenge($origin)` then `auth->exchangePasskey($clientId, $challengeId, $credential)`.
Password sign-in and MFA:

```php
use Ominity\Api\Channel\Auth\MfaRequiredException;

try {
    $tokens = $channel->auth->signInWithPassword($clientId, $email, $password);
} catch (MfaRequiredException $mfa) {
    // $mfa->methodNames(): e.g. ['authenticator', 'sms', 'recovery_code']; $mfa->hint('sms'): '•••• 56'
    $channel->auth->sendMfaCode($clientId, $mfa->mfaToken, 'sms'); // email and sms only
    $tokens = $channel->auth->exchangeMfaCode($clientId, $mfa->mfaToken, 'sms', $code);
}
```

An account that has not confirmed its address yet answers `email_not_verified` (`$e->errorCode`). Sign-up never signs
in: `auth->signUp([...])` answers `emailVerification`; when true the emailed code goes to `auth->exchangeEmailCode()`
(confirms and signs in) or `auth->confirmEmailVerification($email, $code)`. A password reset link carries `token` and
`uid`: `auth->confirmPasswordReset($token, $newPassword, $uid)`.

The hosted sign-in page (authorization code with PKCE):

```php
use Ominity\Api\Channel\Auth\Pkce;

$pkce = Pkce::create();
$state = Pkce::state();
// Keep $pkce->verifier and $state in the session. The hosted page takes the channel's numeric id.
$channelId = $channel->channel->get()->id;
$url = $channel->auth->authorizationUrl($channelId, $clientId, 'https://shop.example.test/callback', $pkce, $state);

// On the callback, after comparing the state:
$tokens = $channel->auth->exchangeAuthorizationCode($clientId, $_GET['code'], 'https://shop.example.test/callback', $verifier);
```

Social providers work the same way: `auth->socialProviders()`, then
`auth->authorizeSocialProvider('google', $clientId, $redirectUri, $pkce, $state)->url` is the provider's page.

### Cart and checkout

```php
$cart = $channel->commerce->carts->create([
    'country' => 'BE',
    'items' => [['productId' => 12, 'quantity' => 1]],
]);
$cartToken = $channel->getCartToken(); // store it with $cart->id()

$channel->commerce->carts->update($cart->id(), ['shippingMethodId' => 2, 'email' => 'jamie@northwind.example']);

$order = $channel->commerce->carts->checkout($cart->id());
$payment = $channel->commerce->orders->createPayment($order->id(), $paymentMethodId, 'https://shop.example.test/thanks');

header('Location: ' . $payment->link('checkout'));
```

Every write (POST, PUT, PATCH, DELETE) carries an `Idempotency-Key`; checkout and payments require one. A key is
generated per call and reused when the HTTP adapter retries a failed connection. To retry a write yourself, pass the
same key again:

```php
use Ominity\Api\Client\RequestOptions;

$order = $channel->commerce->carts->checkout($cartId, [], RequestOptions::idempotent($attemptId));
```

### Resources, lists and metadata

Every call returns a `Resource` (or a `Page` for lists). Fields read as properties, array keys or dot paths:

```php
$order->status;
$order['number'];
$order->get('amount.total.value');
$order->embedded('lines');      // a list of Resource
$order->link('self');
$order->context();              // the `_context` block: language, currency, signedIn, customerId, …
$order->executionId();          // X-Execution-Id of a write
$order->meta()->rateLimit;      // limit, remaining, resetAt, retryAfter
```

Lists are page-based (25 per page, at most 100):

```php
$page = $channel->commerce->products->list(['filter' => ['categoryId' => [3, 4]], 'sort' => '-createdAt', 'limit' => 100]);
$page->total();
$page->hasNext();
$next = $page->next();

foreach ($channel->commerce->products->iterate(['limit' => 100]) as $product) {
    // fetches the next page only when the loop gets there
}
```

Static analysers don't know the fields of a `Resource`; read them with `get()` or array access, or add
`Ominity\Api\Client\Resource` to PHPStan's `universalObjectCratesClasses`.

### Errors

Every failed call throws `Ominity\Api\Client\ApiException` (a `ConnectionException` when no response came back):

```php
use Ominity\Api\Client\ApiException;

try {
    $channel->commerce->carts->create(['country' => 'XX']);
} catch (ApiException $e) {
    $e->status;            // 422
    $e->errorCode;         // e.g. 'validation_failed', 'channel.url_not_allowed'
    $e->title;
    $e->detail;
    $e->fieldErrors();     // ['country' => ['…']]
    $e->documentationUrl;
    $e->executionId;
    $e->retryAfter;        // seconds, on 429
}
```

### What is covered

| Property | Routes |
| --- | --- |
| `auth` | email codes, passkeys, tokens (email code, passkey, refresh, password, MFA, authorization code), sign-out, sign-up, email verification, password reset, social providers, invitations, hosted sign-in URL |
| `account` | profile, customers, contact preferences, password, phone verification, sign-ins, invitations; `passkeys`, `mfa` (methods and recovery codes) |
| `channel` | the channel, its languages, currencies and countries; the preview |
| `commerce` | `products` (+ offers), `categories`, `productGroups`, `reviews`, `carts`, `paymentMethods` (+ issuers), `orders` (+ payments, cancellation), `invoices` (+ PDF), `customers` (+ `addresses`, `users`, `invitations`, `mandates`, `payments`, `billing`, orders, invoices, settings, groups, roles, permissions), `vatNumbers` |
| `cms` | `pages`, `menus` (+ `findByIdentifier()`), `layouts`, `content`, `routes` (+ resolve a path) |
| `tracking`, `graphql` | events; GraphQL reads (`meta()->queryCost`) |
| `blog`, `knowledgebase`, `bookings`, `forms`, `subscriptions`, `affiliates`, `partners` | the modules' Channel routes |

Installations from December 2026 on have every one of these routes; an older installation answers 404 for the ones
it lacks.

Form file fields take two steps: `forms->createUpload($formId, $field, $filename, $mimeType, $size)` answers a
presigned `url` and `headers`; `PUT` the file there, then submit `FormsEndpoint::fileAnswer($upload)` as the field's
answer: `forms->submit($formId, ['resume' => FormsEndpoint::fileAnswer($upload)], $recaptchaToken)`.

### Modules and other routes

Module routes live under the module's alias. For a module without its own property:

```php
$balance = $channel->module('loyalty')->get('customers/42/balance');
```

Any route, through the client itself:

```php
$response = $channel->request('GET', 'commerce/products', ['limit' => 5]);
```

Or write an endpoint class by extending `Ominity\Api\Client\Endpoint` (see its docblock).

## The Admin API

```php
use Ominity\Api\Admin\AdminClient;

$admin = new AdminClient('https://shop.example.test', $adminKey);
$key = $admin->whoami(); // kind, scopes, expiry
```

The admin key goes in `Authorization: Bearer`. The Admin API has `whoami` today; use `$admin->request()` for routes
added since this release.

## HTTP clients

Pass a Guzzle client to configure timeouts or middleware, or your own adapter implementing
`Ominity\Api\HttpAdapter\ResponseAwareHttpAdapterInterface`:

```php
$channel = new ChannelClient('https://shop.example.test', $key, null, new \GuzzleHttp\Client(['timeout' => 5]));
```

## Legacy client (deprecated)

`Ominity\Api\OminityApiClient` talks to the legacy API and works as in 1.x. It is deprecated and stays as long as
the legacy API does (no end date); see [UPGRADE-2.0.md](UPGRADE-2.0.md) to move off it.

```php
$ominity = new \Ominity\Api\OminityApiClient();
$ominity->setApiEndpoint("https://ominity.example.com/api");
$ominity->setApiKey("q48fd94qs98fd4sqf89fza9sqd89f4");
```

### Tracking events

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

### Filtering, sorting and paging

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

### API keys and scopes

API keys are their own principals. A **channel key** (created on a channel) uses the channel's API, as storefronts do.
An **admin key** can only do what the scopes selected for it allow. These SDK methods need an admin key with a scope:

| Method | Scope |
|---|---|
| `commerce->invoices->create()`, `->update()` | `commerce.invoices.view` + `commerce.invoices.edit` (`commerce.invoices.issue` / `.send` for `issue` / `send`) |
| `commerce->orders->update()` | `commerce.orders.view` + `commerce.orders.edit` |
| `commerce->customers->subscriptions->createFor()` / `createForId()` | `subscriptions.edit` |
| `modules->bookings->move()` | `bookings.manage` |

`graphql->query()` needs an API key (a user access token gets a 403).

### Handling errors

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

### Moving bookings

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

### Phone numbers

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

### Upgrading to 1.5.0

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

### Enabling debug mode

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

## License
[BSD (Berkeley Software Distribution) License](https://opensource.org/licenses/bsd-license.php).
Copyright (c) 2024, Ominity
