<?php

declare(strict_types=1);

/**
 * Checkout through the client SDK — the server's part.
 *
 * Your server creates the payment and confirms its outcome. The browser SDK takes
 * the card or the wallet in your checkout, charges the payment and runs 3-D Secure:
 *
 *   [PHP server]                              [Browser]
 *   getBrowserKeys()          ── once ──→     createGoPayBrowserSDK({ clientId, shareableKey })
 *   createPayment()
 *   { paymentId, paymentSecret } ──────→      attachPayment({ paymentId, paymentSecret })
 *                                             mountCardForm(el, { flow: 'direct-charge' })
 *                                             → customer pays, the SDK charges
 *   return_url page  ←──────────────────      (redirect back after 3-D Secure)
 *   getPaymentStatus() — one read
 *
 * Run: php examples/browser-sdk-integration.php
 */

require __DIR__ . '/bootstrap.php';

use GoPay\Payments\PaymentPoller;

// ─── Step 1: Keys for the browser SDK ────────────────────────────────────────
//
// client_id and shareable_key initialise the browser SDK once. Both are safe to
// expose to the browser. Never expose client_secret.

echo PHP_EOL . '=== Step 1: getBrowserKeys ===' . PHP_EOL;

if ($shareableKey === null || $shareableKey === '') {
    echo 'Set GOPAY_PAYMENTS_V4_SHAREABLE_KEY in examples/.env to run this example.' . PHP_EOL;
    exit(1);
}

$keys = $sdk->getBrowserKeys();
echo 'client_id     : ' . $keys['client_id'] . PHP_EOL;
echo 'shareable_key : ' . $keys['shareable_key'] . PHP_EOL;

// ─── Step 2: Create the payment ──────────────────────────────────────────────
//
// Put an order reference in return_url. The return page resolves the payment
// from your own records, never from a payment ID in the URL.

echo PHP_EOL . '=== Step 2: createPayment ===' . PHP_EOL;

$orderNumber = 'ORDER-' . date('YmdHis');

$payment = $sdk->createPayment($goid, [
    'amount'       => 1990,        // minor units — 19.90 CZK
    'currency'     => 'CZK',
    'order_number' => $orderNumber,
    'customer'     => ['email' => 'customer@example.com'],
    'callback'     => [
        'notification_url' => 'https://yourshop.example.com/gopay/notify',
        'return_url'       => 'https://yourshop.example.com/gopay/return?order=' . $orderNumber,
    ],
]);

echo 'Payment ID : ' . $payment->getId() . PHP_EOL;

// ─── Step 3: Hand the payment to the browser ─────────────────────────────────
//
// Return this from an endpoint the customer's own session calls. payment_secret
// lets whoever holds it charge the payment: never put it in a URL, a log, a
// cookie or your database.

echo PHP_EOL . '=== Step 3: response of your checkout endpoint ===' . PHP_EOL;

echo json_encode([
    'paymentId'     => $payment->getId(),
    'paymentSecret' => '(payment_secret, ' . strlen((string) $payment->getPaymentSecret()) . ' characters — not printed)',
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;

echo <<<'JS'

In the page:

  import { createGoPayBrowserSDK } from '@gopaycz/gopay-js-sdk-browser';

  const sdk = createGoPayBrowserSDK({ environment: 'sandbox', clientId, shareableKey });
  const { paymentId, paymentSecret } = await (await fetch('/checkout/payment')).json();
  await sdk.attachPayment({ paymentId, paymentSecret });

  const form = await sdk.mountCardForm(document.getElementById('card'), { flow: 'direct-charge' });
  const outcome = await form.result; // unless 3-D Secure takes the page to the bank first

JS;

// ─── Step 4: The return_url page ─────────────────────────────────────────────
//
// One read with the server's own token decides what the customer sees. The
// webhook to notification_url stays the authoritative signal for the order.
// Run straight after creating the payment, this shows "not started".

echo PHP_EOL . '=== Step 4: return_url page ===' . PHP_EOL;

$state = $sdk->getPaymentStatus($payment->getId())->getState();

echo match (true) {
    PaymentPoller::isSuccessful($state) => 'Paid: ' . $state,
    PaymentPoller::isFailed($state)     => 'Not completed: ' . $state,
    PaymentPoller::isCreated($state)    => 'Not started: the customer came back without paying',
    default                             => 'Processing: wait for the webhook',
} . PHP_EOL;
