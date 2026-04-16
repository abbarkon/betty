<?php
require_once 'includes/bootstrap.php';
require_once 'includes/chapa.php';
require_once 'includes/stripe.php';
require_once 'includes/mailer.php';
require_once 'includes/email_templates.php';
require_once 'includes/settings.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    require_csrf();
}

// Redirect if cart is empty
if (empty($_SESSION['cart'])) {
    header("Location: shop.php");
    exit();
}

// Must be logged in to checkout
if (empty($_SESSION['user_id'])) {
    header("Location: login.php?redirect=checkout.php");
    exit();
}

$success = false;
$error = '';

// Handle Checkout Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $zip = trim($_POST['zip']);
    $payment_method = $_POST['payment_method'] ?? 'cash_on_delivery';
    $user_id = $_SESSION['user_id'] ?? null;

    // Calculate total securely
    $subtotal = 0;
    foreach ($_SESSION['cart'] as $item) {
        $subtotal += ($item['price'] * $item['quantity']);
    }

    // Apply coupon
    $discount = 0;
    $coupon_code_used = null;
    $applied_coupon = $_SESSION['coupon'] ?? null;
    if ($applied_coupon) {
        if ($applied_coupon['discount_type'] === 'percent') {
            $discount = $subtotal * ($applied_coupon['discount_value'] / 100);
        } else {
            $discount = min((float)$applied_coupon['discount_value'], $subtotal);
        }
        $coupon_code_used = $applied_coupon['code'];
    }

    $tax_rate = get_tax_rate($pdo);
    $tax   = ($subtotal - $discount) * $tax_rate;
    $total = $subtotal - $discount + $tax;

    // Helper: insert order items + decrement stock + low stock alert
    $insert_items = function(int $order_id) use ($pdo): void {
        $item_stmt  = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stock_stmt = $pdo->prepare("UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?");

        foreach ($_SESSION['cart'] as $item) {
            $item_stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
            $stock_stmt->execute([$item['quantity'], $item['product_id']]);
        }

        // Check for low/out-of-stock products after decrement
        $product_ids  = array_column($_SESSION['cart'], 'product_id');
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        $low_stmt = $pdo->prepare("SELECT id, title, category, stock FROM products WHERE id IN ($placeholders) AND stock <= 10");
        $low_stmt->execute(array_map('intval', $product_ids));
        $low_items = $low_stmt->fetchAll();

        if (!empty($low_items)) {
            require_once __DIR__ . '/includes/mailer.php';
            require_once __DIR__ . '/includes/email_templates.php';
            $admin_email = env_string('ADMIN_EMAIL', 'abbarkon@gmail.com');
            $admin_url   = APP_BASE_URL . '/admin/products.php';
            $html = email_low_stock_alert($low_items, $admin_url);
            send_email($admin_email, '⚠️ Low Stock Alert - Betty Store', $html, $err, true);
        }
    };

    // Helper: mark coupon used
    $mark_coupon = function() use ($pdo, $applied_coupon): void {
        if ($applied_coupon) {
            $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?")
                ->execute([$applied_coupon['id']]);
            unset($_SESSION['coupon']);
        }
    };

    // Helper: send confirmation email
    $send_confirmation = function(int $order_id) use ($email, $name, $total, $payment_method): void {
        $html = email_order_confirmation($name, $order_id, $total, $payment_method, $_SESSION['cart'] ?? [], APP_BASE_URL);
        send_email($email, "Order Confirmation #{$order_id} - Betty Store", $html, $err, true);
    };

    try {
        $pdo->beginTransaction();

        if ($payment_method === 'chapa') {
            $tx_ref = 'BETTY-' . strtoupper(uniqid());
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, name, email, address, city, zip, total_amount, payment_method, payment_status, chapa_tx_ref, coupon_code, discount_amount) VALUES (?, ?, ?, ?, ?, ?, ?, 'chapa', 'pending', ?, ?, ?)");
            $stmt->execute([$user_id, $name, $email, $address, $city, $zip, $total, $tx_ref, $coupon_code_used, $discount]);
            $order_id = $pdo->lastInsertId();
            $insert_items($order_id);

            $chapa = chapa_initiate(['name' => $name, 'email' => $email, 'total' => $total, 'tx_ref' => $tx_ref]);

            if ($chapa['status'] === 'success') {
                $mark_coupon();
                $pdo->commit();
                $_SESSION['cart'] = [];
                header("Location: " . $chapa['checkout_url']);
                exit();
            } else {
                $pdo->rollBack();
                $error = 'Chapa payment error: ' . ($chapa['message'] ?? 'Please try again.');
            }

        } elseif ($payment_method === 'stripe') {
            $tx_ref = 'BETTY-' . strtoupper(uniqid());
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, name, email, address, city, zip, total_amount, payment_method, payment_status, chapa_tx_ref, coupon_code, discount_amount) VALUES (?, ?, ?, ?, ?, ?, ?, 'stripe', 'pending', ?, ?, ?)");
            $stmt->execute([$user_id, $name, $email, $address, $city, $zip, $total, $tx_ref, $coupon_code_used, $discount]);
            $order_id = $pdo->lastInsertId();
            $insert_items($order_id);

            $stripe = stripe_create_checkout_session([
                'order_id' => $order_id, 'email' => $email, 'total' => $total,
                'tx_ref' => $tx_ref, 'currency' => 'etb',
                'title' => 'Betty Store Order #' . $order_id, 'description' => 'Payment for your order',
            ]);

            if ($stripe['status'] === 'success') {
                $mark_coupon();
                $pdo->commit();
                $_SESSION['cart'] = [];
                header('Location: ' . $stripe['checkout_url']);
                exit();
            } else {
                $pdo->rollBack();
                $error = 'Stripe payment error: ' . ($stripe['message'] ?? 'Please try again.');
            }
        } else {
            // Cash on Delivery OR CBEBirr (manual QR payment)
            $pay_label  = in_array($payment_method, ['cbebirr','telebirr']) ? $payment_method : 'cash_on_delivery';
            $pay_status = in_array($payment_method, ['cbebirr','telebirr']) ? 'pending' : 'unpaid';
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, name, email, address, city, zip, total_amount, payment_method, payment_status, coupon_code, discount_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $name, $email, $address, $city, $zip, $total, $pay_label, $pay_status, $coupon_code_used, $discount]);
            $order_id = $pdo->lastInsertId();
            $insert_items($order_id);
            $mark_coupon();
            $pdo->commit();
            $_SESSION['cart'] = [];
            $send_confirmation($order_id);
            $success = true;
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Order Processing Failed: " . $e->getMessage();
    }
}

$page_css = 'cart';
include 'includes/header.php';
?>

<main class="cart-page section-padding">
    <div class="page-header">
        <div class="container">
            <h1>Checkout</h1>
        </div>
    </div>

    <div class="container">

        <?php if ($success): ?>
        <div class="cart-summary" style="text-align:center; padding: 4rem 2rem; max-width:600px; margin:0 auto;">
            <div style="font-size:5rem; color:var(--success); margin-bottom:1rem;"><i class='bx bxs-check-circle'></i></div>
            <h2 style="margin-bottom:1rem;">Order Placed Successfully!</h2>
            <p style="color:var(--text-light); margin-bottom:2rem;">Thank you! Your order has been received and will be processed shortly.</p>
            <div style="display:flex; gap:1rem; justify-content:center; flex-wrap:wrap;">
                <a href="track_order.php" class="btn btn-primary">Track My Order</a>
                <a href="index.php" class="btn" style="background:#f1f5f9; color:var(--dark);">Return Home</a>
            </div>
        </div>

        <?php
else: ?>

        <?php if ($error): ?>
        <div style="background:#fef2f2; border:1px solid #fca5a5; color:#dc2626; padding:1rem 1.5rem; border-radius:var(--radius-md); margin-bottom:1.5rem;">
            <i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($error); ?>
        </div>
        <?php
    endif; ?>

        <div class="cart-container">
            <!-- Checkout Form -->
            <div class="cart-items">
                <h3 style="margin-bottom:1.5rem;">Billing & Shipping Details</h3>
                <form action="checkout.php" method="POST" id="checkout-form">
                    <?php echo csrf_field(); ?>
                    <div style="margin-bottom:1rem;">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" required class="form-input" placeholder="Abebe Kebede">
                    </div>
                    <div style="margin-bottom:1rem;">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" required class="form-input" placeholder="you@example.com">
                    </div>
                    <div style="margin-bottom:1rem;">
                        <label class="form-label">Street Address</label>
                        <input type="text" name="address" required class="form-input" placeholder="Bole Road, House 42">
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem; margin-bottom:1rem;">
                        <div>
                            <label class="form-label">City</label>
                            <input type="text" name="city" required class="form-input" placeholder="Addis Ababa">
                        </div>
                        <div>
                            <label class="form-label">ZIP / Area Code</label>
                            <input type="text" name="zip" class="form-input" placeholder="1000">
                        </div>
                    </div>
                    <input type="hidden" name="checkout" value="1">
                    <input type="hidden" name="payment_method" id="payment_method_input" value="cash_on_delivery">
                </form>
            </div>

            <!-- Order Summary & Payment -->
            <div class="cart-summary">
                <h3 style="margin-bottom:1.2rem;">Order Summary</h3>

                <?php
    $subtotal = 0;
    foreach ($_SESSION['cart'] as $item):
        $line = $item['price'] * $item['quantity'];
        $subtotal += $line;
?>
                <div class="summary-row">
                    <span><?php echo htmlspecialchars($item['title']); ?> ×<?php echo $item['quantity']; ?></span>
                    <span>ETB <?php echo number_format($line, 2); ?></span>
                </div>
                <?php
    endforeach;
    $discount = 0;
    $applied_coupon = $_SESSION['coupon'] ?? null;
    if ($applied_coupon) {
        $discount = $applied_coupon['discount_type'] === 'percent'
            ? $subtotal * ($applied_coupon['discount_value'] / 100)
            : min((float)$applied_coupon['discount_value'], $subtotal);
    }
    $tax_rate  = get_tax_rate($pdo);
    $tax_label = get_tax_label($pdo);
    $tax   = ($subtotal - $discount) * $tax_rate;
    $total = $subtotal - $discount + $tax;
?>

                <div class="summary-divider"></div>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>ETB <?php echo number_format($subtotal, 2); ?></span>
                </div>
                <?php if ($discount > 0): ?>
                <div class="summary-row" style="color:#16a34a;">
                    <span>Coupon (<?php echo htmlspecialchars($applied_coupon['code']); ?>)</span>
                    <span>- ETB <?php echo number_format($discount, 2); ?></span>
                </div>
                <?php endif; ?>
                <div class="summary-row">
                    <span><?php echo htmlspecialchars($tax_label); ?></span>
                    <span>ETB <?php echo number_format($tax, 2); ?></span>
                </div>
                <div class="summary-divider"></div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span>ETB <?php echo number_format($total, 2); ?></span>
                </div>

                <!-- Payment Method Selector -->
                <div style="margin-top:1.5rem;">
                    <p style="font-weight:600; margin-bottom:0.8rem; color:var(--dark);">Select Payment Method</p>

                    <label class="payment-option" id="opt-cod">
                        <input type="radio" name="pay_choice" value="cash_on_delivery" checked onchange="setPayment('cash_on_delivery')">
                        <div class="payment-option-icon">💵</div>
                        <div>
                            <strong>Cash on Delivery</strong>
                            <p style="font-size:0.85rem; color:var(--text-light); margin:0;">Pay when your order arrives</p>
                        </div>
                    </label>

                    <label class="payment-option" id="opt-cbebirr" style="margin-top:0.8rem;">
                        <input type="radio" name="pay_choice" value="cbebirr" onchange="setPayment('cbebirr')">
                        <div class="payment-option-icon" style="width:44px;height:44px;border-radius:10px;overflow:hidden;background:#fff;border:1px solid #e2e8f0;display:flex;align-items:center;justify-content:center;padding:2px;">
                            <img src="assets/images/cbebirr_icon.png" alt="CBEBirr" style="width:100%;height:100%;object-fit:contain;border-radius:8px;">
                        </div>
                        <div>
                            <strong>Pay with CBEBirr</strong>
                            <p style="font-size:0.85rem; color:var(--text-light); margin:0;">Scan QR code with your CBEBirr app</p>
                        </div>
                    </label>

                    <label class="payment-option" id="opt-telebirr" style="margin-top:0.8rem;">
                        <input type="radio" name="pay_choice" value="telebirr" onchange="setPayment('telebirr')">
                        <div class="payment-option-icon" style="width:44px;height:44px;border-radius:10px;overflow:hidden;background:#fff;border:1px solid #e2e8f0;display:flex;align-items:center;justify-content:center;padding:4px;">
                            <img src="assets/images/telebirr_icon.png" alt="Telebirr" style="width:100%;height:100%;object-fit:contain;">
                        </div>
                        <div>
                            <strong>Pay with Telebirr</strong>
                            <p style="font-size:0.85rem; color:var(--text-light); margin:0;">Scan QR — pay to Abinet (******3366)</p>
                        </div>
                    </label>

                    <label class="payment-option" id="opt-stripe" style="margin-top:0.8rem;">
                        <input type="radio" name="pay_choice" value="stripe" onchange="setPayment('stripe')">
                        <div class="payment-option-icon" style="background:linear-gradient(135deg,#635BFF,#1E40AF); color:#fff; font-size:1rem; font-weight:800; display:flex; align-items:center; justify-content:center; width:44px; height:44px; border-radius:10px;">S</div>
                        <div>
                            <strong>Pay with Stripe</strong>
                            <p style="font-size:0.85rem; color:var(--text-light); margin:0;">Card payments via Stripe Checkout</p>
                        </div>
                    </label>
                </div>

                <button type="submit" form="checkout-form" id="place-order-btn"
                    class="btn btn-primary w-100"
                    style="margin-top:1.5rem; background:var(--success); font-size:1rem; padding:0.9rem;">
                    <i class='bx bx-lock-alt'></i> Place Order
                </button>
            </div>
        </div>
        <?php
endif; ?>

    </div>
</main>

<!-- CBEBirr QR Modal -->
<div id="cbebirr-modal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.7); backdrop-filter:blur(6px); align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:24px; padding:2.5rem; max-width:420px; width:90%; text-align:center; position:relative; box-shadow:0 40px 80px rgba(0,0,0,0.3); animation:modalPop 0.3s cubic-bezier(0.34,1.56,0.64,1);">
        <button onclick="closeQR('cbebirr')" style="position:absolute;top:1rem;right:1rem;background:none;border:none;font-size:1.5rem;cursor:pointer;color:#94a3b8;line-height:1;">&times;</button>
        <div style="display:inline-flex;align-items:center;gap:0.6rem;background:#f5f0ff;border:1px solid #ddd6fe;color:#4c1d95;padding:0.5rem 1.2rem;border-radius:999px;font-weight:700;font-size:0.9rem;margin-bottom:1.5rem;">
            <img src="assets/images/cbebirr_icon.png" alt="CBEBirr" style="width:22px;height:22px;object-fit:contain;border-radius:5px;"> CBEBirr Payment
        </div>
        <h3 style="color:#0f172a;font-size:1.2rem;margin-bottom:0.4rem;">Scan to Pay</h3>
        <p style="color:#64748b;font-size:0.88rem;margin-bottom:1.2rem;">Open your <strong>CBEBirr app</strong>, tap <strong>Scan QR</strong>, scan the code, then enter the amount shown below.</p>

        <!-- Amount — big and prominent -->
        <div style="background:linear-gradient(135deg,#6b21a8,#4c1d95);border-radius:16px;padding:1.2rem 2rem;margin-bottom:1.2rem;display:inline-block;min-width:240px;">
            <div style="color:rgba(255,255,255,0.7);font-size:0.78rem;letter-spacing:1px;text-transform:uppercase;margin-bottom:4px;">Enter this amount in the app</div>
            <div id="cbebirr-amount" style="font-size:2rem;font-weight:900;color:#fff;letter-spacing:-0.5px;">ETB 0.00</div>
        </div>

        <!-- Copy amount button -->
        <div style="margin-bottom:1.2rem;">
            <button type="button" onclick="copyAmount('cbebirr-amount')"
                style="background:none;border:1px solid #e2e8f0;border-radius:8px;padding:0.4rem 1rem;font-size:0.82rem;color:#64748b;cursor:pointer;display:inline-flex;align-items:center;gap:0.4rem;">
                <i class='bx bx-copy'></i> Copy amount
            </button>
            <span id="cbebirr-copy-msg" style="color:#16a34a;font-size:0.78rem;margin-left:0.5rem;display:none;">Copied!</span>
        </div>
        <div style="border:3px solid #e2e8f0;border-radius:16px;padding:1rem;display:inline-block;margin-bottom:1.5rem;background:#fff;">
            <img src="assets/images/cbebirr_qr.jpg" alt="CBEBirr QR Code" style="width:220px;height:220px;object-fit:contain;display:block;">
        </div>
        <p style="color:#94a3b8;font-size:0.78rem;margin-bottom:1.5rem;">After paying, click the button below to confirm your order.</p>
        <button onclick="confirmQRPayment('cbebirr')" style="width:100%;padding:1rem;background:linear-gradient(135deg,#6b21a8,#4c1d95);color:#fff;border:none;border-radius:14px;font-size:1rem;font-weight:700;cursor:pointer;box-shadow:0 8px 24px rgba(107,33,168,0.35);">
            ✓ I've Paid — Confirm Order
        </button>
    </div>
</div>

<!-- Telebirr QR Modal -->
<div id="telebirr-modal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.7); backdrop-filter:blur(6px); align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:24px; padding:2.5rem; max-width:420px; width:90%; text-align:center; position:relative; box-shadow:0 40px 80px rgba(0,0,0,0.3); animation:modalPop 0.3s cubic-bezier(0.34,1.56,0.64,1);">
        <button onclick="closeQR('telebirr')" style="position:absolute;top:1rem;right:1rem;background:none;border:none;font-size:1.5rem;cursor:pointer;color:#94a3b8;line-height:1;">&times;</button>
        <div style="display:inline-flex;align-items:center;gap:0.6rem;background:#e8f4fd;border:1px solid #bfdbfe;color:#1d4ed8;padding:0.5rem 1.2rem;border-radius:999px;font-weight:700;font-size:0.9rem;margin-bottom:1.5rem;">
            <img src="assets/images/telebirr_icon.png" alt="Telebirr" style="width:20px;height:20px;object-fit:contain;"> Telebirr Payment
        </div>
        <h3 style="color:#0f172a;font-size:1.2rem;margin-bottom:0.4rem;">Scan to Pay</h3>
        <p style="color:#64748b;font-size:0.88rem;margin-bottom:1.2rem;">Open your <strong>Telebirr app</strong>, tap <strong>Scan QR</strong>, scan the code, then enter the amount shown below to send payment to <strong>Abinet (******3366)</strong>.</p>

        <!-- Amount — big and prominent -->
        <div style="background:linear-gradient(135deg,#4ade80,#16a34a);border-radius:16px;padding:1.2rem 2rem;margin-bottom:1.2rem;display:inline-block;min-width:240px;">
            <div style="color:rgba(255,255,255,0.8);font-size:0.78rem;letter-spacing:1px;text-transform:uppercase;margin-bottom:4px;">Enter this amount in the app</div>
            <div id="telebirr-amount" style="font-size:2rem;font-weight:900;color:#fff;letter-spacing:-0.5px;">ETB 0.00</div>
        </div>

        <!-- Copy amount button -->
        <div style="margin-bottom:1.2rem;">
            <button type="button" onclick="copyAmount('telebirr-amount')"
                style="background:none;border:1px solid #e2e8f0;border-radius:8px;padding:0.4rem 1rem;font-size:0.82rem;color:#64748b;cursor:pointer;display:inline-flex;align-items:center;gap:0.4rem;">
                <i class='bx bx-copy'></i> Copy amount
            </button>
            <span id="telebirr-copy-msg" style="color:#16a34a;font-size:0.78rem;margin-left:0.5rem;display:none;">Copied!</span>
        </div>
        <div style="border:3px solid #dcfce7;border-radius:16px;padding:0.5rem;display:inline-block;margin-bottom:1.5rem;background:#fff;">
            <img src="assets/images/telebirr_qr.jpg" alt="Telebirr QR Code" style="width:240px;height:auto;object-fit:contain;display:block;border-radius:10px;">
        </div>
        <p style="color:#94a3b8;font-size:0.78rem;margin-bottom:1.5rem;">After sending the payment, click the button below to confirm your order.</p>
        <button onclick="confirmQRPayment('telebirr')" style="width:100%;padding:1rem;background:linear-gradient(135deg,#4ade80,#16a34a);color:#fff;border:none;border-radius:14px;font-size:1rem;font-weight:700;cursor:pointer;box-shadow:0 8px 24px rgba(22,163,74,0.35);">
            ✓ I've Paid — Confirm Order
        </button>
    </div>
</div>

<style>
@keyframes modalPop {
    from { transform:scale(0.85); opacity:0; }
    to   { transform:scale(1);    opacity:1; }
}
</style>

<style>
.form-label {
    display: block;
    margin-bottom: 0.4rem;
    font-weight: 500;
    font-size: 0.9rem;
    color: var(--dark);
}
.form-input {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1.5px solid #e2e8f0;
    border-radius: var(--radius-md);
    font-family: var(--font-main);
    font-size: 0.95rem;
    transition: border-color 0.2s;
    outline: none;
}
.form-input:focus { border-color: var(--primary); }

.payment-option {
    display: flex;
    align-items: center;
    gap: 0.9rem;
    border: 1.5px solid #e2e8f0;
    border-radius: var(--radius-md);
    padding: 0.9rem 1rem;
    cursor: pointer;
    transition: border-color 0.25s, background 0.25s;
}
.payment-option:hover { border-color: var(--primary); background: #f0f4ff; }
.payment-option input[type=radio] { display: none; }
.payment-option.selected { border-color: var(--primary); background: #eef2ff; }
.payment-option-icon { font-size: 1.8rem; }
.w-100 { width: 100%; }
</style>

<script>
function setPayment(method) {
    document.getElementById('payment_method_input').value = method;
    document.querySelectorAll('.payment-option').forEach(el => el.classList.remove('selected'));
    const map = { cash_on_delivery:'opt-cod', cbebirr:'opt-cbebirr', telebirr:'opt-telebirr', stripe:'opt-stripe' };
    document.getElementById(map[method])?.classList.add('selected');

    const btn = document.getElementById('place-order-btn');
    if (method === 'cbebirr') {
        btn.innerHTML = '<i class="bx bx-qr-scan"></i> Pay with CBEBirr';
        btn.style.background = 'linear-gradient(135deg,#6b21a8,#4c1d95)';
    } else if (method === 'telebirr') {
        btn.innerHTML = '<i class="bx bx-qr-scan"></i> Pay with Telebirr';
        btn.style.background = 'linear-gradient(135deg,#4ade80,#16a34a)';
    } else if (method === 'stripe') {
        btn.innerHTML = '<i class="bx bx-credit-card"></i> Pay with Stripe';
        btn.style.background = '#635BFF';
    } else {
        btn.innerHTML = '<i class="bx bx-lock-alt"></i> Place Order';
        btn.style.background = 'var(--success)';
    }
}

function getTotal() {
    const el = document.querySelector('.summary-row.total span:last-child');
    return el ? el.textContent : 'ETB 0.00';
}

function copyAmount(elId) {
    const text = document.getElementById(elId).textContent.replace('ETB ', '').trim();
    navigator.clipboard.writeText(text).then(() => {
        const prefix = elId.split('-')[0]; // 'cbebirr' or 'telebirr'
        const msg = document.getElementById(prefix + '-copy-msg');
        msg.style.display = 'inline';
        setTimeout(() => msg.style.display = 'none', 2000);
    });
}

// Intercept form submit — show QR modal for CBEBirr / Telebirr
document.getElementById('checkout-form').addEventListener('submit', function(e) {
    const method = document.getElementById('payment_method_input').value;
    if (method === 'cbebirr' || method === 'telebirr') {
        e.preventDefault();
        document.getElementById(method + '-amount').textContent = getTotal();
        document.getElementById(method + '-modal').style.display = 'flex';
    }
});

function closeQR(method) {
    document.getElementById(method + '-modal').style.display = 'none';
}

function confirmQRPayment(method) {
    document.getElementById('payment_method_input').value = method;
    document.getElementById(method + '-modal').style.display = 'none';
    document.getElementById('checkout-form').submit();
}

// Close modals on backdrop click
['cbebirr','telebirr'].forEach(m => {
    document.getElementById(m + '-modal').addEventListener('click', function(e) {
        if (e.target === this) closeQR(m);
    });
});

// Pre-select COD
document.getElementById('opt-cod').classList.add('selected');
</script>

<?php include 'includes/footer.php'; ?>
