<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php"); exit();
}
require_once '../includes/db.php';
require_once '../includes/mailer.php';
require_once '../includes/email_templates.php';

$new_messages_count = 0;
try { $new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn(); } catch(Exception $e){}

$id = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: orders.php"); exit(); }

// Handle status update
$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $status = $_POST['status'];
    $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$status, $id]);

    // Auto-mark payment as paid when Shipped or Delivered
    if (in_array($status, ['Shipped', 'Delivered'])) {
        $pdo->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ? AND payment_status != 'paid'")
            ->execute([$id]);
    }

    $order_for_email = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $order_for_email->execute([$id]);
    $oe = $order_for_email->fetch();

    if ($oe && !empty($oe['email'])) {
        $msgs = [
            'Processing' => 'Your order is now being processed and will be prepared for shipment soon.',
            'Shipped'    => 'Great news! Your order has been shipped and is on its way to you.',
            'Delivered'  => 'Your order has been delivered. We hope you love your purchase!',
            'Cancelled'  => 'Your order has been cancelled. If you have any questions, please contact our support team.',
            'Pending'    => 'Your order status has been updated to Pending.',
        ];
        $msg  = $msgs[$status] ?? "Your order status has been updated to: {$status}.";
        $html = email_order_status($oe['name'], (int)$oe['id'], $status, $msg, APP_BASE_URL);
        send_email($oe['email'], "Order #{$oe['id']} Status Update: {$status}", $html, $err, true);
    }
    $flash = 'success';
    header("Location: order_detail.php?id={$id}&updated=1"); exit();
}

// Handle payment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_status'])) {
    $pdo->prepare("UPDATE orders SET payment_status = ? WHERE id = ?")->execute([$_POST['payment_status'], $id]);
    header("Location: order_detail.php?id={$id}&updated=1"); exit();
}

// Fetch order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) { header("Location: orders.php"); exit(); }

// Fetch order items
$items_stmt = $pdo->prepare("
    SELECT oi.*, p.title, p.image_url, p.category
    FROM order_items oi
    LEFT JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = ?
");
$items_stmt->execute([$id]);
$items = $items_stmt->fetchAll();

$status_colors = [
    'Pending'    => ['bg'=>'#fef9c3','color'=>'#854d0e'],
    'Processing' => ['bg'=>'#dbeafe','color'=>'#1e40af'],
    'Shipped'    => ['bg'=>'#e0e7ff','color'=>'#3730a3'],
    'Delivered'  => ['bg'=>'#dcfce7','color'=>'#166534'],
    'Cancelled'  => ['bg'=>'#fee2e2','color'=>'#991b1b'],
];
$sc = $status_colors[$order['status']] ?? ['bg'=>'#f1f5f9','color'=>'#334155'];

$pm_labels = ['cash_on_delivery'=>'ðŸ’µ Cash on Delivery','stripe'=>'ðŸ’³ Stripe','cbebirr'=>'ðŸ’œ CBEBirr','telebirr'=>'ðŸ’š Telebirr','chapa'=>'ðŸ’³ Chapa'];
$pm_label  = $pm_labels[$order['payment_method']] ?? ucwords(str_replace('_',' ',$order['payment_method']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order #<?php echo $id; ?> - Betty Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        :root{--primary:#4f46e5;--dark:#0f172a;--bg:#f8fafc;--text:#334155;--border:#e2e8f0}
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Outfit',sans-serif}
        body{background:var(--bg);color:var(--text);display:flex;min-height:100vh}
        .sidebar{width:250px;background:#fff;border-right:1px solid var(--border);padding:2rem 1rem;flex-shrink:0;overflow-y:auto}
        .logo{font-size:1.5rem;font-weight:700;color:var(--dark);padding:0 1rem;margin-bottom:2rem;display:block;text-decoration:none}
        .logo span{color:var(--primary)}
        .nav-link{display:flex;align-items:center;gap:.8rem;padding:.8rem 1rem;color:var(--text);text-decoration:none;border-radius:.5rem;transition:.3s;margin-bottom:.5rem;font-size:.9rem}
        .nav-link:hover,.nav-link.active{background:var(--primary);color:#fff}
        .nav-badge{margin-left:auto;background:#ef4444;color:#fff;font-size:.72rem;font-weight:800;padding:.1rem .5rem;border-radius:999px}
        .main-content{flex:1;padding:2rem;overflow-y:auto}
        .card{background:#fff;border-radius:1rem;box-shadow:0 2px 12px rgba(0,0,0,.05);padding:1.8rem;margin-bottom:1.5rem}
        .grid-2{display:grid;grid-template-columns:1fr 1fr;gap:1.5rem}
        .row{display:flex;justify-content:space-between;align-items:center;padding:.7rem 0;border-bottom:1px solid var(--border)}
        .row:last-child{border-bottom:none}
        .row-label{color:#64748b;font-size:.9rem}
        .row-value{font-weight:600;font-size:.9rem;color:var(--dark)}
        select{padding:.6rem .9rem;border:1.5px solid var(--border);border-radius:.6rem;font-family:inherit;font-size:.9rem;outline:none;transition:border-color .2s}
        select:focus{border-color:var(--primary)}
        .btn{padding:.7rem 1.4rem;border:none;border-radius:.6rem;cursor:pointer;font-family:inherit;font-size:.9rem;font-weight:600;display:inline-flex;align-items:center;gap:.4rem}
        .btn-primary{background:var(--primary);color:#fff}
        .btn-back{background:#f1f5f9;color:var(--dark);text-decoration:none}
        .logout-btn{padding:.5rem 1rem;background:#ef4444;color:#fff;text-decoration:none;border-radius:.3rem;font-size:.9rem}
        .thumb{width:48px;height:48px;object-fit:cover;border-radius:.5rem;border:1px solid var(--border)}
        .step{display:flex;flex-direction:column;align-items:center;gap:.4rem;flex:1}
        .step-dot{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.9rem;border:2px solid}
    </style>
</head>
<body>
<aside class="sidebar">
    <a href="index.php" class="logo">Bet<span>ty</span>. View</a>
    <nav>
        <a href="index.php" class="nav-link"><i class='bx bxs-dashboard'></i> Dashboard</a>
        <a href="products.php" class="nav-link"><i class='bx bx-shopping-bag'></i> Products</a>
        <a href="categories.php" class="nav-link"><i class='bx bx-category'></i> Categories</a>
        <a href="orders.php" class="nav-link active"><i class='bx bx-receipt'></i> Orders</a>
        <a href="returns.php" class="nav-link"><i class='bx bx-undo'></i> Returns</a>
        <a href="messages.php" class="nav-link">
            <i class='bx bx-envelope'></i> Messages
            <?php if ($new_messages_count > 0): ?><span class="nav-badge"><?php echo $new_messages_count; ?></span><?php endif; ?>
        </a>
        <a href="coupons.php" class="nav-link"><i class='bx bxs-coupon'></i> Coupons</a>
        <a href="flash_sales.php" class="nav-link"><i class='bx bxs-zap'></i> Flash Sales</a>
        <a href="users.php" class="nav-link"><i class='bx bxs-group'></i> Users</a>
        <a href="newsletter.php" class="nav-link"><i class='bx bx-mail-send'></i> Newsletter</a>
        <a href="reports.php" class="nav-link"><i class='bx bx-bar-chart-alt-2'></i> Reports</a>
        <a href="settings.php" class="nav-link"><i class='bx bx-cog'></i> Settings</a>
        <a href="admins.php" class="nav-link"><i class='bx bxs-user-badge'></i> Admins</a>
    </nav>
</aside>

<main class="main-content">

    <!-- Header -->
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;flex-wrap:wrap;gap:1rem;">
        <div style="display:flex;align-items:center;gap:1rem;">
            <a href="orders.php" class="btn btn-back"><i class='bx bx-arrow-back'></i> Orders</a>
        <a href="returns.php" class="nav-link"><i class='bx bx-undo'></i> Returns</a>
            <div>
                <h1 style="color:var(--dark);font-size:1.6rem;font-weight:800;">Order #<?php echo $id; ?></h1>
                <p style="color:#64748b;font-size:.85rem;"><?php echo date('M d, Y \a\t H:i', strtotime($order['created_at'])); ?></p>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:.8rem;">
            <span style="background:<?php echo $sc['bg']; ?>;color:<?php echo $sc['color']; ?>;padding:.4rem 1rem;border-radius:999px;font-weight:700;font-size:.9rem;">
                <?php echo htmlspecialchars($order['status']); ?>
            </span>
            <a href="logout.php" class="logout-btn">Log Out</a>
        </div>
    </div>

    <?php if (isset($_GET['updated'])): ?>
    <div style="background:#f0fdf4;border:1px solid #86efac;color:#166534;padding:.9rem 1.2rem;border-radius:.6rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.5rem;">
        <i class='bx bxs-check-circle'></i> Order updated and customer notified by email.
    </div>
    <?php endif; ?>

    <div class="grid-2">

        <!-- LEFT COLUMN -->
        <div>
            <!-- Order Progress -->
            <div class="card">
                <h3 style="color:var(--dark);margin-bottom:1.5rem;font-size:1rem;">Order Progress</h3>
                <?php
                $steps = ['Pending','Processing','Shipped','Delivered'];
                $current_idx = array_search($order['status'], $steps);
                $cancelled = $order['status'] === 'Cancelled';
                ?>
                <div style="display:flex;align-items:flex-start;position:relative;margin-bottom:1.5rem;">
                    <div style="position:absolute;top:16px;left:calc(10% + 16px);right:calc(10% + 16px);height:2px;background:var(--border);z-index:0;"></div>
                    <?php foreach ($steps as $i => $step):
                        $done   = !$cancelled && $current_idx !== false && $i <= $current_idx;
                        $active = !$cancelled && $current_idx !== false && $i === $current_idx;
                        $icons  = ['bx-clock','bx-cog','bxs-truck','bx-package'];
                    ?>
                    <div class="step">
                        <div class="step-dot" style="background:<?php echo $done ? 'var(--primary)' : '#fff'; ?>;border-color:<?php echo $done ? 'var(--primary)' : 'var(--border)'; ?>;color:<?php echo $done ? '#fff' : '#94a3b8'; ?>;z-index:1;<?php echo $active ? 'box-shadow:0 0 0 4px rgba(79,70,229,0.15);' : ''; ?>">
                            <i class='bx <?php echo $icons[$i]; ?>'></i>
                        </div>
                        <span style="font-size:.72rem;color:<?php echo $done ? 'var(--primary)' : '#94a3b8'; ?>;font-weight:<?php echo $active ? '700' : '400'; ?>;text-align:center;"><?php echo $step; ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($cancelled): ?>
                    <div class="step">
                        <div class="step-dot" style="background:#ef4444;border-color:#ef4444;color:#fff;z-index:1;">
                            <i class='bx bx-x'></i>
                        </div>
                        <span style="font-size:.72rem;color:#ef4444;font-weight:700;text-align:center;">Cancelled</span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Update status form -->
                <form method="POST" style="display:flex;gap:.8rem;align-items:center;flex-wrap:wrap;">
                    <select name="status" style="flex:1;min-width:160px;">
                        <?php foreach (['Pending','Processing','Shipped','Delivered','Cancelled'] as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo $order['status']===$s?'selected':''; ?>><?php echo $s; ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary"><i class='bx bx-check'></i> Update Status</button>
                </form>
                <p style="font-size:.78rem;color:#94a3b8;margin-top:.6rem;"><i class='bx bx-envelope'></i> Customer will be notified by email automatically.</p>
            </div>

            <!-- Order Items -->
            <div class="card">
                <h3 style="color:var(--dark);margin-bottom:1.2rem;font-size:1rem;">Items Ordered (<?php echo count($items); ?>)</h3>
                <?php if (empty($items)): ?>
                <p style="color:#94a3b8;font-size:.9rem;">No items found.</p>
                <?php else: foreach ($items as $item):
                    $img = htmlspecialchars($item['image_url'] ?? '');
                    $img_src = $img ? (str_starts_with($img,'http') ? $img : '../'.$img) : '';
                ?>
                <div style="display:flex;align-items:center;gap:1rem;padding:.8rem 0;border-bottom:1px solid var(--border);">
                    <?php if ($img_src): ?>
                    <img src="<?php echo $img_src; ?>" class="thumb" alt="">
                    <?php else: ?>
                    <div style="width:48px;height:48px;border-radius:.5rem;background:#f1f5f9;display:flex;align-items:center;justify-content:center;color:#94a3b8;"><i class='bx bx-image'></i></div>
                    <?php endif; ?>
                    <div style="flex:1;">
                        <p style="font-weight:600;font-size:.9rem;color:var(--dark);"><?php echo htmlspecialchars($item['title'] ?? 'Product #'.$item['product_id']); ?></p>
                        <p style="font-size:.78rem;color:#94a3b8;"><?php echo ucfirst($item['category'] ?? ''); ?> &bull; Qty: <?php echo (int)$item['quantity']; ?></p>
                    </div>
                    <div style="text-align:right;">
                        <p style="font-weight:700;color:var(--dark);">ETB <?php echo number_format($item['price'] * $item['quantity'], 2); ?></p>
                        <p style="font-size:.78rem;color:#94a3b8;">ETB <?php echo number_format($item['price'], 2); ?> each</p>
                    </div>
                </div>
                <?php endforeach; endif; ?>

                <!-- Totals -->
                <div style="margin-top:1rem;padding-top:1rem;border-top:2px solid var(--border);">
                    <?php
                    $subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
                    $discount = (float)($order['discount_amount'] ?? 0);
                    $total    = (float)$order['total_amount'];
                    $tax      = $total - ($subtotal - $discount);
                    ?>
                    <div class="row"><span class="row-label">Subtotal</span><span class="row-value">ETB <?php echo number_format($subtotal, 2); ?></span></div>
                    <?php if ($discount > 0): ?>
                    <div class="row"><span class="row-label">Discount (<?php echo htmlspecialchars($order['coupon_code'] ?? ''); ?>)</span><span class="row-value" style="color:#16a34a;">- ETB <?php echo number_format($discount, 2); ?></span></div>
                    <?php endif; ?>
                    <div class="row"><span class="row-label">Tax</span><span class="row-value">ETB <?php echo number_format($tax, 2); ?></span></div>
                    <div class="row" style="border-bottom:none;"><span class="row-label" style="font-weight:700;color:var(--dark);font-size:1rem;">Total</span><span class="row-value" style="font-size:1.1rem;color:var(--primary);">ETB <?php echo number_format($total, 2); ?></span></div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN -->
        <div>
            <!-- Customer Info -->
            <div class="card">
                <h3 style="color:var(--dark);margin-bottom:1.2rem;font-size:1rem;"><i class='bx bx-user' style="color:var(--primary);"></i> Customer</h3>
                <div class="row"><span class="row-label">Name</span><span class="row-value"><?php echo htmlspecialchars($order['name']); ?></span></div>
                <div class="row"><span class="row-label">Email</span><a href="mailto:<?php echo htmlspecialchars($order['email']); ?>" style="color:var(--primary);font-size:.9rem;font-weight:600;"><?php echo htmlspecialchars($order['email']); ?></a></div>
            </div>

            <!-- Shipping Address -->
            <div class="card">
                <h3 style="color:var(--dark);margin-bottom:1.2rem;font-size:1rem;"><i class='bx bx-map' style="color:var(--primary);"></i> Shipping Address</h3>
                <div class="row"><span class="row-label">Address</span><span class="row-value"><?php echo htmlspecialchars($order['address']); ?></span></div>
                <div class="row"><span class="row-label">City</span><span class="row-value"><?php echo htmlspecialchars($order['city']); ?></span></div>
                <div class="row"><span class="row-label">ZIP</span><span class="row-value"><?php echo htmlspecialchars($order['zip']); ?></span></div>
            </div>

            <!-- Payment Info -->
            <div class="card">
                <h3 style="color:var(--dark);margin-bottom:1.2rem;font-size:1rem;"><i class='bx bx-credit-card' style="color:var(--primary);"></i> Payment</h3>
                <div class="row"><span class="row-label">Method</span><span class="row-value"><?php echo $pm_label; ?></span></div>
                <div class="row">
                    <span class="row-label">Payment Status</span>
                    <?php
                    $ps_styles = ['paid'=>['#dcfce7','#166534'],'pending'=>['#fef9c3','#854d0e'],'unpaid'=>['#fee2e2','#991b1b']];
                    $ps = $order['payment_status'] ?? 'unpaid';
                    $pss = $ps_styles[$ps] ?? ['#f1f5f9','#334155'];
                    ?>
                    <span style="background:<?php echo $pss[0]; ?>;color:<?php echo $pss[1]; ?>;padding:.2rem .7rem;border-radius:999px;font-size:.82rem;font-weight:700;"><?php echo ucfirst($ps); ?></span>
                </div>
                <!-- Update payment status -->
                <form method="POST" style="display:flex;gap:.6rem;align-items:center;margin-top:1rem;">
                    <select name="payment_status" style="flex:1;">
                        <?php foreach (['unpaid','pending','paid'] as $ps_opt): ?>
                        <option value="<?php echo $ps_opt; ?>" <?php echo ($order['payment_status']??'')===$ps_opt?'selected':''; ?>><?php echo ucfirst($ps_opt); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary" style="padding:.6rem 1rem;font-size:.85rem;"><i class='bx bx-check'></i> Update</button>
                </form>
            </div>

            <!-- Order Meta -->
            <div class="card">
                <h3 style="color:var(--dark);margin-bottom:1.2rem;font-size:1rem;"><i class='bx bx-info-circle' style="color:var(--primary);"></i> Order Info</h3>
                <div class="row"><span class="row-label">Order ID</span><span class="row-value">#<?php echo $order['id']; ?></span></div>
                <div class="row"><span class="row-label">Placed On</span><span class="row-value"><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></span></div>
                <?php if (!empty($order['coupon_code'])): ?>
                <div class="row"><span class="row-label">Coupon Used</span><span class="row-value" style="color:var(--primary);"><?php echo htmlspecialchars($order['coupon_code']); ?></span></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
</body>
</html>
