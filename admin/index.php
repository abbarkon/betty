<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once '../includes/db.php';

// Fetch Dashboard Stats
$stats = [
    'total_orders' => 0,
    'total_revenue' => 0,
    'total_products' => 0
];
$new_messages_count = 0;

try {
    // Orders + Revenue
    $stmt = $pdo->query("SELECT COUNT(id) as ord_count, SUM(total_amount) as rev FROM orders");
    $row = $stmt->fetch();
    $stats['total_orders'] = $row['ord_count'] ?? 0;
    $stats['total_revenue'] = $row['rev'] ?? 0;

    // Products
    $stmt = $pdo->query("SELECT COUNT(id) as prod_count FROM products");
    $stats['total_products'] = $stmt->fetch()['prod_count'] ?? 0;

    // Recent Orders
    $recent_orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5")->fetchAll();

    // New messages badge
    $new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn();

    // Revenue last 7 days for chart
    $chart_data = $pdo->query("
        SELECT DATE(created_at) as day, SUM(total_amount) as revenue
        FROM orders
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(created_at)
        ORDER BY day ASC
    ")->fetchAll();

    // Low stock products (stock <= 10)
    $low_stock = $pdo->query("SELECT id, title, stock FROM products WHERE stock <= 10 ORDER BY stock ASC LIMIT 5")->fetchAll();

    // Registered users count
    $stats['total_users'] = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
}
catch (Exception $e) {
    $error = "Database Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Betty</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://unpkg.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        :root { --primary: #4f46e5; --dark: #0f172a; --bg: #f8fafc; --text: #334155; --border: #e2e8f0; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Outfit', sans-serif; }
        body { background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }
        
        /* Sidebar */
        .sidebar { width: 250px; background: #fff; border-right: 1px solid var(--border); padding: 2rem 1rem; }
        .logo { font-size: 1.5rem; font-weight: 700; color: var(--dark); padding: 0 1rem; margin-bottom: 2rem; }
        .logo span { color: var(--primary); }
        .nav-link { display: flex; align-items: center; gap: 0.8rem; padding: 0.8rem 1rem; color: var(--text); text-decoration: none; border-radius: 0.5rem; transition: 0.3s; margin-bottom: 0.5rem; }
        .nav-link:hover, .nav-link.active { background: var(--primary); color: #fff; }
        .nav-link i { font-size: 1.2rem; }
        .nav-badge { margin-left: auto; background:#ef4444; color:#fff; font-size:0.72rem; font-weight:800; padding:0.1rem 0.5rem; border-radius:999px; }
        
        /* Main Content */
        .main-content { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .header h1 { color: var(--dark); font-size: 1.8rem; }
        .logout-btn { padding: 0.5rem 1rem; background: #ef4444; color: #fff; text-decoration: none; border-radius: 0.3rem; font-size: 0.9rem; }
        
        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: #fff; padding: 1.5rem; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .stat-card h3 { font-size: 0.9rem; color: #64748b; margin-bottom: 0.5rem; text-transform: uppercase; }
        .stat-card .value { font-size: 2rem; font-weight: 700; color: var(--dark); }
        
        /* Tables */
        .table-container { background: #fff; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); padding: 1.5rem; }
        .table-container h2 { margin-bottom: 1rem; font-size: 1.3rem; color: var(--dark); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid var(--border); }
        th { color: #64748b; font-weight: 500; font-size: 0.9rem; }
        .badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 1rem; font-size: 0.8rem; background: #e0e7ff; color: var(--primary); }
    </style>
</head>
<body>

    <aside class="sidebar">
        <a href="index.php" class="logo" style="text-decoration:none;">Bet<span>ty</span>. View</a>
        <nav>
            <a href="index.php" class="nav-link active"><i class='bx bxs-dashboard'></i> Dashboard</a>
            <a href="products.php" class="nav-link"><i class='bx bx-shopping-bag'></i> Products</a>
        <a href="categories.php" class="nav-link"><i class='bx bx-category'></i> Categories</a>
            <a href="orders.php" class="nav-link"><i class='bx bx-receipt'></i> Orders</a>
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
            <h1>Overview</h1>
            <a href="logout.php" class="logout-btn">Log Out</a>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <div class="value">ETB <?php echo number_format($stats['total_revenue'], 2); ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Orders</h3>
                <div class="value"><?php echo $stats['total_orders']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Products</h3>
                <div class="value"><?php echo $stats['total_products']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Registered Users</h3>
                <div class="value"><?php echo $stats['total_users']; ?></div>
            </div>
        </div>

        <!-- Revenue Chart -->
        <div class="table-container" style="margin-bottom:2rem;">
            <h2>Revenue â€” Last 7 Days</h2>
            <canvas id="revenueChart" height="80"></canvas>
        </div>

        <!-- Low Stock Alert -->
        <?php if (!empty($low_stock)): ?>
        <div class="table-container" style="margin-bottom:2rem; border-left:4px solid #f59e0b;">
            <h2 style="color:#b45309;"><i class='bx bxs-error' style="color:#f59e0b;"></i> Low Stock Alert</h2>
            <table>
                <thead><tr><th>Product</th><th>Stock Remaining</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($low_stock as $ls): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ls['title']); ?></td>
                        <td><span style="background:#fef3c7; color:#92400e; padding:0.2rem 0.6rem; border-radius:1rem; font-size:0.85rem; font-weight:600;"><?php echo (int)$ls['stock']; ?> left</span></td>
                        <td><a href="product_form.php?id=<?php echo $ls['id']; ?>" style="color:var(--primary); font-size:0.9rem;">Update Stock</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <div class="table-container">
            <h2>Recent Orders</h2>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_orders)): ?>
                        <tr><td colspan="5" style="text-align:center;">No recent orders.</td></tr>
                    <?php
else: ?>
                        <?php foreach ($recent_orders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['id']; ?></td>
                            <td><?php echo htmlspecialchars($order['name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                            <td>ETB <?php echo number_format($order['total_amount'], 2); ?></td>
                            <td><span class="badge"><?php echo htmlspecialchars($order['status']); ?></span></td>
                        </tr>
                        <?php
    endforeach; ?>
                    <?php
endif; ?>
                </tbody>
            </table>
        </div>
    </main>

<?php
// Build chart labels/data from DB results
$chart_labels = [];
$chart_values = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $chart_labels[] = date('M d', strtotime($day));
    $found = 0;
    foreach (($chart_data ?? []) as $cd) {
        if ($cd['day'] === $day) { $found = (float)$cd['revenue']; break; }
    }
    $chart_values[] = $found;
}
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($chart_labels); ?>,
        datasets: [{
            label: 'Revenue (ETB)',
            data: <?php echo json_encode($chart_values); ?>,
            backgroundColor: 'rgba(79,70,229,0.15)',
            borderColor: '#4f46e5',
            borderWidth: 2,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { callback: v => 'ETB ' + v } } }
    }
});
</script>
</body>
</html>
