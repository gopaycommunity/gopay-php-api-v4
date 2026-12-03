# gopay-php-api-v4 — CLAUDE.md

## Project

GoPay Payments API v4 — PHP server-side SDK. Mirrors the JavaScript reference SDK at
`../gp-gw-js-sdk` (sdk/ = server). The PHP server creates the payment and confirms its outcome;
a GoPay client SDK (browser, iOS, Android) charges it, wallets included. Charging from the server
is the alternative, never the default.

## Model classes — generated

The model DTOs in `src/Generated/Model/` are **auto-generated** from the GoPay OpenAPI spec
(`https://api-docs.gopay.com/spec/en/payments.yaml`). They implement
`GoPay\Payments\Generated\Model\ModelInterface`. `HttpClient::deserialize()` calls
`ObjectSerializer::deserialize($data, $type)` directly.

Run `SPEC_SOURCE='<url-or-path>' composer codegen` to regenerate (requires Docker — image
`openapitools/openapi-generator-cli:v7.9.0`). `SPEC_SOURCE` is required and the script exits
without it; see *The "next spec", and the two ways to get it* below for what to pass. Config
lives in `openapitools.json`. The script vendors the spec into `spec/payments.yaml`, generates
into `.codegen-tmp/`, and copies `lib/Model/*`, `ObjectSerializer.php`, `ModelInterface.php`
and `HeaderSelector.php` into `src/Generated/`. Review the diff before
committing — in particular check that the namespace (`GoPay\Payments\Generated\Model`) and
`ModelInterface` compatibility are preserved.

Do **not** edit files in `src/Generated/` by hand. If a model class is wrong, fix the upstream spec.

### The "next spec", and the two ways to get it

The URL above (`api-docs.gopay.com`) is the **published** reference and the URL stamped into
every generated file's header. It is not where `composer codegen` fetches from. Models are
generated from the **next spec** — the upcoming version of the API spec, ahead of what the
published docs show — which comes from one of two places:

1. **GoPay's internal pre-release feed.** GoPay serves the next spec from an internal
   environment: `https://payments-api.beta.gopay.com/spec/en/payments.yaml`. Reachable only
   from inside GoPay (the host resolves to a private address behind an internal load
   balancer), and shut down overnight and at weekends, so a 404 or timeout out of hours is
   expected rather than an outage.
2. **Sideload from the API spec repo.** Check the spec repo out at the commit you want and
   point codegen at the local file — use this when the internal environment is unavailable,
   or when you need models generated against one specific spec commit.

`scripts/codegen.sh` takes the source as `SPEC_SOURCE`, a URL or a local path:

```bash
SPEC_SOURCE=https://payments-api.beta.gopay.com/spec/en/payments.yaml composer codegen
SPEC_SOURCE=../gopay-payments-api-v4/spec/en/payments.yaml composer codegen
```

Codegen stages the spec to a temporary file, strips the Prism mock server the feed injects as
`servers[0]`, and only then moves it onto `spec/payments.yaml` — so an interrupted download or a
failed strip leaves the vendored spec untouched rather than half-written or still carrying the
mock host. It fails rather than generate if a mock reference survives the strip. The mock server
itself is fine and stays where it runs — it backs "Try It" in the Elements docs UI — it just must
never reach a vendored spec file, which `composer require` ships to every consumer.

It also refuses to clear `src/Generated/` unless the generator actually produced `lib/Model`:
the generator can exit 0 having written nothing, and clearing first in that case empties the
directory while still reporting success.

**Never pass `spec/payments.yaml` itself as `SPEC_SOURCE`.** The vendored copy lags the feed,
so regenerating from it silently rolls the models back. It is an output, not a source.

### This file is the only place the internal hostname belongs

The word "beta" in that hostname names the environment the spec is authored on. It says
nothing about the maturity of Payments API v4 or the stability of this SDK, both of which are
GA — but nobody outside GoPay can tell that apart, and nobody outside GoPay can reach the host
to find out, so to an integrator it reads as a product-status warning on the thing they are
about to integrate.

This repo is mirrored to public `gopaycommunity/gopay-php-api-v4` and `composer require` ships
the entire working tree, so keep the hostname in this file and nowhere else — not in
`README.md`, `MIGRATION.md`, `CHANGELOG.md`, `src/`, `scripts/` (hence `SPEC_SOURCE`), and above
all not in **commit subjects**: semantic-release copies every `fix:`/`feat:` subject verbatim into the
public `CHANGELOG.md`.

### Commit convention for spec updates

When a change comes from a new spec, the subject is:

```
fix: update api from next spec GPOMA-xxxx
```

Say that and nothing about where the bytes came from — not the hostname, not which of the two
sources was used, not "beta".

The entire `src/Generated/` directory is **excluded from PHPStan** analysis (see `phpstan.neon`).
PHPStan still reads the class definitions for type inference in analysed files, it just doesn't
check the Generated files themselves for level-10 violations.

## Quality checks

```bash
composer ci
```

This runs in order: `cs` (php-cs-fixer), `phpstan`, `test` (phpunit). Run it before every commit:
the pre-commit hook (captainhook) only checks PHP syntax, and the commit-msg hook only checks the
message format and the GPOMA key.

Individual steps:
```bash
composer cs          # check code style
composer cs:fix      # auto-fix code style
composer phpstan     # static analysis (level 10, PHP 8.1)
composer test        # run unit tests
```

## Architecture

```
src/
├── GoPayClient.php          ← flat public API (one class, all methods)
├── Config.php               ← readonly VO: environment, baseUrl, debugLoggingEnabled, onError, shareableKey
├── Environment.php          ← backed enum: Sandbox / Production
├── Exception/
│   ├── ErrorCode.php        ← backed enum of machine-readable error codes
│   ├── GoPaySdkException.php ← lifecycle / config errors
│   └── GoPayHttpException.php ← non-2xx API responses
├── Http/
│   ├── HttpClient.php       ← PSR-18 wrapper, auth, error mapping, DTO deserialization
│   ├── AuthHandler.php      ← token injection, proactive refresh, 401 retry
│   ├── Correlation.php      ← User-Agent, X-GoPay-Trace/Transaction/Payment-Session-Id, transaction scope
│   ├── TokenStore.php       ← in-memory token + credential store
│   └── RequestOptions.php   ← per-request overrides
├── Module/
│   ├── AuthApi.php          ← authenticate / isAuthenticated / logout / setShareableKey / getBrowserKeys
│   ├── PaymentsApi.php      ← createPayment / chargePayment / getPaymentStatus / …
│   ├── CardsApi.php         ← getCardDetails / deleteCard / tokenizeEncryptedCard
│   ├── RefundsApi.php       ← refundPayment / listRefunds / getRefund / awaitRefundState
│   ├── LinksApi.php         ← createPaymentLink / linkStatus / disableLink
│   ├── RecurrencesApi.php   ← createRecurrence / recurrenceStatus / stopRecurrence / startRecurrence / recurrenceNext
│   ├── EventsApi.php        ← listEvents / getEvent / iterateEvents
│   └── WebhooksApi.php      ← verifyWebhook / getWebhookPublicKeys, signing-key cache by kid
├── Event/
│   ├── EventFactory.php     ← hand-written dispatch of an event onto the model of its `type`
│   ├── EventPage.php        ← one page of listEvents
│   └── UnknownEvent.php     ← a type added after this SDK version (not an error)
├── Webhook/                 ← detached JWS (X-GoPay-Signature), JWK → OpenSSL key via hand-built DER
└── Generated/               ← generated from OpenAPI spec (PHPStan-excluded from analysis)
    ├── ObjectSerializer.php
    ├── HeaderSelector.php
    └── Model/               ← PaymentDetails, PaymentChargeResponse, ChargeAction, …
        └── ModelInterface.php
```

## Events: never deserialize `Event` or `EventList` directly

openapi-generator 7.9.0 flattens the `Event` oneOf into one class whose `data` is the last
variant's type (`CardEventData`), and the spec has no discriminator (each variant's `type` is the
whole `Event-Type` enum). `ObjectSerializer` would also throw on a `type` added after the
release, sinking a whole page. Decode to `stdClass` and go through `Event\EventFactory`, which
maps `type` onto the variant class and returns `UnknownEvent` for an unknown one. A new event
type in the spec means a new line in `EventFactory::MODELS`.

## `gw_url` — GoPay's hosted gateway, not a redirect target in the client SDK checkout

`createPayment()` returns a `gw_url` field. **Do not redirect to it as part of the client SDK
checkout** (`createPayment()` → `id` + `payment_secret` to a client SDK, which charges), nor
before a charge from the server (`chargePayment()`).

`gw_url` is the address of GoPay's **full hosted payment gateway**, offering the customer
every payment method the eshop has enabled, with GoPay driving the payment while they are on
it. It is **not** an escape hatch into v3 and **not** a fallback for methods v4 is missing —
that framing is wrong and has been corrected in the spec repo; do not reintroduce it here.
The reason not to send the customer there by default is that the gateway **cannot be embedded
in the merchant's own checkout**: it is a destination the customer is sent to. Driving the
payment inside the merchant's own UI is what the checkout integration is for, and that today
covers card, Google Pay, Apple Pay and QR payments and is being extended, while the gateway
already has everything.

Either way the payment stays fully v4-observable: once the customer completes it,
`getPaymentStatus($paymentId)` reports the final state exactly as it would for a payment
charged directly through v4. Don't present `gw_url` as unsafe or legacy in generated
examples — it is a supported integration in its own right, not dead code to avoid. The only
rule is to drive one or the other for a given payment attempt, never both. The same nuance
applies to the JavaScript SDK.

## Client SDK coordination

The client SDK charges the payment. The PHP server's part of the checkout:

1. `getBrowserKeys()` → `client_id` + `shareable_key` for the client SDK's initialisation.
2. `createPayment()` → `id` + `payment_secret` to the client over the merchant's own
   authenticated channel. The client SDK attaches the payment and charges it (`flow: 'direct-charge'`
   in the browser) and runs 3-D Secure.
3. On `return_url`, one `getPaymentStatus()` (or `getChargeState()`) read under the server's
   token. The webhook is the authoritative signal.

The server SDK has no wallet methods and no shareable-key auth. Without a bearer token a request
fetches one first when client credentials are stored (a failed refresh clears only the token),
and fails with `AUTH_TOKEN_MISSING` when there are none or the API refused them
(`TokenStore::reject()`, until `authenticate()` runs again). A saved card is created on the server with
`tokenizeEncryptedCard($jwe)` from the card form's `return-payload` result, and the token goes
back to the client, which charges it. A charge from the server (`chargePayment()` with
`ENCRYPTED_CARD` or `CARD_TOKEN`) needs `browser_data` from the browser SDK's `getBrowserData()`,
unchanged, and an immediate 3-D Secure redirect.

## v3 → v4 migration

See `MIGRATION.md`. The SDK is v4-only — no source-level compat with the API v3 SDK, `gopay/payments-sdk-php`.
The major changes: gateway URL, and a checkout where the server creates the payment and a client
SDK charges it, replacing the default redirect flow;
`gw_url` remains available as the hosted-gateway integration.
9 v3 methods (pre-auth, EET, account statement, payment instruments) have no v4 equivalent.
Refunds, payment links and recurrences were all removed from the v4 API schema as unfinished
endpoints and their SDK modules dropped, then came back one by one as the schema declared them
again — each on new paths and as its own resource. A recurrence is now standalone, created
against the eshop rather than on top of an existing payment.
