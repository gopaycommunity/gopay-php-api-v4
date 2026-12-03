# GoPay PHP SDK — Payments API v4

[![Packagist Version](https://img.shields.io/packagist/v/gopaycommunity/gopay-php-api-v4?cacheSeconds=3600)](https://packagist.org/packages/gopaycommunity/gopay-php-api-v4)
[![PHP Version](https://img.shields.io/packagist/dependency-v/gopaycommunity/gopay-php-api-v4/php?cacheSeconds=86400)](https://packagist.org/packages/gopaycommunity/gopay-php-api-v4)
[![License](https://img.shields.io/packagist/l/gopaycommunity/gopay-php-api-v4?cacheSeconds=86400)](https://packagist.org/packages/gopaycommunity/gopay-php-api-v4)
[![Quality Gate Status](https://sonarcloud.io/api/project_badges/measure?project=gp-gopay_gopay-php-api-v4&metric=alert_status)](https://sonarcloud.io/summary/new_code?id=gp-gopay_gopay-php-api-v4)
[![Coverage](https://sonarcloud.io/api/project_badges/measure?project=gp-gopay_gopay-php-api-v4&metric=coverage)](https://sonarcloud.io/summary/new_code?id=gp-gopay_gopay-php-api-v4)
[![PHPStan Level](https://img.shields.io/badge/PHPStan-level%2010-brightgreen)](phpstan.neon)

Server-side PHP SDK for new [GoPay Payments API v4](https://api-docs.gopay.com/). Your server
creates the payment and confirms its outcome. A GoPay client SDK — the
[browser SDK](https://www.npmjs.com/package/@gopaycz/gopay-js-sdk-browser), or the iOS and
Android SDKs — takes the payment in your checkout and charges it.

Requires **PHP ≥ 8.1**. Transport-agnostic — works with any PSR-18 HTTP client.

---

## v3 → v4 migration

See [MIGRATION.md](MIGRATION.md) for a full breakdown. The SDK is v4-only — not source-level compatible with the API v3 SDK, `gopay/payments-sdk-php`.

Key changes:
- **Gateway URL changed** — update your `Config` initialization
- **Redirecting to `gw_url` is no longer the default flow** — your server creates the payment and hands `id` and `payment_secret` to a client SDK, which charges it in your checkout. `gw_url` itself is not legacy and has not gone anywhere: it still opens GoPay's hosted gateway, which is a supported integration in its own right
- **Recurrences redesigned** — a recurrence is now a standalone entity with its own ID, not something attached to a payment. See [Recurrences](#recurrences)
- **9 v3 methods removed** — pre-auth capture/void, EET, account statement, payment instruments. Refunds and recurrences are back in v4 on new paths, see [Refunds](#refunds) and [Recurrences](#recurrences)

---

## Installation

```bash
composer require gopaycommunity/gopay-php-api-v4
```

For the HTTP client you need a PSR-18 implementation. Guzzle 7 is the most common choice:

```bash
composer require guzzlehttp/guzzle
```

Any PSR-18-compatible client works (Symfony HttpClient, Buzz, …).

Requires PHP 8.1+ with the `openssl` extension, which verifies webhook signatures.

---

## Quick start

```php
use GoPay\Payments\GoPayClient;
use GoPay\Payments\Config;
use GoPay\Payments\Environment;

// 1. Initialize the client
$sdk = new GoPayClient(new Config(
    environment: Environment::Sandbox,
    shareableKey: 'YOUR_SHAREABLE_KEY', // handed to the client SDK by getBrowserKeys()
));

// 2. Authenticate (stored internally; token refreshes automatically)
$sdk->authenticate('YOUR_CLIENT_ID', 'YOUR_CLIENT_SECRET', 'payment:write payment:read');

// 3. Create a payment
$payment = $sdk->createPayment('YOUR_GOID', [
    'amount'       => 1000,             // 10.00 CZK (in minor units / haléře)
    'currency'     => 'CZK',
    'order_number' => 'ORDER-001',
    'customer'     => ['email' => 'customer@example.com'],
    'callback'     => [
        'notification_url' => 'https://yourshop.com/notify',
        'return_url'       => 'https://yourshop.com/return?order=ORDER-001',
    ],
]);

// 4. Hand the payment to the client SDK from your own authenticated endpoint.
//    The client SDK charges it — see "Handing the payment to the client" below.
header('Content-Type: application/json');
echo json_encode([
    'paymentId'     => $payment->getId(),
    'paymentSecret' => $payment->getPaymentSecret(),
]);
```

In the browser, the [browser SDK](https://www.npmjs.com/package/@gopaycz/gopay-js-sdk-browser)
attaches the payment and charges it from its card form or a wallet button:

```ts
import { createGoPayBrowserSDK } from '@gopaycz/gopay-js-sdk-browser';

// clientId and shareableKey come from $sdk->getBrowserKeys() on your server.
const sdk = createGoPayBrowserSDK({ environment: 'sandbox', clientId, shareableKey });
await sdk.attachPayment({ paymentId, paymentSecret });

const form = await sdk.mountCardForm(container, { flow: 'direct-charge' });
const outcome = await form.result; // unless a 3-D Secure redirect takes the page first
```

When the customer comes back to `return_url`, your server confirms the outcome with one read
under its own token:

```php
use GoPay\Payments\PaymentPoller;

// 5. On the return_url page. Resolve the payment from your own order record,
//    not from an ID in the URL.
$payment = $sdk->getPaymentStatus($orders->paymentIdFor($_GET['order']));

if (PaymentPoller::isSuccessful($payment->getState())) {
    // PAID or AUTHORIZED — the order is paid
}
```

> **`gw_url` — GoPay's hosted payment gateway.** `PaymentDetails` also carries `gw_url`, the
> address of GoPay's hosted gateway for this payment. It is a supported integration of its own
> (see [Hosted integrations](https://api-docs.gopay.com/en/docs/03-hosted-integrations)), but it
> cannot be embedded in your checkout. Drive either the gateway or the client SDK for a given
> payment attempt, never both.

---

## Handing the payment to the client

The client SDK needs two things from your server:

- **`client_id` and `shareable_key`**, once, to initialise. `getBrowserKeys()` returns both. They
  are safe to expose: the shareable key only lets the client SDK act on a payment it was handed.
  Set the shareable key in `Config` (or with `setShareableKey()`) and authenticate first, since
  `client_id` comes from `authenticate()`.
- **`id` and `payment_secret`** of each payment, from `createPayment()`.

```php
$keys = $sdk->getBrowserKeys(); // ['client_id' => '…', 'shareable_key' => '…']
```

`payment_secret` lets whoever holds it charge the payment. Hand it to the client only over your
own authenticated channel — the response of an endpoint the customer's session calls — and never
put it in a URL, a log, a cookie or your database.

The iOS and Android SDKs also need the `return_url` you created the payment with: they close
their 3-D Secure screen when the issuer sends the customer there. A native app without a website
creates the payment with `https://gopay.com/sdk/charge-return` as `return_url`. Your server keeps
the value it used, because `PaymentDetails` does not return the callback URLs.

## Confirming the result

Your server decides whether an order is paid. Two signals tell it:

1. **The webhook** to `notification_url` is the authoritative one. It does not depend on the
   customer's browser coming back. See [Webhooks and events](#webhooks-and-events).
2. **The `return_url` page**, where the customer lands after paying or after a 3-D Secure step.
   Read the payment once with your own token and show the customer the result.

```php
use GoPay\Payments\PaymentPoller;

// On your return_url page. Put an order reference in return_url, and resolve the
// payment from your own records — never trust a payment ID or a state from the URL.
$payment = $sdk->getPaymentStatus($orders->paymentIdFor($_GET['order']));
$state = $payment->getState();

if (PaymentPoller::isSuccessful($state)) {
    // PAID or AUTHORIZED
    echo 'Payment succeeded: ' . $state;
} elseif (PaymentPoller::isFailed($state)) {
    // CANCELED or TIMEOUTED
    echo 'Payment did not complete: ' . $state;
} elseif (PaymentPoller::isCreated($state)) {
    // Nothing is running: the customer came back without paying. Offer the payment again.
    echo 'Payment not started';
} else {
    // Still in progress (or a state this SDK version does not know):
    // show "processing" and let the webhook tell you the outcome.
    echo 'Payment is being processed';
}
```

Treat the order as paid only on `PAID` or `AUTHORIZED` — or on a charge in `SUCCEEDED`, if you
read `getChargeState()` instead. Nothing the browser reports counts.

`PaymentPoller` groups payment states:

| Group | States | Meaning |
|---|---|---|
| Created — `isCreated()` | `CREATED` | Nothing is running: no payment method chosen yet. Neither pending nor terminal — polling will not see it move unless the customer acts |
| Pending — `isPending()` | `PAYMENT_METHOD_CHOSEN` | In progress — keep polling |
| Successful — `isSuccessful()` | `PAID`, `AUTHORIZED` | Completed successfully |
| Failed — `isFailed()` | `CANCELED`, `TIMEOUTED` | Did not complete |

`isTerminal()` is true for the successful and failed states and for the post-success ones
(`REFUNDED`, `PARTIALLY_REFUNDED`). A state the API adds later is in no group: `isPending()` and
`isTerminal()` are both false for it.

> `CREATED` is not pending. A loop `while (PaymentPoller::isPending($state))` stops on it at
> once — which is right after a redirect, where it means the customer did not pay. To wait for
> an outcome, wait for `isTerminal()`, or better, for the webhook.

## Saved cards

A card is saved on your server and charged by the client SDK. The client SDK's card form, mounted
with `flow: 'return-payload'`, hands your page the encrypted card (a JWE) instead of charging.
Your server exchanges it for a permanent card token:

```php
// Needs the card:write scope.
$card = $sdk->tokenizeEncryptedCard($_POST['payload']);

$card->getToken();     // store it against the customer
$card->getMaskedPan(); // '411111******1111'
```

At a later checkout, hand the token to the client together with `id` and `payment_secret`. The
client SDK charges the payment with it as a `CARD_TOKEN` input and handles 3-D Secure, as for a
new card. `getCardDetails()` reads a saved card and `deleteCard()` removes it; both need
`card:read` or `card:write`.

## Charging from the server

Your server may charge the payment itself, for example when it must act on the card before the
charge. The client SDK then returns the encrypted card instead of charging, and your server takes
over two duties the client SDK otherwise performs: sending the browser data, and the 3-D Secure
step. Wallet payments cannot be charged from the server; the client SDK always charges those.

1. The card form, mounted with `flow: 'return-payload'`, returns the JWE.
2. Right before the charge, the client calls the browser SDK's `getBrowserData()` and sends its
   result to your server together with the JWE.
3. Your server charges with an `ENCRYPTED_CARD` input, or with a `CARD_TOKEN` input for a saved
   card, and passes the browser data on unchanged:

```php
use GoPay\Payments\Generated\Model\ChargeState;

$sdk->chargePayment($paymentId, [
    'payment_instrument' => [
        'payment_instrument' => 'PAYMENT_CARD',
        'input' => [
            'input_type' => 'ENCRYPTED_CARD',
            'payload'    => $jwePayload,          // from the card form
        ],
        'browser_data' => $browserData,           // from getBrowserData(), unchanged
    ],
]);

// Returns on SUCCEEDED or ACTION_REQUIRED; throws CHARGE_FAILED / CHARGE_TIMEOUT
$final = $sdk->awaitChargeState($paymentId);

if ($final->getState() === ChargeState::ACTION_REQUIRED) {
    // 3-D Secure required — redirect the customer, right now
    header('Location: ' . $final->getAction()?->getRedirectUrl());
    exit;
}

// No 3-D Secure — the charge went through
echo $final->getState(); // 'SUCCEEDED'
```

> **The browser data must come from the customer's browser.** `getBrowserData()` reads `ip`,
> `user_agent` and `accept_header` from `GET /cards/browser-data`, which reports whatever called
> it. Called from your server, it would return your server's address and headers, and the issuer
> rejects those during 3-D Secure. That is why this SDK has no method for it. Reading them off the
> incoming request is not the way round it either: `ip` does not survive a proxy, and the API
> wants all three from one observation.

The charge runs asynchronously. The response to `chargePayment()` is usually still
`PROCESSING`, and a 3-D Secure step rarely shows up in it — it usually appears when you poll
`GET /payments/{id}/charge` a moment later. So poll straight after the POST until the charge
reaches `SUCCEEDED`, `FAILED` or `ACTION_REQUIRED`, and redirect on `ACTION_REQUIRED` at once.

Only `SUCCEEDED` means the charge went through: `ACTION_REQUIRED` is returned, not raised, and
is not paid. It is returned only while the customer still has a 3-D Secure step to do and the
action carries its redirect URL; once that step is over, `awaitChargeState()` keeps polling until
the charge succeeds or fails. Don't wait for a webhook instead of polling: none is sent for a
3-D Secure step, so a customer whose card wants one is never redirected.

Instead of redirecting yourself, you can hand the step back to the browser SDK: the client
attaches the payment and calls `awaitChargeState()`, which takes the customer through 3-D Secure.

> **Redirect to the 3-D Secure URL immediately.** The redirect URL opens an authentication
> session held open by the customer's bank, and that session has a **short timeout on the bank's
> side**. If the customer does not arrive in time, the bank cancels the authentication and the
> payment fails — there is nothing the SDK or GoPay can do about it, and retrying means starting a
> new payment.
>
> So `getRedirectUrl()` must be followed by the redirect and nothing else. Do not put work
> between the two:
>
> - no order bookkeeping, database writes, invoice generation or stock reservations
> - no confirmation emails or other outbound calls (an unreachable SMTP host alone can burn the
>   window)
> - no "please wait, redirecting…" interstitial, and no meta-refresh or JavaScript timer
> - no handing the URL to a queue, cron or background job to open later
> - no storing it to reuse on a later request — the URL is good for this one attempt, now
>
> All of that belongs **after** the customer comes back, on your `return_url` page or — better,
> because it does not depend on the customer's browser returning at all — in the webhook delivered
> to `notification_url`. See [Confirming the result](#confirming-the-result).

---

## Configuration

```php
use GoPay\Payments\Config;
use GoPay\Payments\Environment;

$config = new Config(
    environment:         Environment::Production, // Environment::Sandbox (default)
    baseUrl:             null,          // override base URL (e.g. staging); null = use environment
    debugLoggingEnabled: false,         // log request/response to error_log (default false)
    onError:             null,          // callable(\Throwable): void — called before throwing (not for webhook-request errors)
    shareableKey:        null,          // shareable key for browser SDK initialisation
    userAgentSuffix:     null,          // e.g. 'MyShop/2.1' — appended to the SDK's User-Agent
);
```

| Parameter | Type | Default | Description |
|---|---|---|---|
| `environment` | `Environment` | `Sandbox` | API environment |
| `baseUrl` | `?string` | `null` | Override the resolved URL (e.g. for staging) |
| `debugLoggingEnabled` | `bool` | `false` | Log to `error_log` |
| `onError` | `?callable` | `null` | Invoked before every exception the SDK throws — except what a webhook request alone can cause (`WebhookInvalid`, `WebhookKeysUnavailable`), see [Webhooks and events](#webhooks-and-events) |
| `shareableKey` | `?string` | `null` | Shareable key for `getBrowserKeys()` |
| `userAgentSuffix` | `?string` | `null` | Appended to `User-Agent: GoPay PHP v4 <version>` — your platform and its version, say. 1–200 printable ASCII characters |

### Request ids

Every request the SDK sends carries ids that GoPay logs with it, so GoPay support can find the
request you ask about:

| Header | Value |
|---|---|
| `X-GoPay-Trace-Id` | New for each HTTP request; a retry after a refreshed token keeps it |
| `X-GoPay-Transaction-Id` | One per SDK call, shared by everything it sends — the token refresh, a retry, the polls of `awaitChargeState()` |
| `X-GoPay-Payment-Session-Id` | The payment ID, on requests about a payment |
| `User-Agent` | `GoPay PHP v4 <version>`, plus `userAgentSuffix` |

Per-request headers cannot replace them. The ids of the request an error came from are on the
exception as `$e->traceId` and `$e->transactionId` — also after a timeout or a network error —
so log them, and quote them when you contact support. Both are null when no request went out
(an invalid argument, no token). A `WebhookKeysUnavailable` raised because the key fetch failed
carries none itself: that request's ids are on the exception it wraps, `$e->getPrevious()`. To send your own ID instead of one per SDK call — your request ID,
say — run the calls inside `withTransactionId()`:

```php
$payment = $sdk->withTransactionId($requestId, function () use ($sdk, $goid, $params, $charge) {
    $payment = $sdk->createPayment($goid, $params);
    $sdk->chargePayment($payment->getId(), $charge);

    return $payment;
});
```

The ID must be 1–64 characters of `A–Z`, `a–z`, `0–9`, `.`, `_` or `-` — what GoPay's log
accepts. Anything else throws `GoPaySdkException` with `InvalidArgument` rather than being
dropped silently.

### Environments

| Environment | Base URL |
|---|---|
| `Environment::Sandbox` | `https://gw.sandbox.gopay.com/gp-gw/api/4.0` |
| `Environment::Production` | `https://gate.gopay.com/gp-gw/api/4.0` |

---

## PSR-18 HTTP client injection

By default, `php-http/discovery` auto-discovers an installed PSR-18 client. You can inject your own:

```php
use GoPay\Payments\GoPayClient;
use GoPay\Payments\Config;

$sdk = new GoPayClient(
    config:          new Config(),
    httpClient:      $myPsr18Client,        // Psr\Http\Client\ClientInterface
    requestFactory:  $myRequestFactory,     // Psr\Http\Message\RequestFactoryInterface
    streamFactory:   $myStreamFactory,      // Psr\Http\Message\StreamFactoryInterface
);
```

---

## API reference

### Authentication

```php
// Authenticate (client_credentials grant)
$sdk->authenticate(string $clientId, string $clientSecret, string $scope): void

// Check if a token is stored
$sdk->isAuthenticated(): bool

// Clear tokens
$sdk->logout(): void

// Store the shareable key for the client SDK
$sdk->setShareableKey(string $key): void

// Return shareable_key + client_id for client SDK init (safe to expose to the client)
$sdk->getBrowserKeys(): array{shareable_key: string, client_id: string}
```

### Payments

```php
// Create a payment session
$sdk->createPayment(string $goid, array $params): PaymentDetails

// Get payment status
$sdk->getPaymentStatus(string $paymentId): PaymentDetails

// Cancel a payment that has not been charged yet (only in CREATED; 409 otherwise)
$sdk->cancelPayment(string $paymentId): void

// Charge from your server — see "Charging from the server"
$sdk->chargePayment(string $paymentId, array $params): PaymentChargeResponse

// Get charge state (poll manually)
$sdk->getChargeState(string $paymentId): PaymentChargeStatusResponse

// Poll charge state until SUCCEEDED or ACTION_REQUIRED (3-D Secure redirect);
// throws on FAILED / timeout. Call it right after chargePayment().
// WARNING: blocks the PHP process — see "Production deployment" below.
$sdk->awaitChargeState(
    string $paymentId,
    int $timeoutSeconds = 30,
    int $pollIntervalMs = 1_000,
): PaymentChargeStatusResponse

// QR payment information (recipient details + base64 QR image)
$sdk->getQrPaymentInfo(string $paymentId, ?string $format = null): QRPaymentDetails
```

### Cards

```php
// Get stored card details
$sdk->getCardDetails(string $cardId): PermanentCardTokenDetails

// Delete a stored card
$sdk->deleteCard(string $cardId): void

// Exchange the encrypted card from the card form for a permanent token (see "Saved cards")
$sdk->tokenizeEncryptedCard(string $payload): PermanentCardTokenDetails
```

### Refunds

Server-side only — `refundPayment` needs the `payment:write` scope, which a payment-scoped
browser token never carries.

```php
// Refund a payment; pass the full amount for a full refund
$sdk->refundPayment(string $paymentId, array $params): RefundDetails

// List all refunds for a payment
$sdk->listRefunds(string $paymentId): list<RefundDetails>

// Get a single refund by its own ID
$sdk->getRefund(string $refundId): RefundDetails

// Poll a refund until it reaches SUCCESS or FAILED
$sdk->awaitRefundState(string $refundId, int $timeoutSeconds = 30, int $pollIntervalMs = 1000): RefundDetails
```

```php
$refund = $sdk->refundPayment($paymentId, ['amount' => 10000]);
echo $refund->getState();   // 'REQUESTED' — refunds are asynchronous

// Poll until it settles; awaitRefundState does the loop for you
$settled = $sdk->awaitRefundState($refund->getId());
echo $settled->getState();  // 'SUCCESS' | 'FAILED'
```

A `FAILED` refund is returned rather than raised — unlike `awaitChargeState()`, which raises on
failure. The refundable amount is untouched, so the caller decides whether to retry.

`amount` is in minor units and must be positive — the API rejects `0` and negative values
with `400`.

A card payment can only be refunded in full at first; a partial refund attempted too early is
rejected with `409`. This is not in the OpenAPI spec — it is the gateway's own rejection,
reproduced against the sandbox, which words it as:

> Partial refund is not allowed for this payment; only a full refund is possible
> (e.g. a card payment before settlement can only be fully reversed)

`RefundDetails` carries `id`, `state`, `amount`, `currency`, `created_at` and `updated_at`.
It has no `payment_id` and no failure reason — the gateway does not return them, so keep
your own mapping if you need to resolve a refund back to its payment.

---

### Payment links

A payment link lets you collect a payment without an integration: you create the link, share
its `url`, and the payment is created when the customer opens it. Server-side only — creating
and disabling a link need the `payment:write` scope, reading one needs `payment:read`.

```php
// Create a link; `payment` is required, `expires_in` (seconds) and `reusable` are optional
$sdk->createPaymentLink(string $goid, array $params): LinkDetails

// Read a link's current settings and state
$sdk->linkStatus(string $goid, string $linkId): LinkDetails

// Disable a link so it can no longer start a new payment
$sdk->disableLink(string $goid, string $linkId): void
```

```php
$link = $sdk->createPaymentLink($goid, [
    'expires_in' => 3600,   // omit for a link that never expires
    'reusable'   => false,  // one-shot; default is true
    'payment'    => [
        'amount'       => 15000,
        'currency'     => 'CZK',
        'order_number' => '2026-00042',
        'customer'     => ['email' => 'payer@example.com'],
        'callback'     => [
            'notification_url' => 'https://yourshop.example.com/gopay/notify',
            'return_url'       => 'https://yourshop.example.com/gopay/return',
        ],
    ],
]);

echo $link->getUrl();   // share this with the customer
echo $link->getId();    // use this on linkStatus() / disableLink()
```

`id` and `url` are two different identifiers and neither can be derived from the other: `id`
is the numeric link ID used by this API, while `url` ends in a random ten-character code that
is the only thing protecting the link.

A **reusable** link (the default) creates a new payment on every visit — and every one of them
carries the same `order_number` and the same `notification_url`, so your shop can receive
notifications for several payments that all look like one order. Check that it tolerates this
before sharing a reusable link.

A **one-shot** link (`reusable => false`) is consumed by the first visit and then keeps
redirecting to the payment it created, so a customer who refreshes or comes back later still
reaches their payment. It cannot be disabled afterwards — `disableLink()` answers `409`,
because the link is already inactive. To stop that payment, cancel the payment itself.

Expiry is evaluated on read: once a link is past its `expires_at`, `linkStatus()` reports
`active: false` with stop reason `EXPIRED` without anything being written first.

`LinkDetails` carries `id`, `url`, `active`, `reusable`, and — once the link is no longer
active — `stop_reason` (`FROM_API`, `USED` or `EXPIRED`). While the link is active,
`getStopReason()` returns `null`. A link that belongs to another eshop answers `404`, not
`403`, so the response does not reveal whether it exists.

---

### Recurrences

A recurrence holds a payment template and creates payments from it. In v4 it is a standalone
entity with its own ID — not something attached to an existing payment, the way v3's
`createRecurrence($paymentId, …)` was. Server-side only: every operation except reading needs
the `payment:write` scope, which a payment-scoped browser token never carries.

```php
// Create a recurrence; returned in state NEW, no payment exists yet
$sdk->createRecurrence(string $goid, array $params): RecurrenceDetails

// Read its current state and the payment it last created
$sdk->recurrenceStatus(string $recId): RecurrenceDetails

// Stop it permanently
$sdk->stopRecurrence(string $recId): void

// Create the first payment — the one the customer pays to activate the recurrence
$sdk->startRecurrence(string $recId, ?array $params = null): PaymentDetails

// Create a further payment, once the recurrence is STARTED
$sdk->recurrenceNext(string $recId, ?array $params = null): PaymentDetails
```

#### Two kinds

The create body is a discriminated union on `type`, and the variants differ by more than that
one field. An **`AUTO`** recurrence carries a `schedule` and GoPay creates the payments itself;
an **`ON_DEMAND`** one must not carry a schedule, because you ask for each further payment with
`recurrenceNext()`.

```php
// AUTO — GoPay creates a payment every month
$recurrence = $sdk->createRecurrence($goid, [
    'type'               => 'AUTO',
    'schedule'           => ['period' => 'MONTH', 'cycle' => 1],
    'recurrence_date_to' => '2027-09-04',
    'payment'            => [
        'amount'       => 1500,
        'currency'     => 'CZK',
        'order_number' => '2025010199',
        'customer'     => ['email' => 'john.doe@example.com'],
        'callback'     => [
            'notification_url' => 'https://yourshop.example.com/gopay/notify',
            'return_url'       => 'https://yourshop.example.com/gopay/return',
        ],
    ],
]);

// ON_DEMAND — no schedule; you call recurrenceNext() when you want the next payment
$recurrence = $sdk->createRecurrence($goid, [
    'type'               => 'ON_DEMAND',
    'recurrence_date_to' => '2027-09-04',
    'payment'            => [ /* same shape, no schedule anywhere */ ],
]);
```

`recurrence_date_to` is required for both and is the last day the recurrence may create a
payment, as a plain `yyyy-MM-dd` date — a value carrying a time is rejected with `400`. It
belongs at the top level, never inside `schedule`. Both variants are `additionalProperties:
false`, so an unknown field at **any** level, including inside `payment.customer`, is a `400`
rather than something the server quietly drops.

#### The lifecycle, and the state names that do not match it

```php
$recurrence = $sdk->createRecurrence($goid, [...]);   // state NEW

$first = $sdk->startRecurrence($recurrence->getId()); // state REQUESTED, not STARTED
header('Location: ' . $first->getGwUrl());            // the customer pays this one

// …once the customer has paid it, the recurrence becomes STARTED
$next = $sdk->recurrenceNext($recurrence->getId());   // 409 before that point
```

`startRecurrence()` creates the first payment and moves the recurrence to **`REQUESTED`**, not
`STARTED`. It becomes `STARTED` only once the customer has actually paid that first payment.
For the whole window in between, `recurrenceNext()` answers `409` — so code that starts a
recurrence and immediately asks for the next payment gets a conflict, not a payment. Calling
`startRecurrence()` again while the first payment is in flight also answers `409`.

#### Per-payment overrides

`startRecurrence()` and `recurrenceNext()` both take an optional body that overrides the stored
template for that one payment: `amount`, `order_number`, `order_description`,
`additional_params`, `customer` and `callback`.

```php
$payment = $sdk->recurrenceNext($recId, [
    'amount'       => 2500,                      // this instalment only
    'order_number' => '2026-00042',
    'customer'     => ['first_name' => 'Jane'],  // merged, not replaced
]);
```

`customer` is merged field by field rather than replaced, so a partial one is fine — it may
omit `email`, even though the shared `Customer` schema requires one. An unknown field
anywhere in the override is a `400`.

> **An empty nested object needs `(object) []`, not `[]`.** PHP cannot tell an empty map from
> an empty list, so `['customer' => []]` is encoded as `{"customer":[]}` and the gateway
> answers `400` — *Cannot deserialize value of type Customer from Array value*. The SDK
> coerces the **top level** of a request body to an object for you, so `startRecurrence($id, [])`
> is fine, but it deliberately stops there: coercing recursively would turn a legitimately
> empty list such as `additional_params` into `{}`. Where you genuinely want an empty object,
> say so:
>
> ```php
> $sdk->startRecurrence($recId, ['customer' => (object) []]);   // {"customer":{}}  → 201
> $sdk->startRecurrence($recId, ['customer' => []]);            // {"customer":[]}  → 400
> ```
>
> In practice an empty `customer` overrides nothing, so omitting the key entirely is usually
> what you want.

#### Stopping

`stopRecurrence()` answers `204` and moves the recurrence to `STOPPED` with `stop_reason`
`CANCELLED_VIA_API`. It cannot be undone: a second stop answers `409`, and so does starting a
stopped recurrence. Payments the recurrence already created are unaffected — cancel or refund
those individually.

`RecurrenceDetails` carries `id`, `type`, `state`, `recurrence_date_to`, `payment`, plus
`schedule` for an `AUTO` recurrence and `stop_reason` once it is `STOPPED` (`RECURRENCE_EXPIRED`,
`CARD_EXPIRED`, `CANCELLED_VIA_API`, `CANCELLED_VIA_BACKOFFICE`, `CANCELLED_BY_GOPAY` or
`UNKNOWN`). While it is still running, `getStopReason()` returns `null`.

`getPayment()` returns a `RecurrencePayment`, not a `PaymentDetails`. Before the recurrence is
started it is the stored template, so `id`, `state`, `gw_url` and `payment_secret` are all
`null` and only fill in once a payment exists.

A recurrence ID that is well-formed but does not exist answers `404`; one that is not a valid
ID at all answers `400`.

> **`RecurrenceState::_NEW`, with an underscore.** `new` is a reserved word in PHP, so the
> generated constant for the `NEW` state is `_NEW`. Only the PHP constant is affected — the
> value on the wire is the plain string `NEW`.

### Webhooks and events

GoPay sends a webhook — a signed `POST` to the URL configured for the eshop — when something
happens to a payment, refund, link, recurrence or saved card. The same events can be read back
for 30 days.

| Operation | Scope |
|---|---|
| `verifyWebhook()`, `getWebhookPublicKeys()` | `shared:read` — for the signing keys |
| `listEvents()`, `getEvent()`, `iterateEvents()` | `event:read` |

```php
use GoPay\Payments\Exception\ErrorCode;
use GoPay\Payments\Exception\GoPaySdkException;
use GoPay\Payments\Generated\Model\PaymentPaidEvent;

$sdk->authenticate($clientId, $clientSecret, 'shared:read payment:read');

try {
    $event = $sdk->verifyWebhook(
        file_get_contents('php://input'),          // the body exactly as received
        $_SERVER['HTTP_X_GOPAY_SIGNATURE'] ?? null, // or $request->getHeader('X-GoPay-Signature')
    );
} catch (GoPaySdkException $e) {
    // Not from GoPay (4xx): a retry would carry the same bytes.
    // Keys unavailable (5xx): the webhook was not checked, and GoPay delivers it again.
    http_response_code($e->errorCode === ErrorCode::WebhookKeysUnavailable ? 503 : 400);
    exit;
}

if ($event instanceof PaymentPaidEvent) {
    $paymentId = $event->getData()->getPaymentId();
    // Webhooks can arrive twice and out of order: key your processing on $event->getId(),
    // and read the payment's current state rather than trusting the event's order.
}
http_response_code(204);
```

- **Pass the raw body.** The signature covers the bytes GoPay sent. A body decoded and encoded
  again — by a framework's JSON middleware, say — no longer verifies.
- **Each event is the model of its `type`** — `PaymentPaidEvent`, `RefundSucceededEvent`,
  `CardDeletedEvent`, … — with the IDs in `getData()`. A type GoPay adds after your SDK version
  arrives as an `UnknownEvent` (its `getData()` is the decoded JSON), not as an error: ignore it.
- **The keys are fetched once and kept by `kid`** for the life of the `GoPayClient`, refetched
  after an hour or when a webhook names a key not seen yet — at most once every 10 seconds, and a
  failed refresh is tried again after those 10 seconds. With PHP-FPM, a client built per request
  fetches them per webhook.
- **`onError` hears neither `WebhookInvalid` nor `WebhookKeysUnavailable`**: anyone who can reach
  your endpoint can cause both. It does hear a failed fetch of the keys, once per attempt.

```php
// One page, newest first; filters: type, related_type + related_id, occurred_after,
// occurred_before (DateTimeInterface or RFC 3339), max_items (1–100)
$page = $sdk->listEvents($goid, ['type' => 'payments.*', 'max_items' => 50]);
$page->getItems();       // list of events
$page->getNextPageUrl(); // null on the last page

// Every matching event, page by page
foreach ($sdk->iterateEvents($goid, ['related_type' => 'payments', 'related_id' => $paymentId]) as $event) {
    echo $event->getType(), ' ', $event->getOccurredAt()->format(DATE_ATOM), PHP_EOL;
}

$event = $sdk->getEvent($goid, $eventId);
$keys  = $sdk->getWebhookPublicKeys(); // JWK Set, for verifying somewhere else
```

`iterateEvents()` follows `next_page_url` through the base URL the client was configured with,
taking only its query: the access token never goes to a host the response names.

---

## Response objects

All API methods return typed objects. Use the provided getters to access fields:

```php
$payment = $sdk->createPayment($goid, [...]);
echo $payment->getId();     // unique payment ID
echo $payment->getState();  // 'CREATED', 'PAID', etc.
echo $payment->getAmount(); // amount in minor units (int)

$charge = $sdk->chargePayment($payment->getId(), [...]);
echo $charge->getState(); // usually 'PROCESSING' — not the outcome yet, see below

$final = $sdk->awaitChargeState($payment->getId());
echo $final->getState();                    // 'SUCCEEDED' or 'ACTION_REQUIRED'
echo $final->getAction()?->getRedirectUrl(); // 3-D Secure URL on ACTION_REQUIRED, otherwise null

$card = $sdk->tokenizeEncryptedCard($jwePayload);
echo $card->getToken();     // permanent card token for future charges
echo $card->getMaskedPan(); // '411111******1111'
```

### QR payment flow

```php
// 1. Create the payment session (same as any other payment)
$payment = $sdk->createPayment($goid, [
    'amount'       => 1990,
    'currency'     => 'CZK',
    'order_number' => 'ORDER-001',
    'customer'     => ['email' => 'customer@example.com'],
    'callback'     => [
        'notification_url' => 'https://yourshop.com/notify',
        'return_url'       => 'https://yourshop.com/return',
    ],
]);

// 2. Retrieve QR code and recipient details
$qr = $sdk->getQrPaymentInfo($payment->getId());         // 'png' (default) or 'svg'
$imageBase64 = $qr->getQrCode();      // base64-encoded image

// 3. Render to the customer
echo '<img src="data:image/png;base64,' . $imageBase64 . '" alt="QR payment">';
echo 'Amount: ' . $qr->getAmount() . ' ' . $qr->getCurrency();

// 4. Learn that the customer paid from the payments.paid webhook — see "Webhooks and events".
//    A transfer can take a while to be credited, and the payment does not say it is in
//    progress meanwhile: today it stays CREATED until the money arrives. Polling, if you must,
//    waits for a terminal state, not for isPending() to turn false.
use GoPay\Payments\PaymentPoller;
$deadline = time() + 600;
do {
    sleep(10);
    $state = $sdk->getPaymentStatus($payment->getId())->getState();
} while (!PaymentPoller::isTerminal($state) && time() < $deadline);

echo PaymentPoller::isSuccessful($state) ? 'Paid' : 'Not paid yet';
```

---

## Error handling

All SDK methods throw on error:

| Exception | When |
|---|---|
| `GoPaySdkException` | Config errors, auth failures, timeout, argument errors |
| `GoPayHttpException` | Non-2xx API responses (status + body available) |

```php
use GoPay\Payments\Exception\GoPaySdkException;
use GoPay\Payments\Exception\GoPayHttpException;
use GoPay\Payments\Exception\ErrorCode;

try {
    $payment = $sdk->createPayment($goid, $params);
} catch (GoPayHttpException $e) {
    echo $e->status;  // e.g. 422
    var_dump($e->body); // decoded JSON or raw string
    echo $e->traceId, ' ', $e->transactionId; // quote these to GoPay support
} catch (GoPaySdkException $e) {
    echo $e->errorCode->value; // e.g. 'AUTH_TOKEN_MISSING'
    echo $e->getMessage();
    echo $e->traceId ?? 'no request went out';
    // A WebhookKeysUnavailable after a failed key fetch carries no ids itself:
    // they are on the failure it wraps, $e->getPrevious().
}
```

### Error codes (`ErrorCode` enum)

| Code | Meaning |
|---|---|
| `AuthTokenMissing` | No token, and no client credentials to fetch one or the API refused them; call `authenticate()` |
| `AuthRefreshFailed` | Token refresh HTTP error |
| `AuthInvalidResponse` | Token response missing required fields |
| `AuthCredentialsMissing` | No stored client credentials |
| `AuthUnauthorized` | Still 401 after token refresh, typically a missing scope. Later calls fail with `AuthTokenMissing` until `authenticate()` runs again |
| `NetworkError` | Transport-level failure, including timeouts |
| `ChargeTimeout` | `awaitChargeState()` or `awaitRefundState()` timed out |
| `ChargeFailed` | Charge reached FAILED state |
| `UnexpectedResponse` | API responded with an unexpected body shape, or a value the SDK's model does not know |
| `WebhookInvalid` | `verifyWebhook()`: not a webhook GoPay signed — answer 4xx. Not passed to `onError` |
| `WebhookKeysUnavailable` | `verifyWebhook()`: the webhook was not checked — answer 5xx so GoPay retries. Either the signing keys could not be loaded (the failure is `getPrevious()`, with its request's ids), or the webhook names a `kid` the SDK does not have and the keys were fetched less than 10 seconds ago (no previous exception) |
| `InvalidConfig` | Bad configuration |
| `InvalidArgument` | Empty required argument |

### `onError` callback

```php
$sdk = new GoPayClient(new Config(
    onError: function (\Throwable $e): void {
        // Fires before every throw — use for logging/monitoring. Not for WebhookInvalid or
        // WebhookKeysUnavailable: anyone who can reach your webhook endpoint can cause those.
        $logger->error('GoPay error', ['exception' => $e]);
    },
));
```

---

## Production deployment

### Token caching

`GoPayClient` stores the OAuth2 access token in memory inside a single instance.
In conventional PHP-FPM / mod_php deployments **each HTTP request is a new process**,
so every `new GoPayClient(...)` + `authenticate()` call makes a fresh round-trip to
the GoPay token endpoint (typically 50–200 ms).

Tokens are valid for several minutes. To avoid re-fetching on every request, store
the raw token in a shared cache (APCu, Redis, Memcached) and restore it before
making API calls:

```php
use GoPay\Payments\GoPayClient;
use GoPay\Payments\Config;
use GoPay\Payments\Environment;

function getGoPayClient(): GoPayClient {
    $cacheKey = 'gopay_token_' . md5(CLIENT_ID . SCOPE);
    $sdk = new GoPayClient(new Config(environment: Environment::Production));

    $cached = apcu_fetch($cacheKey, $success);
    if ($success && is_array($cached)) {
        // pseudo-code — getHttp() is not yet public; see note below
        // $sdk->getHttp()->getTokenStore()->setToken($cached['token'], $cached['expires_in']);
        // $sdk->getHttp()->getTokenStore()->setClientCredentials(CLIENT_ID, CLIENT_SECRET, SCOPE);
    } else {
        $sdk->authenticate(CLIENT_ID, CLIENT_SECRET, SCOPE);
    }

    return $sdk;
}
```

> A first-class `TokenCacheInterface` (injectable into `Config`) is planned for a future
> release. Until then, the pattern above or a singleton per worker process is the
> recommended approach.

### `awaitChargeState` / `awaitRefundState` in web contexts

`awaitChargeState()` and `awaitRefundState()` both `usleep()` in a loop and **block the PHP
worker process** until the state is decided — at most `$timeoutSeconds` (default 30 s). Under
concurrent load this can exhaust the worker pool.

**Charges from your server: poll in the request that charged.** This applies only when your
server charges (see [Charging from the server](#charging-from-the-server)); the client SDK polls
its own charges. The 3-D Secure redirect URL only becomes known by
polling, and the customer has to be sent there while the bank's authentication session is
still open, so `awaitChargeState()` belongs in the same request as `chargePayment()`. It
returns as soon as the charge succeeds or asks for 3-D Secure — usually within a few seconds. Size the
worker pool for that, rather than moving the poll to a webhook: no notification is sent for a
3-D Secure step.

**Refunds and the final payment outcome: prefer the webhook-driven pattern** for production
web servers:

1. GoPay POSTs a notification to your `notification_url`.
2. Your handler calls `getPaymentStatus()` — or `getRefund()` for a refund — once and records
   the result.
3. Return HTTP 200 immediately.

Use `awaitRefundState()` only in CLI scripts or environments with ample worker headroom.

---

## Examples

Runnable scripts in [`examples/`](examples/) demonstrate the full payment flow against the GoPay
sandbox. See [`examples/README.md`](examples/README.md) for setup and usage.

---

## Development

```bash
# Run all checks (code style + PHPStan + tests)
composer ci

# Individual steps
composer cs          # php-cs-fixer check
composer cs:fix      # auto-fix code style
composer phpstan     # PHPStan level 10
composer test        # PHPUnit
```

### Regenerating model classes

The PHP model classes in `src/Generated/` are auto-generated from the GoPay OpenAPI spec. To regenerate them:

```bash
# Requires Docker (no local Java/Node needed).
# SPEC_SOURCE is required — the OpenAPI spec to generate from, either a URL or a local path.
SPEC_SOURCE='<url-or-path>' composer codegen
```

This reads the spec from `SPEC_SOURCE` (a URL or a local path — see `scripts/codegen.sh`), strips the mock server entry the feed injects, runs the OpenAPI generator in Docker, and copies the output into `src/Generated/`. Review the diff before committing — in particular check that the namespace (`GoPay\Payments\Generated\Model`) and `ModelInterface` compatibility are preserved.

Do **not** edit files in `src/Generated/` by hand. If a model class is wrong, fix the upstream spec.

---

## License

MIT
