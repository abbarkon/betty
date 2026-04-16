<?php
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

            $paid   = true;
            $amount = $order['total_amount'] ?? 0;

            // Send HTML confirmation email
            if (!empty($order['email'])) {
                require_once __DIR__ . '/../includes/mailer.php';
                require_once __DIR__ . '/../includes/email_templates.php';

                // Fetch order items for the email
                $items_stmt = $pdo->prepare("
                    SELECT oi.quantity, oi.price, p.title
                    FROM order_items oi
                    JOIN products p ON p.id = oi.product_id
                    WHERE oi.order_id = ?
                ");
                $items_stmt->execute([$order_id]);
                $items = $items_stmt->fetchAll();

                $html = email_order_confirmation(
                    $order['name'],
                    (int)$order_id,
                    (float)$amount,
                    'stripe',
                    $items,
                    APP_BASE_URL
                );
                $mail_err = '';
                send_email($order['email'], "Order Confirmation #{$order_id} - Betty Store", $html, $mail_err, true);
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $paid          = false;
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

// Fetch order items for display
$order_items = [];
if ($paid && $order_id) {
    $oi = $pdo->prepare("SELECT oi.quantity, oi.price, p.title, p.image_url FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?");
    $oi->execute([$order_id]);
    $order_items = $oi->fetchAll();
}
?>

<main style="min-height:100vh; background:linear-gradient(135deg,#0f172a 0%,#1e1b4b 50%,#0f172a 100%); padding:6rem 1rem 4rem; position:relative; overflow:hidden;">

    <!-- Animated background orbs -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>

    <?php if ($paid): ?>
    <!-- Confetti canvas -->
    <canvas id="confetti-canvas" style="position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:999;"></canvas>
    <?php endif; ?>

    <div style="max-width:640px; margin:0 auto; position:relative; z-index:1;">

        <?php if ($paid): ?>
        <!-- SUCCESS STATE -->

        <!-- Animated checkmark -->
        <div style="text-align:center; margin-bottom:2.5rem;">
            <div class="check-circle">
                <svg viewBox="0 0 52 52" class="check-svg">
                    <circle class="check-circle-bg" cx="26" cy="26" r="25" fill="none"/>
                    <path class="check-tick" fill="none" d="M14 27 l8 8 l16-16"/>
                </svg>
            </div>
            <h1 style="color:#fff; font-size:2.2rem; font-weight:800; margin:1.5rem 0 0.5rem; letter-spacing:-0.5px;">
                Payment Successful! 🎉
            </h1>
            <p style="color:rgba(255,255,255,0.65); font-size:1.05rem;">
                Your order has been confirmed and is being processed.
            </p>
        </div>

        <!-- Order card -->
        <div class="glass-card" style="margin-bottom:1.5rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.2rem;">
                <div>
                    <p style="color:rgba(255,255,255,0.5); font-size:0.78rem; text-transform:uppercase; letter-spacing:1.5px; margin-bottom:4px;">Order Number</p>
                    <p style="color:#fff; font-size:1.5rem; font-weight:800; margin:0;">#<?php echo (int)$order_id; ?></p>
                </div>
                <div style="text-align:right;">
                    <p style="color:rgba(255,255,255,0.5); font-size:0.78rem; text-transform:uppercase; letter-spacing:1.5px; margin-bottom:4px;">Total Paid</p>
                    <p style="color:#a78bfa; font-size:1.5rem; font-weight:800; margin:0;">ETB <?php echo number_format((float)$amount, 2); ?></p>
                </div>
            </div>
            <div style="height:1px; background:rgba(255,255,255,0.08); margin-bottom:1.2rem;"></div>
            <div style="display:flex; gap:1.5rem; flex-wrap:wrap;">
                <div style="display:flex; align-items:center; gap:0.5rem;">
                    <div style="width:8px;height:8px;border-radius:50%;background:#10b981;"></div>
                    <span style="color:rgba(255,255,255,0.7); font-size:0.9rem;">Payment Confirmed</span>
                </div>
                <div style="display:flex; align-items:center; gap:0.5rem;">
                    <div style="width:8px;height:8px;border-radius:50%;background:#6366f1;"></div>
                    <span style="color:rgba(255,255,255,0.7); font-size:0.9rem;">Paid via Stripe</span>
                </div>
                <div style="display:flex; align-items:center; gap:0.5rem;">
                    <div style="width:8px;height:8px;border-radius:50%;background:#f59e0b;"></div>
                    <span style="color:rgba(255,255,255,0.7); font-size:0.9rem;">Confirmation email sent</span>
                </div>
            </div>
        </div>

        <!-- Order items -->
        <?php if (!empty($order_items)): ?>
        <div class="glass-card" style="margin-bottom:1.5rem;">
            <p style="color:rgba(255,255,255,0.5); font-size:0.78rem; text-transform:uppercase; letter-spacing:1.5px; margin-bottom:1rem;">Items Ordered</p>
            <?php foreach ($order_items as $oi): ?>
            <div style="display:flex; align-items:center; gap:1rem; padding:0.7rem 0; border-bottom:1px solid rgba(255,255,255,0.06);">
                <img src="<?php echo htmlspecialchars(str_starts_with($oi['image_url'],'http') ? $oi['image_url'] : '../'.$oi['image_url']); ?>"
                     style="width:48px;height:48px;object-fit:cover;border-radius:10px;flex-shrink:0;" alt="">
                <div style="flex:1;">
                    <p style="color:#fff;font-size:0.95rem;font-weight:500;margin:0 0 2px;"><?php echo htmlspecialchars($oi['title']); ?></p>
                    <p style="color:rgba(255,255,255,0.4);font-size:0.82rem;margin:0;">Qty: <?php echo (int)$oi['quantity']; ?></p>
                </div>
                <p style="color:#a78bfa;font-weight:700;font-size:0.95rem;margin:0;">ETB <?php echo number_format($oi['price'] * $oi['quantity'], 2); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Order progress steps -->
        <div class="glass-card" style="margin-bottom:2rem;">
            <p style="color:rgba(255,255,255,0.5); font-size:0.78rem; text-transform:uppercase; letter-spacing:1.5px; margin-bottom:1.5rem;">Order Progress</p>
            <div style="display:flex; align-items:center; justify-content:space-between; position:relative;">
                <div style="position:absolute;top:18px;left:10%;right:10%;height:2px;background:rgba(255,255,255,0.1);z-index:0;"></div>
                <div style="position:absolute;top:18px;left:10%;width:25%;height:2px;background:linear-gradient(90deg,#10b981,#6366f1);z-index:1;"></div>
                <?php
                $steps = [
                    ['icon'=>'bx-check','label'=>'Confirmed','done'=>true],
                    ['icon'=>'bx-cog','label'=>'Processing','done'=>true],
                    ['icon'=>'bxs-truck','label'=>'Shipped','done'=>false],
                    ['icon'=>'bx-package','label'=>'Delivered','done'=>false],
                ];
                foreach ($steps as $step):
                ?>
                <div style="display:flex;flex-direction:column;align-items:center;gap:0.5rem;z-index:2;flex:1;">
                    <div style="width:36px;height:36px;border-radius:50%;background:<?php echo $step['done'] ? 'linear-gradient(135deg,#10b981,#059669)' : 'rgba(255,255,255,0.08)'; ?>;display:flex;align-items:center;justify-content:center;border:2px solid <?php echo $step['done'] ? '#10b981' : 'rgba(255,255,255,0.15)'; ?>;">
                        <i class='bx <?php echo $step['icon']; ?>' style="color:<?php echo $step['done'] ? '#fff' : 'rgba(255,255,255,0.3)'; ?>;font-size:1rem;"></i>
                    </div>
                    <span style="color:<?php echo $step['done'] ? 'rgba(255,255,255,0.9)' : 'rgba(255,255,255,0.3)'; ?>;font-size:0.72rem;text-align:center;"><?php echo $step['label']; ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Action buttons -->
        <div style="display:flex; gap:1rem; flex-wrap:wrap;">
            <a href="../track_order.php" style="flex:1;min-width:160px;display:flex;align-items:center;justify-content:center;gap:0.5rem;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;text-decoration:none;padding:1rem 1.5rem;border-radius:14px;font-weight:700;font-size:1rem;box-shadow:0 8px 24px rgba(79,70,229,0.4);transition:transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
                <i class='bx bx-map-pin'></i> Track Order
            </a>
            <a href="../shop.php" style="flex:1;min-width:160px;display:flex;align-items:center;justify-content:center;gap:0.5rem;background:rgba(255,255,255,0.08);color:#fff;text-decoration:none;padding:1rem 1.5rem;border-radius:14px;font-weight:600;font-size:1rem;border:1px solid rgba(255,255,255,0.15);transition:background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.14)'" onmouseout="this.style.background='rgba(255,255,255,0.08)'">
                <i class='bx bx-shopping-bag'></i> Continue Shopping
            </a>
        </div>

        <?php else: ?>
        <!-- FAILED STATE -->
        <div style="text-align:center; margin-bottom:2.5rem;">
            <div style="width:100px;height:100px;border-radius:50%;background:linear-gradient(135deg,#ef4444,#dc2626);display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;box-shadow:0 15px 40px rgba(239,68,68,0.4);animation:shake 0.5s ease 0.3s both;">
                <i class='bx bx-x' style="font-size:4rem;color:#fff;"></i>
            </div>
            <h1 style="color:#fff;font-size:2.2rem;font-weight:800;margin:0 0 0.5rem;">Payment Failed</h1>
            <p style="color:rgba(255,255,255,0.6);font-size:1.05rem;">Don't worry — your cart is safe.</p>
        </div>

        <div class="glass-card" style="margin-bottom:1.5rem;border:1px solid rgba(239,68,68,0.3);">
            <div style="display:flex;align-items:flex-start;gap:1rem;">
                <div style="width:40px;height:40px;border-radius:50%;background:rgba(239,68,68,0.15);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class='bx bxs-error' style="color:#ef4444;font-size:1.3rem;"></i>
                </div>
                <div>
                    <p style="color:#fca5a5;font-weight:600;margin:0 0 4px;">Payment could not be processed</p>
                    <p style="color:rgba(255,255,255,0.5);font-size:0.9rem;margin:0;"><?php echo htmlspecialchars((string)($error_message ?? 'Something went wrong. Please try again.')); ?></p>
                </div>
            </div>
        </div>

        <div class="glass-card" style="margin-bottom:2rem;">
            <p style="color:rgba(255,255,255,0.6);font-size:0.9rem;line-height:1.7;margin:0;">
                Your order has not been charged. You can go back to checkout and try a different payment method — Chapa, another card, or Cash on Delivery.
            </p>
        </div>

        <div style="display:flex;gap:1rem;flex-wrap:wrap;">
            <a href="../checkout.php" style="flex:1;min-width:160px;display:flex;align-items:center;justify-content:center;gap:0.5rem;background:linear-gradient(135deg,#ef4444,#dc2626);color:#fff;text-decoration:none;padding:1rem 1.5rem;border-radius:14px;font-weight:700;font-size:1rem;box-shadow:0 8px 24px rgba(239,68,68,0.4);">
                <i class='bx bx-refresh'></i> Try Again
            </a>
            <a href="../index.php" style="flex:1;min-width:160px;display:flex;align-items:center;justify-content:center;gap:0.5rem;background:rgba(255,255,255,0.08);color:#fff;text-decoration:none;padding:1rem 1.5rem;border-radius:14px;font-weight:600;font-size:1rem;border:1px solid rgba(255,255,255,0.15);">
                <i class='bx bx-home'></i> Go Home
            </a>
        </div>
        <?php endif; ?>

    </div>
</main>

<style>
.orb { position:fixed; border-radius:50%; filter:blur(80px); pointer-events:none; z-index:0; }
.orb-1 { width:500px;height:500px;background:rgba(79,70,229,0.15);top:-200px;right:-100px; animation:drift 12s ease-in-out infinite alternate; }
.orb-2 { width:400px;height:400px;background:rgba(124,58,237,0.12);bottom:-150px;left:-100px; animation:drift 15s ease-in-out infinite alternate-reverse; }
.orb-3 { width:300px;height:300px;background:rgba(16,185,129,0.08);top:40%;left:50%;transform:translate(-50%,-50%); animation:drift 10s ease-in-out infinite alternate; }
@keyframes drift { from{transform:translate(0,0)} to{transform:translate(30px,20px)} }

.glass-card {
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 20px;
    padding: 1.8rem;
}

/* Animated checkmark */
.check-circle { width:100px;height:100px;margin:0 auto; }
.check-svg { width:100%;height:100%; }
.check-circle-bg {
    stroke: #10b981;
    stroke-width: 2;
    stroke-dasharray: 166;
    stroke-dashoffset: 166;
    animation: stroke 0.6s cubic-bezier(0.65,0,0.45,1) forwards;
}
.check-tick {
    stroke: #10b981;
    stroke-width: 3;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-dasharray: 48;
    stroke-dashoffset: 48;
    animation: stroke 0.4s cubic-bezier(0.65,0,0.45,1) 0.6s forwards;
}
@keyframes stroke { to { stroke-dashoffset: 0; } }

@keyframes shake {
    0%,100%{transform:translateX(0)}
    20%{transform:translateX(-8px)}
    40%{transform:translateX(8px)}
    60%{transform:translateX(-5px)}
    80%{transform:translateX(5px)}
}
</style>

<?php if ($paid): ?>
<script>
// Confetti
(function(){
    const canvas = document.getElementById('confetti-canvas');
    const ctx = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
    const pieces = [];
    const colors = ['#4f46e5','#7c3aed','#10b981','#f59e0b','#ec4899','#06b6d4','#a78bfa'];
    for (let i = 0; i < 160; i++) {
        pieces.push({
            x: Math.random() * canvas.width,
            y: Math.random() * canvas.height - canvas.height,
            w: Math.random() * 10 + 5,
            h: Math.random() * 6 + 3,
            color: colors[Math.floor(Math.random() * colors.length)],
            rot: Math.random() * 360,
            speed: Math.random() * 3 + 1.5,
            rotSpeed: (Math.random() - 0.5) * 4,
            opacity: Math.random() * 0.6 + 0.4
        });
    }
    let frame = 0;
    function draw() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        pieces.forEach(p => {
            ctx.save();
            ctx.globalAlpha = p.opacity;
            ctx.translate(p.x + p.w / 2, p.y + p.h / 2);
            ctx.rotate(p.rot * Math.PI / 180);
            ctx.fillStyle = p.color;
            ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
            ctx.restore();
            p.y += p.speed;
            p.rot += p.rotSpeed;
            if (p.y > canvas.height) { p.y = -20; p.x = Math.random() * canvas.width; }
        });
        frame++;
        if (frame < 300) requestAnimationFrame(draw);
        else ctx.clearRect(0, 0, canvas.width, canvas.height);
    }
    draw();
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
