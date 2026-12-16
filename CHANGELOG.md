# Changelog

All notable changes to this library. The format follows [Keep a Changelog](https://keepachangelog.com/) and the
project uses [semantic versioning](https://semver.org/).

## [2.0.0] - unreleased

### Added
- A client for the Channel API, for storefronts, apps and their servers: publishable and secret keys together with a
  signed-in user's token, the visitor's language, currency, customer, cart and preview, and every Channel API route:
  sign-in (email codes, passkeys, passwords with MFA, the hosted sign-in page with PKCE, social providers), sign-up,
  password reset, the account, customers and their team, billing, addresses, orders, payments, mandates, invoices,
  subscriptions, cart and checkout, the catalogue, content and routes, tracking, VAT numbers, GraphQL and the Blog,
  Knowledgebase, Bookings, Forms, Affiliates and Partners modules.
- Finding a menu by its exact identifier, and the answer of a form's file field from its upload.
- A client for the Admin API: read every kind of record the key may see, one by one, page by page or with GraphQL,
  and work with orders, invoices and credit notes: drafting, issuing, payments, payment links, crediting, refunds and
  PDF downloads.
- Each answer tells which execution handled it, the context it was answered in, the rate limits and, for GraphQL, the
  cost of the query.
- Every error carries its code, the fields at fault, a link to the documentation, the execution and how long to wait
  before retrying.
- Lists can be read page by page or in one loop that fetches pages as it goes.
- Tests run on every push for PHP 8.2, 8.3 and 8.4.

### Changed
- PHP 8.2 or later is required.
- Writes carry an idempotency key; reads no longer do.
- Extension endpoints are called under `/extensions/` (for example `/api/channel/v1/extensions/bookings/...`).

### Deprecated
- The client of the legacy API. It keeps working as before; the legacy API has no end date. See the upgrade guide.

### Removed
- Support for PHP 7.2 to 8.1 and Guzzle 6.

## [1.6.0] - 2026-12-12

### Added
- Users have a phone number in international format, verified with a texted code.

## [1.5.0] - 2026-11-27

### Added
- Creating and updating invoices, updating and cancelling orders, creating subscriptions for a customer, moving
  bookings, GraphQL queries and reading who a request authenticates as.
- Errors list every problem with filters, sorting and paging, and carry a machine-readable code.

### Changed
- Filters, sorting and includes use the API's canonical names.
- Moving a booking replaces updating it.
