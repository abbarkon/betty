<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/chapa.php';

$tx_ref = trim($_GET['tx_ref'] ?? '');

if (empty($tx_ref)) {
    header("Location: ../index.php");
    exit();
}

// Verify with Chapa API
$result = chapa_verify($tx_ref);

if ($result['status'] === 'success' && ($result['payment_status'] === 'success' || $result['payment_status'] === 'paid')) {
    // Update order in DB
    $stmt = $pdo->prepare("UPDATE orders SET payment_status = 'paid', status = 'Processing' WHERE chapa_tx_ref = ?");
    $stmt->execute([$tx_ref]);

    // Fetch order for display
    $order_stmt = $pdo->prepare("SELECT * FROM orders WHERE chapa_tx_ref = ?");
    $order_stmt->execute([$tx_ref]);
    $order = $order_stmt->fetch();

    $paid = true;
    $order_id = $order['id'] ?? null;
    $amount = $order['total_amount'] ?? 0;

    require_once '../includes/mailer.php';
    require_once '../includes/email_templates.php';
    $customerName  = $order['name'] ?? 'Customer';
    $customerEmail = $order['email'] ?? '';
    if (!empty($customerEmail)) {
        $html = email_order_confirmation(
            $customerName,
            (int)$order_id,
            (float)$amount,
            'chapa',
            [],
            APP_BASE_URL
        );
        $mail_err = '';
        send_email($customerEmail, "Order Confirmation #{$order_id} - Betty Store", $html, $mail_err, true);
    }
}
else {
    $paid = false;
    $error_message = $result['message'] ?? 'Payment could not be verified.';
}

include '../includes/header.php';
?>

<main class="cart-page section-padding">
    <div class="page-header">
        <div class="container">
            <h1>Payment Status</h1>
        </div>
    </div>

    <div class="container">
        <div class="cart-summary" style="text-align:center; padding: 4rem 2rem; max-width:600px; margin:0 auto;">
            <?php if ($paid): ?>
                <div style="font-size:5rem; color:var(--success); margin-bottom:1rem; animation: popIn 0.5s ease;">
                    <i class='bx bxs-check-circle'></i>
                </div>
                <h2 style="margin-bottom:0.75rem; color:var(--dark);">Payment Successful!</h2>
                <p style="color:var(--text-light); margin-bottom:0.5rem;">
                    Your order <strong>#<?php echo $order_id; ?></strong> has been confirmed.
                </p>
                <p style="color:var(--text-light); margin-bottom:2rem;">
                    Amount paid: <strong>ETB <?php echo number_format($amount, 2); ?></strong>
                </p>
                <div style="display:flex; gap:1rem; justify-content:center; flex-wrap:wrap;">
                    <a href="../index.php" class="btn btn-primary">Return to Store</a>
                </div>
            <?php
else: ?>
                <div style="font-size:5rem; color:#ef4444; margin-bottom:1rem;">
                    <i class='bx bxs-x-circle'></i>
                </div>
                <h2 style="margin-bottom:0.75rem; color:var(--dark);">Payment Failed</h2>
                <p style="color:var(--text-light); margin-bottom:2rem;">
                    <?php echo htmlspecialchars($error_message ?? 'Something went wrong. Please try again.'); ?>
                </p>
                <div style="display:flex; gap:1rem; justify-content:center; flex-wrap:wrap;">
                    <a href="../checkout.php" class="btn btn-primary">Try Again</a>
                    <a href="../index.php" class="btn" style="background:#f1f5f9; color:var(--dark);">Go Home</a>
                </div>
            <?php
endif; ?>
        </div>
    </div>
</main>

<style>
@keyframes popIn {
    0%   { transform: scale(0); opacity:0; }
    80%  { transform: scale(1.1); }
    100% { transform: scale(1); opacity:1; }
}
</style>

<?php include '../includes/footer.php'; ?>
