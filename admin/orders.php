<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php"); exit();
}
require_once '../includes/db.php';
require_once '../includes/mailer.php';
require_once '../includes/email_templates.php';

$new_messages_count = 0;
try {
    $new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn();
} catch (Exception $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $id     = intval($_POST['order_id']);
    $status = $_POST['status'];

    $order = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $order->execute([$id]);
    $order = $order->fetch();

    $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$status, $id]);

    // Auto-mark payment as paid when Shipped or Delivered
    if (in_array($status, ['Shipped', 'Delivered'])) {
        $pdo->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ? AND payment_status != 'paid'")
            ->execute([$id]);
    }

    if ($order && !empty($order['email'])) {
        $status_messages = [
            'Processing' => 'Your order is now being processed and will be prepared for shipment soon.',
            'Shipped'    => 'Great news! Your order has been shipped and is on its way to you.',
            'Delivered'  => 'Your order has been delivered. We hope you love your purchase!',
            'Cancelled'  => 'Your order has been cancelled. If you have any questions, please contact our support team.',
            'Pending'    => 'Your order status has been updated to Pending.',
        ];
        $msg  = $status_messages[$status] ?? "Your order status has been updated to: {$status}.";
        $html = email_order_status($order['name'], (int)$order['id'], $status, $msg, APP_BASE_URL);
        send_email($order['email'], "Order #{$order['id']} Status Update: {$status}", $html, $err, true);
    }
    header("Location: orders.php"); exit();
}

$orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Orders - Betty Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        :root{--primary:#4f46e5;--dark:#0f172a;--bg:#f8fafc;--text:#334155;--border:#e2e8f0}
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Outfit',sans-serif}
        body{background:var(--bg);color:var(--text);display:flex;min-height:100vh}
        .sidebar{width:250px;background:#fff;border-right:1px solid var(--border);padding:2rem 1rem;flex-shrink:0}
        .logo{font-size:1.5rem;font-weight:700;color:var(--dark);padding:0 1rem;margin-bottom:2rem;display:block;text-decoration:none}
        .logo span{color:var(--primary)}
        .nav-link{display:flex;align-items:center;gap:.8rem;padding:.8rem 1rem;color:var(--text);text-decoration:none;border-radius:.5rem;transition:.3s;margin-bottom:.5rem}
        .nav-link:hover,.nav-link.active{background:var(--primary);color:#fff}
        .nav-badge{margin-left:auto;background:#ef4444;color:#fff;font-size:.72rem;font-weight:800;padding:.1rem .5rem;border-radius:999px}
        .main-content{flex:1;padding:2rem;overflow-y:auto}
        .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem}
        .header h1{color:var(--dark);font-size:1.8rem}
        .table-container{background:#fff;border-radius:1rem;box-shadow:0 4px 6px -1px rgba(0,0,0,.05);padding:1.5rem;overflow-x:auto}
        table{width:100%;border-collapse:collapse;min-width:800px}
        th,td{padding:.9rem 1rem;text-align:left;border-bottom:1px solid var(--border);font-size:.9rem}
        th{color:#64748b;font-weight:500}
        .status-select{padding:.4rem;border:1px solid var(--border);border-radius:.3rem;font-family:inherit;font-size:.85rem;outline:none}
        .btn-update{padding:.4rem .8rem;background:var(--primary);color:#fff;border:none;border-radius:.3rem;cursor:pointer;font-size:.8rem}
        .badge{display:inline-block;padding:.2rem .6rem;border-radius:1rem;font-size:.78rem;font-weight:500}
        .badge-chapa{background:#d1fae5;color:#065f46}
        .badge-stripe{background:#e0e7ff;color:#3730a3}
        .badge-cod{background:#fef3c7;color:#92400e}
        .badge-paid{background:#d1fae5;color:#065f46}
        .badge-unpaid{background:#fee2e2;color:#991b1b}
        .badge-pending{background:#fef3c7;color:#92400e}
        .logout-btn{padding:.5rem 1rem;background:#ef4444;color:#fff;text-decoration:none;border-radius:.3rem;font-size:.9rem}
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
    <div class="header">
        <h1>Customer Orders</h1>
        <a href="logout.php" class="logout-btn">Log Out</a>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Order ID</th><th>Customer</th><th>Email</th><th>Date</th>
                    <th>Payment</th><th>Pay Status</th><th>Total</th><th>Order Status</th><th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:2rem;">No orders found.</td></tr>
                <?php else: foreach ($orders as $o):
                    $pm = $o['payment_method'] ?? 'cash_on_delivery';
                    $ps = $o['payment_status'] ?? 'unpaid';
                    $pm_class = match($pm) { 'chapa' => 'badge-chapa', 'stripe' => 'badge-stripe', default => 'badge-cod' };
                    $pm_label = match($pm) { 'chapa' => 'ðŸ’³ Chapa', 'stripe' => 'ðŸ’³ Stripe', default => 'ðŸ’µ Cash' };
                    $ps_class = match($ps) { 'paid' => 'badge-paid', 'pending' => 'badge-pending', default => 'badge-unpaid' };
                ?>
                <tr>
                    <td><strong>#<?php echo $o['id']; ?></strong></td>
                    <td><?php echo htmlspecialchars($o['name']); ?></td>
                    <td style="font-size:.85rem;color:#64748b;"><?php echo htmlspecialchars($o['email']); ?></td>
                    <td style="font-size:.85rem;"><?php echo date('M d, Y', strtotime($o['created_at'])); ?></td>
                    <td><span class="badge <?php echo $pm_class; ?>"><?php echo $pm_label; ?></span></td>
                    <td><span class="badge <?php echo $ps_class; ?>"><?php echo ucfirst($ps); ?></span></td>
                    <td style="font-weight:600;">ETB <?php echo number_format($o['total_amount'], 2); ?></td>
                    <td>
                        <form action="orders.php" method="POST" style="display:flex;gap:.5rem;align-items:center;">
                            <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                            <select name="status" class="status-select">
                                <?php foreach (['Pending','Processing','Shipped','Delivered','Cancelled'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php if ($o['status'] == $s) echo 'selected'; ?>><?php echo $s; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn-update">Update</button>
                        </form>
                    </td>
                    <td>
                        <a href="order_detail.php?id=<?php echo $o['id']; ?>" style="display:inline-flex;align-items:center;gap:.3rem;background:#eef2ff;color:var(--primary);padding:.4rem .8rem;border-radius:.4rem;font-size:.82rem;font-weight:600;text-decoration:none;white-space:nowrap;">
                            <i class='bx bx-show'></i> View
                        </a>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
