## [1.7.1](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.7.0...1.7.1) (2026-12-03)

### Bug Fixes

* **docs:** badges that load through GitHub's image proxy GPOMA-2694 ([42388f8](https://github.com/gopaycommunity/gopay-php-api-v4/commit/42388f8011c3f349ecbc2d46dc94cdfaa3771da4))
* **docs:** name the SDK packages as published, add the MIT licence text, fix the sideload path GPOMA-2694 ([5f04488](https://github.com/gopaycommunity/gopay-php-api-v4/commit/5f044882ba900b80760a2652c7a5fec9f1e95c42))
* **docs:** the client SDK charges in the docblocks and the guides too GPOMA-2781 ([043c4fb](https://github.com/gopaycommunity/gopay-php-api-v4/commit/043c4fb35327eb91a5be9d04fbfb9b4c154bcccb))
* **docs:** the client SDK charges, the server creates and confirms GPOMA-2781 ([93f92a8](https://github.com/gopaycommunity/gopay-php-api-v4/commit/93f92a83da8c2845ef8ba9c6c128ce39773da6df))
* drop getArray() and postArray(), unused since the wallet methods went GPOMA-2781 ([74f6fd5](https://github.com/gopaycommunity/gopay-php-api-v4/commit/74f6fd592b5b990524508ea232868ca65cb32d9f))
* fetch a token when client credentials are stored, instead of failing GPOMA-2781 ([26c6b8f](https://github.com/gopaycommunity/gopay-php-api-v4/commit/26c6b8fdf21e7b71b68f3e5918661837d622f05c))
* leave the wallets and the shareable key to the client SDKs GPOMA-2781 ([a017297](https://github.com/gopaycommunity/gopay-php-api-v4/commit/a017297ecd3ae79fb0a3ad0248ca570a8acd44c2))
* stop fetching tokens once the API refuses the credentials or scope GPOMA-2781 ([281a6b7](https://github.com/gopaycommunity/gopay-php-api-v4/commit/281a6b7118f630cbbc65b7719c03b121a628d770))
* update api from next spec GPOMA-2781 ([0758404](https://github.com/gopaycommunity/gopay-php-api-v4/commit/07584048365167e1a3d70be0b9c0ddb6918ee4fe))

## [1.7.0](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.6.1...1.7.0) (2026-11-06)

### Features

* send User-Agent and request ids, and return them on errors GPOMA-2704 ([3dbf24c](https://github.com/gopaycommunity/gopay-php-api-v4/commit/3dbf24cbfe7f58b579edc6538fc37a3e9634d973))
* **webhooks:** verify webhooks and read the eshop's events GPOMA-2704 ([c7f5b42](https://github.com/gopaycommunity/gopay-php-api-v4/commit/c7f5b42402d28e22ee550cea498d67357d243ba6))

### Bug Fixes

* **events:** keep milliseconds in instants, stop paging that does not move, read every bad field as UnexpectedResponse GPOMA-2704 ([a49f8c4](https://github.com/gopaycommunity/gopay-php-api-v4/commit/a49f8c407718d12deed79cca61ab229b2d1f4665))
* **events:** keep request ids on unreadable pages, and every parameter and event across pages GPOMA-2704 ([69c4144](https://github.com/gopaycommunity/gopay-php-api-v4/commit/69c414486f8f38cdb4d5a2aecc938219f7c5364e))
* keep the HTTP client loadable on PHP 8.1, which has no standalone null type GPOMA-2704 ([36667c9](https://github.com/gopaycommunity/gopay-php-api-v4/commit/36667c950bd54166de4073638c912095efd24525))
* **payments:** charge responses no longer carry return_url, which the gateway never filled GPOMA-2704 ([e012dce](https://github.com/gopaycommunity/gopay-php-api-v4/commit/e012dceb631a653e4218d44955fbda56aa85d364))
* **poller:** isPending() is false for CREATED, use isCreated() or wait for isTerminal() GPOMA-2704 ([34fa237](https://github.com/gopaycommunity/gopay-php-api-v4/commit/34fa2371560c2392bb46a4fcaff7c3dbe065fc85))
* **poller:** stop counting CREATED as a payment in progress GPOMA-2704 ([27b0063](https://github.com/gopaycommunity/gopay-php-api-v4/commit/27b0063358dfa33718564a79075e56372e22a327))
* resolve SonarCloud issues in the webhook, events and correlation code GPOMA-2704 ([5a93dc1](https://github.com/gopaycommunity/gopay-php-api-v4/commit/5a93dc169454b551557491443ef7f9503a5e9d3d))
* update api from next spec GPOMA-2704 ([26195e0](https://github.com/gopaycommunity/gopay-php-api-v4/commit/26195e0d97567dcf047d0699693bd570ecdc86a1))
* **webhooks:** count a key set with no usable key as a failed fetch, refuse a trailing newline in the signature GPOMA-2704 ([353ef1a](https://github.com/gopaycommunity/gopay-php-api-v4/commit/353ef1ad3b055d7b18425292ac00b345136e3555))
* **webhooks:** retry a failed key refresh after 10 s, keep forged webhooks out of onError GPOMA-2704 ([cd385b9](https://github.com/gopaycommunity/gopay-php-api-v4/commit/cd385b94942114d0fbf7800cabecb6d8c0001697))

## [1.6.1](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.6.0...1.6.1) (2026-10-15)

### Bug Fixes

* **docs:** poll after chargePayment and redirect on ACTION_REQUIRED GPOMA-2733 ([9603557](https://github.com/gopaycommunity/gopay-php-api-v4/commit/960355763e756dfbfe0e0690d42edfcd153fa33f))
* **payments:** return from awaitChargeState on ACTION_REQUIRED GPOMA-2733 ([62452b4](https://github.com/gopaycommunity/gopay-php-api-v4/commit/62452b4c5703f865acdcff8a8a7a96efa2db8afd))
* **payments:** return on ACTION_REQUIRED only while the 3DS step awaits the customer GPOMA-2733 ([d88ecbb](https://github.com/gopaycommunity/gopay-php-api-v4/commit/d88ecbb3c62d5b06aac5e7d311706368f3db30d0))

## [1.6.0](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.5.0...1.6.0) (2026-09-17)

### Features

* **payments:** add cancelPayment for the v4 cancel endpoint GPOMA-2632 ([0e5d356](https://github.com/gopaycommunity/gopay-php-api-v4/commit/0e5d356d8b04f4291467b20bbc6b43932c019c68))

### Bug Fixes

* address CodeRabbit comment on PR 14 GPOMA-2629 ([30d4803](https://github.com/gopaycommunity/gopay-php-api-v4/commit/30d48037066051633d51a678eb59da197d418083))
* keep the internal spec hostname to CLAUDE.md only GPOMA-2629 ([c3e58e4](https://github.com/gopaycommunity/gopay-php-api-v4/commit/c3e58e4739526b2a1869a9c2d65da52c98ed0447))
* reject the vendored spec as SPEC_SOURCE GPOMA-2629 ([539fe76](https://github.com/gopaycommunity/gopay-php-api-v4/commit/539fe76d4fb9eafdb7f039695716755c9a379f41))
* stop codegen from reporting success over a broken repo GPOMA-2629 ([8ea6fa3](https://github.com/gopaycommunity/gopay-php-api-v4/commit/8ea6fa3ba750f5089f021a2e3784e905962da8c9))

## [1.5.0](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.4.0...1.5.0) (2026-09-09)

### Features

* **recurrences:** restore recurrences support GPOMA-2593 ([b53603a](https://github.com/gopaycommunity/gopay-php-api-v4/commit/b53603a2fa5a13d03077bfcb245e5d160b52b2e9))

### Bug Fixes

* **http:** declare a content type on a body-less POST GPOMA-2593 ([f837bc2](https://github.com/gopaycommunity/gopay-php-api-v4/commit/f837bc29f1110e0f6229278e51d65314fb3e5c0a))
* **http:** encode an empty request body as an object, not an array GPOMA-2593 ([d22b0b4](https://github.com/gopaycommunity/gopay-php-api-v4/commit/d22b0b483470bf6bfaa5822e97c9fd01bfff0b5e))

## [1.4.0](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.3.0...1.4.0) (2026-09-01)

### Features

* **links:** restore payment links support GPOMA-2577 ([97724e2](https://github.com/gopaycommunity/gopay-php-api-v4/commit/97724e23c6abf30f90f42a7eaa7cff886345a881))

### Bug Fixes

* **docs:** ip, user_agent and accept_header come from the browser GPOMA-2577 ([d3f1c6d](https://github.com/gopaycommunity/gopay-php-api-v4/commit/d3f1c6df20b63b7971e7fe211ef6c711ebd7083d))
* **docs:** join the adjacent README callouts into one blockquote GPOMA-2577 ([e281d35](https://github.com/gopaycommunity/gopay-php-api-v4/commit/e281d3510e3038f0bdfbb0be07f29e8a6227eba4))
* **docs:** separate the two browser-data failure modes GPOMA-2577 ([fa99d80](https://github.com/gopaycommunity/gopay-php-api-v4/commit/fa99d80909ca492a56d52829381fb516696df811))
* **links:** escape path segments and declare GoPayHttpException GPOMA-2577 ([ebac57f](https://github.com/gopaycommunity/gopay-php-api-v4/commit/ebac57fb709aaed6ad5679550f2290be5d401505))
* **modules:** encode path ids and declare GoPayHttpException GPOMA-2577 ([644f17d](https://github.com/gopaycommunity/gopay-php-api-v4/commit/644f17de3d076d6479fa716109cfd82a7e12ad72))
* **modules:** reject "." and ".." as path segments GPOMA-2577 ([598b7b1](https://github.com/gopaycommunity/gopay-php-api-v4/commit/598b7b16348aa549a2fdcad2c3a68ae58e8181a6))

## [1.3.0](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.2.0...1.3.0) (2026-08-20)

### Features

* **refunds:** add awaitRefundState GPOMA-2522 ([0340bd5](https://github.com/gopaycommunity/gopay-php-api-v4/commit/0340bd5d536661d2d3f9b660f9a0683b103b8854))

### Bug Fixes

* **refunds:** address awaitRefundState review GPOMA-2542 ([72df7ce](https://github.com/gopaycommunity/gopay-php-api-v4/commit/72df7ce377cdf937de388e3cd573608b93680ab6))

## [1.2.0](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.1.0...1.2.0) (2026-08-20)

### Features

* **refunds:** restore refunds support GPOMA-2522 ([2193ddf](https://github.com/gopaycommunity/gopay-php-api-v4/commit/2193ddfc2554df5090dce53a0239351e5558706b))

### Bug Fixes

* **codegen:** fail closed if the mock server survives stripping GPOMA-2522 ([9a4d1f4](https://github.com/gopaycommunity/gopay-php-api-v4/commit/9a4d1f4c218ac69ad9a1d793c5ef29d453ef9273))
* **codegen:** strip the injected mock server from the vendored spec GPOMA-2522 ([3fac61b](https://github.com/gopaycommunity/gopay-php-api-v4/commit/3fac61b0034518b91526b4e6b3f5db451b8c00e8))
* **examples:** never report a FAILED refund as success GPOMA-2522 ([6a84960](https://github.com/gopaycommunity/gopay-php-api-v4/commit/6a84960321877aba6bf4c028444e38e26dd3d708))
* **http:** reject nested arrays in decodeJsonList GPOMA-2522 ([cc89067](https://github.com/gopaycommunity/gopay-php-api-v4/commit/cc8906705b9e5be16719453291fcd93c4b347760))
* **refunds:** address self-review findings GPOMA-2522 ([841d1e3](https://github.com/gopaycommunity/gopay-php-api-v4/commit/841d1e3d4dc9e2609dbd2adb7556b446d620f637))
* resolve SonarCloud S1488 in decodeJsonList GPOMA-2522 ([87f8279](https://github.com/gopaycommunity/gopay-php-api-v4/commit/87f82793ec40ee1f4f0569dd9b9bb6d055cc24e9))

## [1.1.0](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.0.4...1.1.0) (2026-08-01)

### Features

* require accept_header in browser_data GPOMA-2474 ([0ae0a27](https://github.com/gopaycommunity/gopay-php-api-v4/commit/0ae0a271e20bf2c26c694cb8c0f520af416867a6))
* require user_agent and javascript_enabled in browser_data GPOMA-2474 ([6d12afc](https://github.com/gopaycommunity/gopay-php-api-v4/commit/6d12afcbf91b7ff70773e2a99ce4a737950ab763))

### Bug Fixes

* skip non-UTF-8 Accept header values instead of failing the charge GPOMA-2474 ([00f6ec8](https://github.com/gopaycommunity/gopay-php-api-v4/commit/00f6ec877321fd4b626596dc9557bb861ca9e8b4))

## [1.0.4](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.0.3...1.0.4) (2026-07-24)

### Bug Fixes

* address CodeRabbit review comment GPOMA-2453 ([d97d57b](https://github.com/gopaycommunity/gopay-php-api-v4/commit/d97d57b213afad765266fe5585e4edee32757f47))
* remove refunds/recurrences/payment-links (unfinished endpoints removed from schema) GPOMA-2453 ([69fa5cc](https://github.com/gopaycommunity/gopay-php-api-v4/commit/69fa5ccd8021e748a7782acf74671aff87f7af44))
* remove refunds/recurrences/payment-links (unfinished endpoints removed from schema) GPOMA-2453 ([c637225](https://github.com/gopaycommunity/gopay-php-api-v4/commit/c6372252474c28ea8d68bed056a2a09dc84202b0))

## [1.0.3](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.0.2...1.0.3) (2026-07-20)

### Bug Fixes

* update api from next spec instead of the stale published snapshot GPOMA-2418 ([9becb79](https://github.com/gopaycommunity/gopay-php-api-v4/commit/9becb79028532ec1e4f424d0346d8ac3af66455a))
* update api from next spec and regenerate models GPOMA-2418 ([f4e0e9f](https://github.com/gopaycommunity/gopay-php-api-v4/commit/f4e0e9fbb32204f072e50128b78908d63220ad3a))
* stamp generated files with the public api-docs.gopay.com spec URL GPOMA-2418 ([4a37dd0](https://github.com/gopaycommunity/gopay-php-api-v4/commit/4a37dd06bfedc40748dd1db82d478448e11d1442))
* update sandbox/production base URLs to new gp-gw gateway GPOMA-2418 ([4ac21bc](https://github.com/gopaycommunity/gopay-php-api-v4/commit/4ac21bccd4394f96be4401dc553191c0f6be3340))

## [1.0.2](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.0.1...1.0.2) (2026-07-09)

### Bug Fixes

* rename composer package to gopaycommunity/gopay-php-api-v4, add README badges GPOMA-2403 ([f1ac7f7](https://github.com/gopaycommunity/gopay-php-api-v4/commit/f1ac7f78d9c9a79553394be60eeeb9304be19e0c))

## [1.0.1](https://github.com/gopaycommunity/gopay-php-api-v4/compare/1.0.0...1.0.1) (2026-06-29)

### Bug Fixes

* install git in the GitHub sync step of the pipeline GPOMA-2291 ([3b2a78d](https://github.com/gopaycommunity/gopay-php-api-v4/commit/3b2a78dceaea59a5654559900c5b7a6c9b843ee4))

## 1.0.0 (2026-06-29)

### Features

* **GPOMA-2291:** add example scripts and E2E test suite ([4088e1e](https://github.com/gopaycommunity/gopay-php-api-v4/commit/4088e1e774edd9b3468ca77db801d9129f635fdf))
* **GPOMA-2291:** enable codegen via openapi-generator-cli@2.39 + ObjectSerializer ([37a33a4](https://github.com/gopaycommunity/gopay-php-api-v4/commit/37a33a4e96dc6b8aae9b65e744d0e9ac9c831357))
* **GPOMA-2291:** implement PHP SDK for GoPay Payments API v4 ([c2bfe28](https://github.com/gopaycommunity/gopay-php-api-v4/commit/c2bfe28d9ebeb4498c9541970e0534c03b866465))

### Bug Fixes

* add conventional-changelog-conventionalcommits package to semantic-release steps GPOMA-2291 ([9800fd5](https://github.com/gopaycommunity/gopay-php-api-v4/commit/9800fd50a1d5daa2eb9217cdfe79d1ea366cd102))
* add note about generated files GPOMA-2291 ([c6eec76](https://github.com/gopaycommunity/gopay-php-api-v4/commit/c6eec76f0f4a5baacd0852e263ffe8956da3d1eb))
* address David Kolář review comments (2026-06-26) GPOMA-2291 ([ab7d18c](https://github.com/gopaycommunity/gopay-php-api-v4/commit/ab7d18c98f58a9bbbc91caad6f099d904caaac80))
* enable packagist push GPOMA-2291 ([fb8e362](https://github.com/gopaycommunity/gopay-php-api-v4/commit/fb8e362d0fbfbc579bf94d3b6b0bf7570e146bb4))
* **GPOMA-2291:** add CANCELLED to ChargeState spec enum and regenerate model ([4f490a8](https://github.com/gopaycommunity/gopay-php-api-v4/commit/4f490a85c3ce9a5cf9086d3f6bf95a0598c8664a))
* **GPOMA-2291:** address CodeRabbit findings — onError validation, auth guards, JSON fail-fast, polling fixes ([7f5ea1f](https://github.com/gopaycommunity/gopay-php-api-v4/commit/7f5ea1f89ba0b97814dd617c7af11b5a0057baef))
* **GPOMA-2291:** address David Kolář PR review — auth & error code improvements ([b6b3b36](https://github.com/gopaycommunity/gopay-php-api-v4/commit/b6b3b363113fc9cc109c3727be9b7d0acf007d37))
* **GPOMA-2291:** address David Kolář review comments (round 3) ([fd850a8](https://github.com/gopaycommunity/gopay-php-api-v4/commit/fd850a802c0ce3f90c58e30be3bde3522d5c7859))
* **GPOMA-2291:** address PR review feedback from David Kolář ([d4b33af](https://github.com/gopaycommunity/gopay-php-api-v4/commit/d4b33af5f18bb6263168eef7ed8979b286dfb75e))
* **GPOMA-2291:** correct GitHub mirror repo URL to gopay-php-api-v4 ([f273d76](https://github.com/gopaycommunity/gopay-php-api-v4/commit/f273d764681946630dca039b40c72d1109cfed8b))
* **GPOMA-2291:** remove docker-compose.yml and Dockerfile ([76c45a8](https://github.com/gopaycommunity/gopay-php-api-v4/commit/76c45a8680d93b6f1c50ca378fd0a4e3fa13385f))
* **GPOMA-2291:** remove invented CANCELLED charge state, use FAILED per spec ([b0b8fa1](https://github.com/gopaycommunity/gopay-php-api-v4/commit/b0b8fa19fa54439281419cd91879b5e5d62729d1))
* **GPOMA-2291:** remove Stoplight mock server references, use sandbox by default ([bf8d78d](https://github.com/gopaycommunity/gopay-php-api-v4/commit/bf8d78dcc7a9ea52ffca7913fe8abae302589500))
* **GPOMA-2291:** rename QrPaymentDetails.php → QRPaymentDetails.php for case-sensitive Linux CI ([a6fa15a](https://github.com/gopaycommunity/gopay-php-api-v4/commit/a6fa15adf2eda6bba88b91b69d0c911190facdcf))
* **GPOMA-2291:** resolve PHPStan level-9 and php-cs-fixer issues ([9e09482](https://github.com/gopaycommunity/gopay-php-api-v4/commit/9e094824fcad20d05a04361eb56275e899a1eb9c))
* **GPOMA-2291:** resolve SonarCloud code smells in AuthHandler and HttpClient ([8ad1b63](https://github.com/gopaycommunity/gopay-php-api-v4/commit/8ad1b639e0c63c1829b2658e7c325fc416471099))
* **GPOMA-2291:** resolve SonarCloud S1488 — inline @var cast on return, drop temp vars ([8bbf87c](https://github.com/gopaycommunity/gopay-php-api-v4/commit/8bbf87c4cade79b10d2fcd1b4ad3037b191719d6))
* **GPOMA-2291:** upgrade PHPStan 1→2, enable level 10, fix two new errors ([367f91a](https://github.com/gopaycommunity/gopay-php-api-v4/commit/367f91a59b5300f53a0db4336483e7cb8e0d7e0f))
* improve resiliency from audit result GPOMA-2291 ([b7bb0d5](https://github.com/gopaycommunity/gopay-php-api-v4/commit/b7bb0d5f7494c2ed5904bd274d1588a77beae41d))
* improve test coverage GPOMA-2291 ([72f5e0d](https://github.com/gopaycommunity/gopay-php-api-v4/commit/72f5e0d5200cb00926b01a393a42f836ed9cb411))
* readme packagist link GPOMA-2291 ([cbe1d8c](https://github.com/gopaycommunity/gopay-php-api-v4/commit/cbe1d8c191b0064c26be66f83f89d1f419dd1e54))
* remove agentic pipelines GPOMA-2291 ([c273dcc](https://github.com/gopaycommunity/gopay-php-api-v4/commit/c273dcc6ca9e51657be386ee18a05ad0f7a89256))
* remove packagist manual sync GPOMA-2291 ([61f50d9](https://github.com/gopaycommunity/gopay-php-api-v4/commit/61f50d9e0a7a3e0fe7799ff9afb3cade008c8efa))
* rename env variables for clarity GPOMA-2291 ([ba149e5](https://github.com/gopaycommunity/gopay-php-api-v4/commit/ba149e5503d48e605a272ebac6b5b708bb5f717a))
* update claude.md GPOMA-2291 ([59a8a9b](https://github.com/gopaycommunity/gopay-php-api-v4/commit/59a8a9bd0d5e102d691dc10cc9cb1e88697c5f06))
* update spec url to production GPOMA-2291 ([a2634d9](https://github.com/gopaycommunity/gopay-php-api-v4/commit/a2634d9b24f6c16257ec4dc705ef30f2ff18fe40))
* use production api url GPOMA-2291 ([55ee7ea](https://github.com/gopaycommunity/gopay-php-api-v4/commit/55ee7eacb17d92b3b2e733214e64c0f9949043a6))

# Changelog

## [Unreleased]

### Added
- Initial release of GoPay PHP SDK for Payments API v4
- `GoPayClient` — flat public API surface: all methods on one class
- PSR-18 transport with auto-discovery via `php-http/discovery`
- OAuth2 `client_credentials` grant with transparent token refresh and 401-retry
- `PaymentsApi`: `createPayment`, `chargePayment`, `getPaymentStatus`, `getChargeState`, `awaitChargeState`, Google Pay / Apple Pay / QR payment support
- `CardsApi`: `getCardDetails`, `deleteCard`, `tokenizeEncryptedCard` (browser iframe JWE)
- `AuthApi`: `authenticate`, `isAuthenticated`, `logout`, `setShareableKey`, `getBrowserKeys`
- Typed response DTOs: `PaymentDetails`, `PaymentChargeResponse`, `PaymentChargeStatusResponse`, `PermanentCardTokenDetails`, `QRPaymentDetails`
- `GoPaySdkException` + `GoPayHttpException` with `ErrorCode` enum
- `onError` callback for centralized error handling
- Shareable-key Basic auth fallback for browser SDK compatibility
- PHPStan level 10, php-cs-fixer PER-CS ruleset, PHPUnit 10 test suite
- Migration guide (`MIGRATION.md`) for v3 → v4 consumers

This SDK targets **GoPay Payments API v4** only. It is not source-level compatible with `gopay/payments-sdk` v1 (API v3). See `MIGRATION.md`.
