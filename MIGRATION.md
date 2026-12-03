# Migration Guide: `gopay/payments-sdk-php` (API v3) → `gopaycommunity/gopay-php-api-v4` (API v4)

This SDK (`gopaycommunity/gopay-php-api-v4` 1.x) targets the GoPay Payments API **v4**. It has no
source-level compatibility with the API v3 SDK, `gopay/payments-sdk-php`.

---

## Upgrading within 1.x

Changes inside `gopaycommunity/gopay-php-api-v4` 1.x that can need a change in your code. The
rest of this guide is about moving from the API v3 SDK.

### After 1.7.0

#### No wallet methods, no shareable-key fallback

The client SDK charges a payment, wallets included, so the server SDK no longer has
`getGooglePayInfo()`, `getApplePayInfo()` and `validateApplePayMerchant()`. Google Pay and Apple
Pay run in the browser SDK and the iOS and Android SDKs.

A request without a bearer token used to go out with Basic `client_id:shareable_key`. Now the
SDK fetches a new token first when `authenticate()` has stored client credentials, for example
after an earlier token refresh failed. Without client credentials the request fails with
`AUTH_TOKEN_MISSING`: call `authenticate()` first. It fails the same way after the API refused
the credentials or the scope (`AUTH_UNAUTHORIZED`, or a token refresh answered with HTTP 400, 401
or 403), until `authenticate()` runs again. The shareable key is still what
`getBrowserKeys()` hands to the client SDK.

### 1.7.0

#### `PaymentPoller::isPending()` is false for `CREATED`

`CREATED` means no payment method has been chosen yet: nothing is running. It used to count as
pending. It is now a group of its own, `PaymentPoller::isCreated()`, neither pending nor
terminal. `isTerminal()` now lists the final states instead of returning `!isPending()`, so a
state the API adds later is in no group at all.

A loop that waits on `isPending()` stops on `CREATED` at once. Before 1.7.0 the same loop kept
polling a `CREATED` payment until the customer paid, or forever:

```php
do {
    sleep(2);
    $state = $sdk->getPaymentStatus($paymentId)->getState();
} while (PaymentPoller::isPending($state));
```

Decide what the loop waits for:

- **The customer is back from 3DS or the gateway.** The loop is right as it is: `CREATED` now
  means they did not pay. Branch on `PaymentPoller::isCreated($state)` after it, next to
  `isSuccessful()` and `isFailed()`, and offer the payment again.
- **You wait for the outcome**, a QR payment for instance, which stays `CREATED` until the
  transfer is credited. Wait for the `payments.paid` webhook, or poll for a terminal state with
  a deadline:

```php
$deadline = time() + 600;
do {
    sleep(10);
    $state = $sdk->getPaymentStatus($paymentId)->getState();
} while (!PaymentPoller::isTerminal($state) && time() < $deadline);
```

#### `return_url` is gone from charge responses

`PaymentChargeResponse` and `PaymentChargeStatusResponse` no longer have `getReturnUrl()` and
`setReturnUrl()`. The gateway never returned a value there, so the getter always gave `null`, and
the field is gone from the API description. Where the customer goes back to is the
`callback.return_url` you pass to `createPayment()`: take it from your own records, keyed by the
payment ID.

---

## Silently upgradeable — no consumer code change needed

| Change | Why it's invisible |
|---|---|
| `createPayment`: goid moves from body to URL path | Already auto-injected from config in the API v3 SDK |
| `getStatus`: `/payments/payment/{id}` → `/payments/{id}` | Pure internal path change |
| `getQrPayment`: path + `/info` suffix | Pure internal path change |
| `getCardDetails` / `deleteCard`: `/payments/cards/` → `/cards/tokens/` | Pure internal path change |
| OAuth2 token endpoint | Same `/oauth2/token` path, same grant type |

---

## Hard breaking changes

### 1. Gateway URL must change (consumer-facing)

```php
// API v3 SDK
new Config(['gatewayUrl' => 'https://gw.sandbox.gopay.com/api']);

// this SDK (API v4)
new GoPayClient(new Config(environment: Environment::Sandbox));
// baseUrl: 'https://gw.sandbox.gopay.com/gp-gw/api/4.0'
```

Every consumer must update their initialization config.

### 2. Payment flow changed: the client SDK charges the payment

```php
// API v3 SDK — redirect-based
$payment = $gopay->createPayment([...]);
header('Location: ' . $payment->json['gw_url']); // REDIRECT the customer

// this SDK (API v4) — your server creates the payment, a client SDK charges it
$payment = $sdk->createPayment($goid, [...]);

// Hand id and payment_secret to the client from your own authenticated endpoint,
// never in a URL. The browser SDK (or the iOS / Android SDK) attaches the payment,
// takes the card or the wallet, charges it and runs 3-D Secure.
echo json_encode([
    'paymentId'     => $payment->getId(),
    'paymentSecret' => $payment->getPaymentSecret(),
]);

// On the return_url page, confirm the outcome with one read under your own token.
// Resolve the payment from your own order record, not from an ID in the URL.
$state = $sdk->getPaymentStatus($orders->paymentIdFor($_GET['order']))->getState();
$paid = \GoPay\Payments\PaymentPoller::isSuccessful($state); // PAID or AUTHORIZED
```

`gw_url` is still GoPay's hosted gateway, offering every method the eshop has enabled. Redirect
there deliberately when you want the hosted integration instead of your own checkout — not in
addition to it. Either way `getPaymentStatus()` reports the final state.

Your server can still charge a card itself (`chargePayment()` with an `ENCRYPTED_CARD` or
`CARD_TOKEN` input), but then it must pass on browser data collected in the customer's browser
and send the customer to 3-D Secure itself. See
[Charging from the server](README.md#charging-from-the-server).

The server SDK has no wallet methods: Google Pay and Apple Pay run in the client SDK.

### 3. `urlToEmbedJs()` is removed

The embed.js concept is gone in v4. Use the browser SDK iframe instead.

### 4. Refunds are a separate resource

`refundPayment()` still exists but neither its signature nor its return type survives, and
`getHistoryRefunds()` is gone entirely. Both need consumer changes.

```php
// API v3 SDK — refund described by a nested EET-era payload, returns the payment
$gopay->refundPayment($paymentId, ['amount' => 1000]);
$gopay->getHistoryRefunds($paymentId);

// this SDK (API v4) — refund is its own resource with its own ID
$refund = $sdk->refundPayment($paymentId, ['amount' => 1000]); // RefundDetails
$refund->getId();                    // refund ID, not the payment ID
$refund->getState();                 // REQUESTED → SUCCESS | FAILED (asynchronous)

$sdk->listRefunds($paymentId);       // list<RefundDetails>
$sdk->getRefund($refund->getId());   // read one refund back
```

The `201` response only means the refund was accepted — poll `getRefund()` until the state
leaves `REQUESTED`. `RefundDetails` carries no `payment_id`, so keep your own mapping if you
need to resolve a refund back to its payment.

### 5. Recurrences are standalone entities

`createRecurrence()` still exists but nothing about it survives: in v3 a recurrence was created
on top of an existing payment, in v4 it is its own resource with its own ID, created against
the eshop and holding a payment template of its own.

```php
// API v3 SDK — recurrence attached to a payment that already exists
$gopay->createRecurrence($paymentId, [...]);

// this SDK (API v4) — recurrence created against the eshop, no payment yet
$recurrence = $sdk->createRecurrence($goid, [
    'type'               => 'ON_DEMAND',    // or 'AUTO' with a 'schedule'
    'recurrence_date_to' => '2027-09-04',
    'payment'            => [ /* the template every payment is created from */ ],
]);

$first = $sdk->startRecurrence($recurrence->getId());  // creates the first payment
$next  = $sdk->recurrenceNext($recurrence->getId());   // each further payment
$sdk->stopRecurrence($recurrence->getId());
```

Creating a recurrence no longer charges anything: it stores a template and nothing else. The
first payment is created by `startRecurrence()`, and the recurrence only becomes `STARTED` once
the customer has paid it — `recurrenceNext()` answers `409` until then. See
[Recurrences](README.md#recurrences) in the README for the full state machine.

---

## Methods removed — no v4 equivalent

These 9 methods are gone in v4. They will throw HTTP 404 if called against the v4 API.

| API v3 SDK method | v3 endpoint | v4 status |
|---|---|---|
| `refundPaymentEET` | `POST /payments/payment/{id}/refund` | ✗ EET abolished Jan 2023, no v4 equivalent |
| `captureAuthorization` / `captureAuthorizationPartial` | `POST /payments/payment/{id}/capture` | ✗ |
| `voidAuthorization` | `POST /payments/payment/{id}/void-authorization` | ✗ |
| `getPaymentInstruments` / `getPaymentInstrumentsAll` | `GET /eshops/eshop/{goid}/payment-instruments/...` | ✗ |
| `getAccountStatement` | `POST /accounts/account-statement` | ✗ |
| `getEETReceiptByPaymentId` / `findEETReceiptsByFilter` | `GET/POST /eet-receipts` | ✗ (EET abolished Jan 2023) |

Consumers using only `createPayment` + `getStatus` + basic card management have minimal migration
work: update the config, and hand the payment's `id` and `payment_secret` to a client SDK, which
charges it (section 2 above).
Consumers using the listed methods need to remove those calls — there is no v4 equivalent.

---

## New in v4

| Method | Description |
|---|---|
| `chargePayment($id, $params)` | Charge a payment from your server with an encrypted card or a saved card token. Wallets only a client SDK charges |
| `getChargeState($id)` | Poll the outcome of a charge (REQUESTED → PROCESSING → SUCCEEDED / FAILED / ACTION_REQUIRED) |
| `awaitChargeState($id)` | Synchronous poll loop until SUCCEEDED or ACTION_REQUIRED (3-D Secure redirect), for a charge from your server |
| `getBrowserKeys()` | Return shareable_key + client_id for browser SDK initialisation |
| `tokenizeEncryptedCard($jwePayload)` | Save a card: exchange the card form's encrypted card for a permanent token |
| `listRefunds($id)` | List every refund issued against a payment |
| `getRefund($refundId)` | Read a single refund by its own v4 refund ID |
| `awaitRefundState($refundId)` | Synchronous poll loop until a refund settles (SUCCESS/FAILED) |
| `recurrenceStatus($recId)` | Read a recurrence and the payment it last created |
| `startRecurrence($recId, ...)` | Create the first payment of a recurrence |
| `recurrenceNext($recId, ...)` | Create a further payment from a started recurrence |
| `stopRecurrence($recId)` | Stop a recurrence permanently |
