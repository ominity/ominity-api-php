# Upgrading to 2.0

2.0 adds two clients for Ominity's new APIs and keeps the 1.x client for the legacy API:

| | 1.x | 2.0 |
| --- | --- | --- |
| Storefronts, apps, their servers | `OminityApiClient` on `/api/v1` | `Ominity\Api\Channel\ChannelClient` on `/api/channel/v1` |
| Administration from a server | `OminityApiClient` with an admin key | `Ominity\Api\Admin\AdminClient` on `/api/admin/v1` (`whoami` today) |
| Legacy API | `OminityApiClient` | `OminityApiClient`, unchanged and deprecated; the legacy API has no end date |

Nothing forces you to move at once: after `composer require ominity/ominity-api-php:^2.0` your `OminityApiClient` code
keeps working. Move call by call.

## 1. Requirements

- PHP 8.2 or later (1.x ran on PHP 7.2).
- Guzzle 7 when you use Guzzle (Guzzle 6 is no longer supported).
- If you pass your own HTTP adapter, the new clients need one that implements
  `Ominity\Api\HttpAdapter\ResponseAwareHttpAdapterInterface` (`sendRequest()` returns status, headers and body). The
  built-in cURL and Guzzle adapters do; a Guzzle client is accepted as before.

## 2. Make a Channel client

1.x:

```php
$ominity = new \Ominity\Api\OminityApiClient();
$ominity->setApiEndpoint('https://shop.example.test/api');
$ominity->setApiKey($channelKey);
$ominity->setLanguage('nl');
```

2.0:

```php
$channel = new \Ominity\Api\Channel\ChannelClient('https://shop.example.test', $channelKey);
$channel->setLanguage('nl');
```

- The base URL is the **installation**, without `/api` or a version: the client adds `/api/channel/v1`.
- The key may be a **publishable key** (`pk_…`, safe in browsers) or the **secret key**. The 1.x check that a key is
  32 letters and digits is gone from the new clients.
- The key is sent as `Ominity-Key`. A signed-in user's access token is sent **at the same time** as
  `Authorization: Bearer` (1.x had one slot: key *or* token). Pass the token as the third argument or with
  `setAccessToken()`; a function works too, for tokens you refresh.
- `X-Channel-Id` is not sent: the key names the channel.
- Headers you added with `addRequestHeaders()` for the visitor (`X-Forwarded-For`, …) become
  `setVisitor($ip, $userAgent)`, with the secret key only.

## 3. Map the calls

Most paths stay the same below the prefix; module paths move from `modules/` to `extensions/`.

| 1.x | 2.0 |
| --- | --- |
| `$ominity->commerce->products->get($id)` / `->page()` / `->all()` / `->iterator()` | `$channel->commerce->products->get($id)` / `->list($query)` / `->iterate($query)` |
| `$ominity->commerce->carts->create()` + cart lookups by id | `$channel->commerce->carts->create()`: keep `$channel->getCartToken()` with the cart id and give it back with `setCartToken()` |
| order creation from a cart | `$channel->commerce->carts->checkout($cartId)` |
| `$ominity->commerce->orders->payments->createForId()` | `$channel->commerce->orders->createPayment($orderId, $methodId, $redirectUrl)` |
| `$ominity->commerce->customers->addresses->…ForId($customerId, …)` | `$channel->commerce->customers->addresses->list($customerId)` / `create()` / `update()` / `delete()` |
| `$ominity->commerce->invoices->get()` / PDF | `$channel->commerce->invoices->get()` / `->pdf()` (`->body` holds the bytes) |
| `$ominity->cms->pages`, `->menus`, `->layouts`, `->routes` | `$channel->cms->pages`, `->menus`, `->layouts`, `->routes` (`->resolve($path)`) |
| `$ominity->modules->blog->posts` | `$channel->blog->posts` (path `extensions/blog/posts`, was `modules/blog/posts`) |
| `$ominity->modules->knowledgebase->…`, `->bookings`, `->forms` | `$channel->knowledgebase`, `->bookings`, `->forms` |
| `$ominity->commerce->customers->subscriptions->…` | `$channel->subscriptions->…($customerId, …)` |
| `$ominity->settings->languages` / `->countries` / currencies | `$channel->channel->languages()` / `->countries()` / `->currencies()` (what the channel offers) |
| `$ominity->settings->paymentmethods` | `$channel->commerce->paymentMethods->list()` / `->issuers($id)` |
| `$ominity->commerce->vatvalidations->get($number)` | `$channel->commerce->vatNumbers->validate($number)` |
| `$ominity->tracking->events->track()` | `$channel->tracking->sendEvent()` |
| `$ominity->graphql->query()` | `$channel->graphql->query()` |
| `$ominity->me->get()` | `$channel->whoami()` (the key) and `$channel->account->get()` (the user) |
| `$ominity->users->…` of the signed-in user | `$channel->account->…` (`update()`, `passkeys`, `mfa`, `sendPhoneVerification()`, `verifyPhone()`, `signIns()`) |
| admin work with an admin key | `AdminClient` (only `whoami` exists yet; keep `OminityApiClient` for the rest until the Admin API has it) |

### Signing in

The Channel API has no password grant for arbitrary clients and no client secrets. Storefronts use a **storefront
client** of their channel (Settings → OAuth2 credentials):

| 1.x | 2.0 |
| --- | --- |
| password grant through `/oauth/token` | `$channel->auth->signInWithPassword($clientId, $email, $password)` (MFA: `MfaRequiredException`), or the hosted sign-in page: `auth->authorizationUrl()` + `Pkce` + `auth->exchangeAuthorizationCode()` |
| email login codes | `auth->sendEmailCode()` + `auth->exchangeEmailCode()` |
| passkeys | `auth->passkeyChallenge()` + `auth->exchangePasskey()` |
| refresh | `auth->refresh($clientId, $refreshToken)`; store the new refresh token every time (they rotate) |
| social login | `auth->socialProviders()` + `auth->authorizeSocialProvider()` + `auth->exchangeAuthorizationCode()` |
| password reset | `auth->requestPasswordReset()` + `auth->confirmPasswordReset()` |

Token methods return `Tokens` and do not change the client: call `setAccessToken($tokens->accessToken)` yourself.

## 4. Read results

1.x returned a typed resource class per entity (`Product`, `Order`, …) with helper methods. 2.0 returns
`Ominity\Api\Client\Resource` for every entity and `Ominity\Api\Client\Page` for lists:

- fields: `$order->status`, `$order['status']`, `$order->get('amount.total.value')`;
- relations: `$order->embedded('lines')` (a list of `Resource`), links: `$payment->link('checkout')`;
- metadata: `$resource->meta()` (status, execution id, `_context`, rate limits, `Content-Language`, query cost),
  `$resource->executionId()`, `$resource->context()`;
- lists: `$page->items()`, `$page->total()`, `$page->hasNext()`, `$page->next()`, `$page->iterate()`.

Helpers such as `$invoice->isPaid()` are gone: compare the field (`$invoice->status === InvoiceStatus::PAID`). The
`Ominity\Api\Types` constants of 1.x still hold the values.

## 5. Handle errors

1.x threw `Ominity\Api\Exceptions\ApiException` with getters. 2.0 throws `Ominity\Api\Client\ApiException` with
public read-only properties:

| 1.x | 2.0 |
| --- | --- |
| `getCode()` | `$e->status` (also `getCode()`) |
| `getErrorCode()` | `$e->errorCode` |
| `getErrors()` | `$e->errors`, `$e->fieldErrors()` |
| `getField()` | `$e->field()` |
| `getDocumentationUrl()` | `$e->documentationUrl` |
| — | `$e->executionId`, `$e->retryAfter`, `$e->title`, `$e->detail`, `$e->response` |
| `CurlConnectTimeoutException` / Guzzle exceptions | `Ominity\Api\Client\ConnectionException` (extends `ApiException`, `status` 0) |

## 6. Idempotency

1.x sent an `Idempotency-Key` on every POST, PATCH and DELETE through a client-wide setter. 2.0 sends one on every
write (also PUT), never on reads, and takes your own key per call: `RequestOptions::idempotent($key)`. Checkout and
payments require one; reuse the key when you retry a write yourself.

## Choices made in 2.0

Written down because they were made without a separate review:

1. **Generic resources instead of a class per entity.** The Channel API shows each resource through its declared
   Channel fields, which grow with the platform; generic resources give access to every field without a client
   release. Typed classes can be generated from the OpenAPI spec later.
2. **The next page is asked of the configured base URL** with `page + 1`, not by following `_links.next`, so links
   built with an internal host name behind a proxy can't send credentials elsewhere.
3. **Token methods don't sign the client in**: storing tokens (session, cookie, database) is the application's job;
   the client only sends what it is given.
4. **Writes get a 32-character random `Idempotency-Key`** (the 1.x generator, longer); DELETE and PUT count as writes.
5. **Visitor headers need the secret key**: `setVisitor()` refuses a publishable key, as the API ignores them.
6. **`signInWithPassword()` sends the address as `username`**, OAuth's field name (the API also reads `email`).
7. **Every route of the Channel API as built in December 2026 is included**; older installations answer 404 for the
   ones they lack.
8. **The cURL adapter waits 1, 2, 3… seconds between connection retries for the new clients**, like the Guzzle
   middleware (the 1.x code path waited microseconds; it is left as it was).
9. **Lists of scalars in a query become comma-separated** (`include=offers,category`, `filter[id]=1,2`), as the API
   reads them.
10. **Typed arguments where a route takes a few fixed fields** (`sendMfaCode($clientId, $mfaToken, $method)`,
    `confirmPasswordReset($token, $password, $uid)`, `invitations->create($customerId, $email, $roleId, $acceptUrl)`,
    `forms->createUpload(…)`, `forms->submit($formId, $answers, $recaptchaToken)`, …); arrays where a route takes
    many optional fields (`signUp()`, `account->update()`, `carts->update()`). Field names follow the API: camelCase
    in every body and answer (`partnerCode`, `_embedded.customerUsers`, setting keys such as
    `documents.deliveryMethod`), except `POST auth/token` and the hosted sign-in page's query, which keep OAuth 2's
    snake_case names.
11. **The hosted sign-in page takes the channel's numeric id** (`$channel->channel->get()->id`), as the page's route
    does; `authorizationUrl()` refuses anything else.
12. **Tracking events get the current time as `timestamp`** when it is left out; the API requires one.
