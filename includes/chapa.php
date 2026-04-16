<?php
// Chapa API integration

require_once __DIR__ . '/bootstrap.php';

function chapa_initiate($data)
{
    if (!defined('CHAPA_SECRET_KEY') || trim((string)CHAPA_SECRET_KEY) === '') {
        return ['status' => 'error', 'message' => 'Chapa secret key is not configured.'];
    }

    $url = "https://api.chapa.co/v1/transaction/initialize";

    $name_parts = explode(' ', trim($data['name']));
    $first_name = $name_parts[0];
    $last_name = isset($name_parts[1]) ? $name_parts[1] : '';

    $return_url = rtrim(APP_BASE_URL, '/') . "/payment/chapa_callback.php?tx_ref=" . urlencode($data['tx_ref']);

    $post_data = [
        'amount' => $data['total'],
        'currency' => 'ETB',
        'email' => $data['email'],
        'first_name' => $first_name,
        'last_name' => $last_name,
        'tx_ref' => $data['tx_ref'],
        'callback_url' => $return_url,
        'return_url' => $return_url,
        "customization" => [
            "title" => "Betty Store Checkout",
            "description" => "Payment for your order"
        ]
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: Bearer ' . CHAPA_SECRET_KEY,
        'Content-Type: application/json'
    ));

    $response = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        return ['status' => 'error', 'message' => 'cURL Error: ' . $err];
    }

    $result = json_decode($response, true);

    if (isset($result['status']) && $result['status'] == 'success') {
        return [
            'status' => 'success',
            'checkout_url' => $result['data']['checkout_url']
        ];
    }
    else {
        return [
            'status' => 'error',
            'message' => $result['message'] ?? 'Unable to initiate Chapa payment'
        ];
    }
}

function chapa_verify($tx_ref)
{
    if (!defined('CHAPA_SECRET_KEY') || trim((string)CHAPA_SECRET_KEY) === '') {
        return ['status' => 'error', 'message' => 'Chapa secret key is not configured.'];
    }

    $url = "https://api.chapa.co/v1/transaction/verify/" . rawurlencode($tx_ref);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: Bearer ' . CHAPA_SECRET_KEY
    ));

    $response = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        return ['status' => 'error', 'message' => 'cURL Error: ' . $err];
    }

    $result = json_decode($response, true);

    if (isset($result['status']) && $result['status'] == 'success') {
        return [
            'status' => 'success',
            'payment_status' => $result['data']['status'] // 'success', 'failed', 'pending'
        ];
    }
    else {
        return [
            'status' => 'error',
            'message' => $result['message'] ?? 'Chapa Payment verification failed'
        ];
    }
}
?>
