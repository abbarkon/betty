<?php
require_once __DIR__ . '/bootstrap.php';

if (!defined('STRIPE_SECRET_KEY')) {
    define('STRIPE_SECRET_KEY', env_string('STRIPE_SECRET_KEY', ''));
}

function stripe_create_checkout_session(array $data): array
{
    if (trim((string)STRIPE_SECRET_KEY) === '') {
        return ['status' => 'error', 'message' => 'Stripe secret key is not configured.'];
    }

    $url = 'https://api.stripe.com/v1/checkout/sessions';
    $successUrl = rtrim(APP_BASE_URL, '/') . '/payment/stripe_success.php?session_id={CHECKOUT_SESSION_ID}';
    $cancelUrl = rtrim(APP_BASE_URL, '/') . '/payment/stripe_cancel.php';

    // Stripe expects smallest currency unit for many currencies.
    // ETB is a 2-decimal currency; store total in cents (integer).
    $amountCents = (int)round(((float)$data['total']) * 100);
    if ($amountCents < 50) {
        return ['status' => 'error', 'message' => 'Amount is too small for Stripe Checkout.'];
    }

    $fields = [
        'mode' => 'payment',
        'success_url' => $successUrl,
        'cancel_url' => $cancelUrl,
        'client_reference_id' => (string)($data['order_id'] ?? ''),
        'customer_email' => (string)($data['email'] ?? ''),
        'metadata[order_id]' => (string)($data['order_id'] ?? ''),
        'metadata[tx_ref]' => (string)($data['tx_ref'] ?? ''),
        'line_items[0][quantity]' => '1',
        'line_items[0][price_data][currency]' => (string)($data['currency'] ?? 'etb'),
        'line_items[0][price_data][unit_amount]' => (string)$amountCents,
        'line_items[0][price_data][product_data][name]' => (string)($data['title'] ?? 'Betty Store Order'),
        'line_items[0][price_data][product_data][description]' => (string)($data['description'] ?? 'Payment for your order'),
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . STRIPE_SECRET_KEY,
        'Content-Type: application/x-www-form-urlencoded',
    ]);

    $response = curl_exec($ch);
    $err = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) {
        return ['status' => 'error', 'message' => 'cURL Error: ' . $err];
    }

    $result = json_decode((string)$response, true);
    if (!is_array($result)) {
        return ['status' => 'error', 'message' => 'Stripe returned an invalid response.'];
    }

    if ($httpCode >= 200 && $httpCode < 300 && !empty($result['url'])) {
        return ['status' => 'success', 'checkout_url' => $result['url'], 'session_id' => $result['id'] ?? null];
    }

    $msg = $result['error']['message'] ?? ('Stripe error (HTTP ' . $httpCode . ').');
    return ['status' => 'error', 'message' => $msg];
}

function stripe_retrieve_checkout_session(string $sessionId): array
{
    if (trim((string)STRIPE_SECRET_KEY) === '') {
        return ['status' => 'error', 'message' => 'Stripe secret key is not configured.'];
    }

    $url = 'https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($sessionId);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . STRIPE_SECRET_KEY,
    ]);

    $response = curl_exec($ch);
    $err = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) {
        return ['status' => 'error', 'message' => 'cURL Error: ' . $err];
    }

    $result = json_decode((string)$response, true);
    if (!is_array($result)) {
        return ['status' => 'error', 'message' => 'Stripe returned an invalid response.'];
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        return ['status' => 'success', 'data' => $result];
    }

    $msg = $result['error']['message'] ?? ('Stripe error (HTTP ' . $httpCode . ').');
    return ['status' => 'error', 'message' => $msg];
}

