import os
import io

payload = """<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/stripe.php';

$sessionId = trim((string)($_GET['session_id'] ?? ''));
if ($sessionId === '') {
    header('Location: ../index.php');
    exit();
}

$result = stripe_retrieve_checkout_session($sessionId);

$paid = false;
$error_message = null;
$order_id = null;
$amount = 0;

if ($result['status'] === 'success') {
    $session = $result['data'];
    $paymentStatus = (string)($session['payment_status'] ?? '');
    $clientRef = (string)($session['client_reference_id'] ?? '');
    $order_id = ctype_digit($clientRef) ? (int)$clientRef : null;

    if ($paymentStatus === 'paid' && $order_id) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("UPDATE orders SET payment_status = 'paid', status = 'Processing' WHERE id = ? AND payment_method = 'stripe'");
            $stmt->execute([$order_id]);

            $order_stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
            $order_stmt->execute([$order_id]);
            $order = $order_stmt->fetch();
            $pdo->commit();

            $paid = true;
            $amount = $order['total_amount'] ?? 0;
        } catch (Exception $e) {
            $pdo->rollBack();
            $paid = false;
            $error_message = 'Order update failed.';
        }
    } else {
        $paid = false;
        $error_message = 'Payment not completed.';
    }
} else {
    $paid = false;
    $error_message = $result['message'] ?? 'Stripe payment could not be verified.';
}

include __DIR__ . '/../includes/header.php';
?>

<main class="payment-status-page" style="min-height: 80vh; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 4rem 1rem; position: relative; overflow: hidden;">
    <div style="position: absolute; top: -10%; left: -5%; width: 400px; height: 400px; background: radial-gradient(circle, rgba(79,70,229,0.1) 0%, rgba(255,255,255,0) 70%); border-radius: 50%; z-index: 0;"></div>
    <div style="position: absolute; bottom: -10%; right: -5%; width: 500px; height: 500px; background: radial-gradient(circle, rgba(16,185,129,0.1) 0%, rgba(255,255,255,0) 70%); border-radius: 50%; z-index: 0;"></div>

    <div class="container" style="position: relative; z-index: 1;">
        <div class="status-card" style="background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.5); border-radius: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.08); padding: 4rem 3rem; max-width: 550px; margin: 0 auto; text-align: center; transform: translateY(0); transition: all 0.4s ease;">
            
            <?php if ($paid): ?>
                <div class="icon-wrapper" style="width: 120px; height: 120px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 2rem; box-shadow: 0 15px 30px rgba(16, 185, 129, 0.3); animation: popInCustom 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;">
                    <i class='bx bx-check' style="font-size: 5rem; color: #ffffff;"></i>
                </div>
                
                <h2 style="font-size: 2.5rem; font-weight: 700; color: var(--dark); margin-bottom: 1rem; letter-spacing: -0.05em;">Payment Successful!</h2>
                
                <div style="background: #f8fafc; border-radius: 16px; padding: 1.5rem; margin-bottom: 2rem; border: 1px solid #e2e8f0;">
                    <p style="color: #64748b; font-size: 1.1rem; margin-bottom: 0.5rem;">
                        Your order <strong style="color: var(--dark);">#<?php echo (int)$order_id; ?></strong> has been confirmed.
                    </p>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; padding-top: 1rem; border-top: 1px dashed #cbd5e1;">
                        <span style="color: #64748b;">Amount Paid</span>
                        <span style="font-size: 1.4rem; font-weight: 700; color: var(--primary);">ETB <?php echo number_format((float)$amount, 2); ?></span>
                    </div>
                </div>

                <p style="color: #64748b; margin-bottom: 2.5rem; line-height: 1.6;">
                    Thank you for shopping with Tesfa. We have sent a confirmation to your email and will begin processing your order right away.
                </p>

                <div style="display: flex; gap: 1rem; justify-content: center; align-items: center;">
                    <a href="../track_order.php" class="btn btn-primary" style="padding: 1.2rem 2rem; border-radius: 12px; font-weight: 600; font-size: 1.1rem; flex: 1; min-width: 180px; transition: transform 0.2s, box-shadow 0.2s;">
                        Track Order <i class='bx bx-right-arrow-alt'></i>
                    </a>
                    <a href="../index.php" class="btn" style="background: #f1f5f9; color: var(--dark); padding: 1.2rem 2rem; border-radius: 12px; font-weight: 600; font-size: 1.1rem; flex: 1; min-width: 180px; border: 1px solid #e2e8f0; transition: background 0.2s;">
                        Return Home
                    </a>
                </div>

            <?php else: ?>
                <div class="icon-wrapper" style="width: 120px; height: 120px; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 2rem; box-shadow: 0 15px 30px rgba(239, 68, 68, 0.3); animation: popInCustom 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;">
                    <i class='bx bx-x' style="font-size: 5rem; color: #ffffff;"></i>
                </div>
                
                <h2 style="font-size: 2.5rem; font-weight: 700; color: var(--dark); margin-bottom: 1rem; letter-spacing: -0.05em;">Payment Failed</h2>
                
                <div style="background: #fef2f2; border-radius: 16px; padding: 1.5rem; margin-bottom: 2rem; border: 1px solid #fecaca;">
                    <p style="color: #b91c1c; font-size: 1.1rem; margin: 0; font-weight: 500;">
                        <i class='bx bx-error-circle' style="vertical-align: middle; margin-right: 0.5rem; font-size: 1.3rem;"></i>
                        <?php echo htmlspecialchars((string)($error_message ?? 'Something went wrong. Please try again.')); ?>
                    </p>
                </div>

                <p style="color: #64748b; margin-bottom: 2.5rem; line-height: 1.6;">
                    We couldn't process your payment. Don't worry, your cart is safe. You can try another payment method to complete your order.
                </p>

                <div style="display: flex; gap: 1rem; justify-content: center; align-items: center;">
                    <a href="../checkout.php" class="btn btn-primary" style="padding: 1.2rem 2rem; border-radius: 12px; font-weight: 600; font-size: 1.1rem; flex: 1; min-width: 180px; background: #ef4444; border-color: #ef4444; box-shadow: 0 10px 20px -5px rgba(239, 68, 68, 0.4); transition: transform 0.2s, box-shadow 0.2s;">
                        Try Again <i class='bx bx-refresh'></i>
                    </a>
                    <a href="../index.php" class="btn" style="background: #f1f5f9; color: var(--dark); padding: 1.2rem 2rem; border-radius: 12px; font-weight: 600; font-size: 1.1rem; flex: 1; min-width: 180px; border: 1px solid #e2e8f0; transition: background 0.2s;">
                        Go Home
                    </a>
                </div>
            <?php endif; ?>
            
        </div>
    </div>
</main>

<style>
@keyframes popInCustom {
    0%   { transform: scale(0.5) translateY(20px); opacity: 0; }
    60%  { transform: scale(1.1) translateY(-10px); opacity: 1; }
    100% { transform: scale(1) translateY(0); opacity: 1; }
}
.status-card:hover { transform: translateY(-5px) !important; box-shadow: 0 30px 60px -12px rgba(0,0,0,0.12) !important; }
.icon-wrapper i { animation: iconPulse 2s infinite ease-in-out; }
@keyframes iconPulse { 0% { transform: scale(1); } 50% { transform: scale(1.05); } 100% { transform: scale(1); } }
@media (min-width: 640px) { .btn { width: auto !important; } }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
"""

with open(r"g:\xampp\htdocs\Tesfa\payment\stripe_success.php", "w", encoding="utf-8") as f:
    f.write(payload)
