<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php"); exit();
}
require_once '../includes/db.php';

$new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn();

// Handle delete
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([intval($_GET['delete'])]);
    header("Location: coupons.php"); exit();
}

// Handle toggle active
if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE coupons SET is_active = NOT is_active WHERE id = ?")->execute([intval($_GET['toggle'])]);
    header("Location: coupons.php"); exit();
}

$error = '';
// Handle add
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $type = $_POST['discount_type'] ?? 'percent';
    $val  = floatval($_POST['discount_value'] ?? 0);
    $min  = floatval($_POST['min_order'] ?? 0);
    $max  = !empty($_POST['max_uses']) ? intval($_POST['max_uses']) : null;
    $exp  = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;

    if (!$code || $val <= 0) {
        $error = 'Code and discount value are required.';
    } else {
        try {
            $pdo->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_order, max_uses, expires_at) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$code, $type, $val, $min, $max, $exp]);
            header("Location: coupons.php"); exit();
        } catch (Exception $e) {
            $error = 'Coupon code already exists.';
        }
    }
}

$coupons = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Coupons - Betty Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        :root { --primary: #4f46e5; --dark: #0f172a; --bg: #f8fafc; --text: #334155; --border: #e2e8f0; }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Outfit',sans-serif; }
        body { background:var(--bg); color:var(--text); display:flex; min-height:100vh; }
        .sidebar { width:250px; background:#fff; border-right:1px solid var(--border); padding:2rem 1rem; }
        .logo { font-size:1.5rem; font-weight:700; color:var(--dark); padding:0 1rem; margin-bottom:2rem; display:block; }
        .logo span { color:var(--primary); }
        .nav-link { display:flex; align-items:center; gap:0.8rem; padding:0.8rem 1rem; color:var(--text); text-decoration:none; border-radius:0.5rem; transition:0.3s; margin-bottom:0.5rem; }
        .nav-link:hover, .nav-link.active { background:var(--primary); color:#fff; }
        .nav-badge { margin-left:auto; background:#ef4444; color:#fff; font-size:0.72rem; font-weight:800; padding:0.1rem 0.5rem; border-radius:999px; }
        .main-content { flex:1; padding:2rem; overflow-y:auto; }
        .header { display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem; }
        .header h1 { color:var(--dark); font-size:1.8rem; }
        .card { background:#fff; border-radius:1rem; box-shadow:0 4px 6px -1px rgba(0,0,0,0.05); padding:1.5rem; margin-bottom:2rem; }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:0.9rem 1rem; text-align:left; border-bottom:1px solid var(--border); font-size:0.9rem; }
        th { color:#64748b; font-weight:500; }
        input, select { padding:0.7rem 0.9rem; border:1px solid var(--border); border-radius:0.5rem; font-family:inherit; font-size:0.9rem; outline:none; }
        input:focus, select:focus { border-color:var(--primary); }
        .btn { padding:0.6rem 1.2rem; border-radius:0.5rem; border:none; cursor:pointer; font-size:0.9rem; font-family:inherit; }
        .btn-primary { background:var(--primary); color:#fff; }
        .grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(160px,1fr)); gap:1rem; margin-bottom:1rem; }
    </style>
</head>
<body>
<aside class="sidebar">
    <a href="index.php" class="logo">Bet<span>ty</span>. View</a>
    <nav>
        <a href="index.php" class="nav-link"><i class='bx bxs-dashboard'></i> Dashboard</a>
        <a href="products.php" class="nav-link"><i class='bx bx-shopping-bag'></i> Products</a>
        <a href="categories.php" class="nav-link"><i class='bx bx-category'></i> Categories</a>
        <a href="orders.php" class="nav-link"><i class='bx bx-receipt'></i> Orders</a>
        <a href="returns.php" class="nav-link"><i class='bx bx-undo'></i> Returns</a>
        <a href="messages.php" class="nav-link">
            <i class='bx bx-envelope'></i> Messages
            <?php if ($new_messages_count > 0): ?><span class="nav-badge"><?php echo $new_messages_count; ?></span><?php endif; ?>
        </a>
        <a href="coupons.php" class="nav-link active"><i class='bx bxs-coupon'></i> Coupons</a>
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
        <h1>Coupons</h1>
        <a href="logout.php" style="padding:0.5rem 1rem; background:#ef4444; color:#fff; text-decoration:none; border-radius:0.3rem; font-size:0.9rem;">Log Out</a>
    </div>

    <!-- Add Coupon Form -->
    <div class="card">
        <h3 style="margin-bottom:1.2rem; color:var(--dark);">Add New Coupon</h3>
        <?php if ($error): ?>
            <p style="color:#dc2626; margin-bottom:1rem;"><i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <form method="POST">
            <div class="grid">
                <div>
                    <label style="display:block; font-size:0.85rem; margin-bottom:0.3rem; font-weight:500;">Code</label>
                    <input type="text" name="code" placeholder="SAVE20" required style="width:100%; text-transform:uppercase;">
                </div>
                <div>
                    <label style="display:block; font-size:0.85rem; margin-bottom:0.3rem; font-weight:500;">Type</label>
                    <select name="discount_type" style="width:100%;">
                        <option value="percent">Percent (%)</option>
                        <option value="fixed">Fixed (ETB)</option>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:0.85rem; margin-bottom:0.3rem; font-weight:500;">Value</label>
                    <input type="number" name="discount_value" step="0.01" min="0.01" placeholder="10" required style="width:100%;">
                </div>
                <div>
                    <label style="display:block; font-size:0.85rem; margin-bottom:0.3rem; font-weight:500;">Min Order (ETB)</label>
                    <input type="number" name="min_order" step="0.01" min="0" placeholder="0" style="width:100%;">
                </div>
                <div>
                    <label style="display:block; font-size:0.85rem; margin-bottom:0.3rem; font-weight:500;">Max Uses</label>
                    <input type="number" name="max_uses" min="1" placeholder="Unlimited" style="width:100%;">
                </div>
                <div>
                    <label style="display:block; font-size:0.85rem; margin-bottom:0.3rem; font-weight:500;">Expires At</label>
                    <input type="date" name="expires_at" style="width:100%;">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class='bx bx-plus'></i> Add Coupon</button>
        </form>
    </div>

    <!-- Coupons Table -->
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Code</th><th>Discount</th><th>Min Order</th><th>Uses</th><th>Expires</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($coupons)): ?>
                    <tr><td colspan="7" style="text-align:center; color:#94a3b8;">No coupons yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($coupons as $c): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($c['code']); ?></strong></td>
                        <td><?php echo $c['discount_type'] === 'percent' ? $c['discount_value'] . '%' : 'ETB ' . number_format($c['discount_value'], 2); ?></td>
                        <td>ETB <?php echo number_format($c['min_order'], 2); ?></td>
                        <td><?php echo $c['used_count']; ?><?php echo $c['max_uses'] ? ' / ' . $c['max_uses'] : ''; ?></td>
                        <td><?php echo $c['expires_at'] ? date('M d, Y', strtotime($c['expires_at'])) : 'â€”'; ?></td>
                        <td>
                            <span style="background:<?php echo $c['is_active'] ? '#dcfce7' : '#fee2e2'; ?>; color:<?php echo $c['is_active'] ? '#166534' : '#991b1b'; ?>; padding:0.2rem 0.6rem; border-radius:999px; font-size:0.8rem; font-weight:600;">
                                <?php echo $c['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td style="display:flex; gap:0.5rem;">
                            <a href="coupons.php?toggle=<?php echo $c['id']; ?>" style="color:var(--primary); font-size:0.85rem; text-decoration:none;"><?php echo $c['is_active'] ? 'Disable' : 'Enable'; ?></a>
                            <a href="coupons.php?delete=<?php echo $c['id']; ?>" style="color:#ef4444; font-size:0.85rem; text-decoration:none;" onclick="return confirm('Delete this coupon?')">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
