<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

require_csrf();

$productId = (int)($_POST['product_id'] ?? 0);
$redirect = (string)($_POST['redirect'] ?? 'index.php');

if ($productId > 0) {
    $current = $_SESSION['favorites'];
    $idx = array_search($productId, $current, true);
    if ($idx === false) {
        $current[] = $productId;
    } else {
        unset($current[$idx]);
        $current = array_values($current);
    }
    $_SESSION['favorites'] = $current;
}

// Basic open-redirect protection: allow only local relative paths.
if ($redirect === '' || str_contains($redirect, '://') || str_starts_with($redirect, '//')) {
    $redirect = 'index.php';
}

header('Location: ' . $redirect);
exit();

