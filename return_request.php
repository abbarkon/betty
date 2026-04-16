<?php
require_once 'includes/bootstrap.php';
require_once 'includes/mailer.php';
require_once 'includes/email_templates.php';

// Must be logged in
if (empty($_SESSION['user_id'])) {
    header("Location: login.php?redirect=account.php"); exit();
}

$user_id = (int)$_SESSION['user_id'];
$error   = '';
$success = false;

// Pre-fill order_id from URL
$prefill_order = (int)($_GET['order_id'] ?? 0);

// Fetch user's delivered orders (only delivered orders can be returned)
$orders_stmt = $pdo->prepare("
    SELECT id, total_amount, created_at, status
    FROM orders
    WHERE user_id = ? AND status = 'Delivered'
    ORDER BY created_at DESC
");
$orders_stmt->execute([$user_id]);
$my_orders = $orders_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $order_id = (int)($_POST['order_id'] ?? 0);
    $reason   = trim($_POST['reason'] ?? '');
    $details  = trim($_POST['details'] ?? '');

    // Validate order belongs to user and is delivered
    $check = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? AND status = 'Delivered'");
    $check->execute([$order_id, $user_id]);
    $order = $check->fetch();

    if (!$order) {
        $error = 'Invalid order. Only delivered orders can be returned.';
    } elseif (!$reason) {
        $error = 'Please select a reason for the return.';
    } else {
        // Check no existing pending/approved return for this order
        $existing = $pdo->prepare("SELECT id FROM return_requests WHERE order_id = ? AND status IN ('Pending','Approved')");
        $existing->execute([$order_id]);
        if ($existing->fetch()) {
            $error = 'A return request for this order already exists.';
        } else {
            $pdo->prepare("INSERT INTO return_requests (order_id, user_id, customer_name, customer_email, reason, details) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$order_id, $user_id, $_SESSION['user_name'], $_SESSION['user_email'], $reason, $details]);

            // Notify admin
            $admin_email = env_string('ADMIN_EMAIL', 'abbarkon@gmail.com');
            $body  = "New return request received.\n\n";
            $body .= "Order #: {$order_id}\n";
            $body .= "Customer: {$_SESSION['user_name']} ({$_SESSION['user_email']})\n";
            $body .= "Reason: {$reason}\n";
            $body .= "Details: {$details}\n\n";
            $body .= "Review: " . APP_BASE_URL . "/admin/returns.php";
            send_email($admin_email, "New Return Request — Order #{$order_id}", $body, $err);

            $success = true;
        }
    }
}

$page_css = 'home';
include 'includes/header.php';
?>

<main class="section-padding" style="background:var(--bg-color);min-height:70vh;">
    <div class="page-header">
        <div class="container">
            <h1>Request a Return</h1>
            <div class="breadcrumb">
                <a href="index.php">Home</a> /
                <a href="account.php">My Account</a> /
                <span>Return Request</span>
            </div>
        </div>
    </div>

    <div class="container" style="max-width:620px;margin:3rem auto;">

        <?php if ($success): ?>
        <div style="background:#fff;border-radius:1rem;padding:3rem 2rem;text-align:center;box-shadow:0 4px 6px -1px rgba(0,0,0,.05);">
            <div style="font-size:4rem;margin-bottom:1rem;">✅</div>
            <h2 style="color:#0f172a;margin-bottom:.8rem;">Return Request Submitted</h2>
            <p style="color:#64748b;margin-bottom:2rem;line-height:1.7;">
                We've received your return request and will review it within <strong>1–2 business days</strong>.
                You'll receive an email once it's been processed.
            </p>
            <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
                <a href="account.php" class="btn btn-primary">My Account</a>
                <a href="index.php" class="btn" style="background:#f1f5f9;color:#334155;">Continue Shopping</a>
            </div>
        </div>

        <?php else: ?>
        <div style="background:#fff;border-radius:1rem;padding:2.5rem;box-shadow:0 4px 6px -1px rgba(0,0,0,.05);">
            <h3 style="color:#0f172a;margin-bottom:.4rem;">Return Request Form</h3>
            <p style="color:#64748b;font-size:.9rem;margin-bottom:1.8rem;">
                Returns are accepted within <strong>30 days</strong> of delivery for unused items in original condition.
                <a href="shipping.php" style="color:var(--primary-color);">View full policy</a>
            </p>

            <?php if ($error): ?>
            <div style="background:#fef2f2;border:1px solid #fca5a5;color:#dc2626;padding:.9rem 1.2rem;border-radius:.6rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.5rem;">
                <i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>

            <?php if (empty($my_orders)): ?>
            <div style="text-align:center;padding:2rem;color:#64748b;">
                <i class='bx bx-package' style="font-size:3rem;display:block;margin-bottom:1rem;color:#cbd5e1;"></i>
                <p>You have no delivered orders eligible for return.</p>
                <a href="index.php" class="btn btn-primary" style="margin-top:1rem;display:inline-block;">Shop Now</a>
            </div>
            <?php else: ?>

            <form method="POST">
                <?php echo csrf_field(); ?>

                <div style="margin-bottom:1.2rem;">
                    <label style="display:block;font-weight:600;font-size:.9rem;color:#0f172a;margin-bottom:.5rem;">Select Order</label>
                    <select name="order_id" required style="width:100%;padding:.8rem 1rem;border:1.5px solid #e2e8f0;border-radius:.6rem;font-family:inherit;font-size:.95rem;outline:none;">
                        <option value="">— Choose an order —</option>
                        <?php foreach ($my_orders as $o): ?>
                        <option value="<?php echo $o['id']; ?>" <?php echo $prefill_order === $o['id'] ? 'selected' : ''; ?>>
                            Order #<?php echo $o['id']; ?> — ETB <?php echo number_format($o['total_amount'], 2); ?> — <?php echo date('M d, Y', strtotime($o['created_at'])); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="margin-bottom:1.2rem;">
                    <label style="display:block;font-weight:600;font-size:.9rem;color:#0f172a;margin-bottom:.5rem;">Reason for Return</label>
                    <select name="reason" required style="width:100%;padding:.8rem 1rem;border:1.5px solid #e2e8f0;border-radius:.6rem;font-family:inherit;font-size:.95rem;outline:none;">
                        <option value="">— Select a reason —</option>
                        <option value="Defective / Damaged">Defective / Damaged product</option>
                        <option value="Wrong item received">Wrong item received</option>
                        <option value="Not as described">Not as described</option>
                        <option value="Changed my mind">Changed my mind</option>
                        <option value="Size / Fit issue">Size / Fit issue</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div style="margin-bottom:1.8rem;">
                    <label style="display:block;font-weight:600;font-size:.9rem;color:#0f172a;margin-bottom:.5rem;">Additional Details <span style="color:#94a3b8;font-weight:400;">(optional)</span></label>
                    <textarea name="details" rows="4" placeholder="Describe the issue in more detail..."
                        style="width:100%;padding:.8rem 1rem;border:1.5px solid #e2e8f0;border-radius:.6rem;font-family:inherit;font-size:.95rem;outline:none;resize:vertical;"></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;padding:1rem;font-size:1rem;">
                    <i class='bx bx-send'></i> Submit Return Request
                </button>
            </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
