<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php"); exit();
}
require_once '../includes/db.php';

$new_messages_count = 0;
try { $new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn(); } catch(Exception $e){}

// --- Date range filter ---
$date_from = $_GET['from'] ?? date('Y-m-01');          // first day of current month
$date_to   = $_GET['to']   ?? date('Y-m-d');           // today

// ===================== QUERIES =====================

// 1. Order status breakdown
$order_statuses = $pdo->query("
    SELECT status, COUNT(*) as count, COALESCE(SUM(total_amount),0) as revenue
    FROM orders
    GROUP BY status ORDER BY count DESC
")->fetchAll();

// 2. Orders in date range
$range_orders = $pdo->prepare("
    SELECT COUNT(*) as count, COALESCE(SUM(total_amount),0) as revenue
    FROM orders WHERE DATE(created_at) BETWEEN ? AND ?
");
$range_orders->execute([$date_from, $date_to]);
$range_summary = $range_orders->fetch();

// 3. Revenue by day (last 30 days)
$daily = $pdo->query("
    SELECT DATE(created_at) as day, COUNT(*) as orders, SUM(total_amount) as revenue
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
    GROUP BY DATE(created_at) ORDER BY day ASC
")->fetchAll();

// 4. Payment method breakdown
$payment_methods = $pdo->query("
    SELECT payment_method, COUNT(*) as count, COALESCE(SUM(total_amount),0) as revenue
    FROM orders GROUP BY payment_method ORDER BY count DESC
")->fetchAll();

// 5. Top selling products
$top_products = $pdo->query("
    SELECT p.title, p.category, SUM(oi.quantity) as units_sold, SUM(oi.quantity * oi.price) as revenue
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    GROUP BY oi.product_id ORDER BY units_sold DESC LIMIT 10
")->fetchAll();

// 6. Top categories
$top_categories = $pdo->query("
    SELECT p.category, SUM(oi.quantity) as units_sold, SUM(oi.quantity * oi.price) as revenue
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    GROUP BY p.category ORDER BY revenue DESC
")->fetchAll();

// 7. New customers in date range
$new_customers = $pdo->prepare("SELECT COUNT(*) FROM users WHERE DATE(created_at) BETWEEN ? AND ?");
$new_customers->execute([$date_from, $date_to]);
$new_customers_count = (int)$new_customers->fetchColumn();

// 8. Coupon usage
$coupon_usage = $pdo->query("
    SELECT coupon_code, COUNT(*) as uses, SUM(discount_amount) as total_discount
    FROM orders WHERE coupon_code IS NOT NULL AND coupon_code != ''
    GROUP BY coupon_code ORDER BY uses DESC LIMIT 5
")->fetchAll();

// 9. Low stock count
$low_stock_count = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 10")->fetchColumn();
$out_of_stock    = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock = 0")->fetchColumn();

// 10. Total stats
$totals = $pdo->query("
    SELECT
        COUNT(*) as total_orders,
        COALESCE(SUM(total_amount),0) as total_revenue,
        COALESCE(AVG(total_amount),0) as avg_order
    FROM orders WHERE payment_status IN ('paid','unpaid')
")->fetch();

// Build chart data (last 30 days filled)
$chart_labels = $chart_orders = $chart_revenue = [];
for ($i = 29; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $chart_labels[] = date('M d', strtotime($day));
    $found_o = 0; $found_r = 0;
    foreach ($daily as $d) {
        if ($d['day'] === $day) { $found_o = (int)$d['orders']; $found_r = (float)$d['revenue']; break; }
    }
    $chart_orders[]  = $found_o;
    $chart_revenue[] = $found_r;
}

// Status colors
$status_colors = [
    'Pending'    => ['bg'=>'#fef9c3','color'=>'#854d0e','dot'=>'#f59e0b'],
    'Processing' => ['bg'=>'#dbeafe','color'=>'#1e40af','dot'=>'#3b82f6'],
    'Shipped'    => ['bg'=>'#e0e7ff','color'=>'#3730a3','dot'=>'#6366f1'],
    'Delivered'  => ['bg'=>'#dcfce7','color'=>'#166534','dot'=>'#10b981'],
    'Cancelled'  => ['bg'=>'#fee2e2','color'=>'#991b1b','dot'=>'#ef4444'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reports - Betty Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
        .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;flex-wrap:wrap;gap:1rem}
        .header h1{color:var(--dark);font-size:1.8rem}
        .card{background:#fff;border-radius:1rem;box-shadow:0 2px 12px rgba(0,0,0,.05);padding:1.5rem;margin-bottom:1.5rem}
        .grid-4{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1.2rem;margin-bottom:1.5rem}
        .grid-2{display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem}
        .grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.5rem;margin-bottom:1.5rem}
        .stat-card{background:#fff;border-radius:1rem;box-shadow:0 2px 12px rgba(0,0,0,.05);padding:1.4rem;display:flex;align-items:center;gap:1rem}
        .stat-icon{width:52px;height:52px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0}
        .stat-value{font-size:1.7rem;font-weight:800;color:var(--dark);line-height:1}
        .stat-label{font-size:.8rem;color:#64748b;margin-top:4px}
        .stat-change{font-size:.78rem;margin-top:4px}
        table{width:100%;border-collapse:collapse}
        th,td{padding:.8rem 1rem;text-align:left;border-bottom:1px solid var(--border);font-size:.88rem}
        th{color:#64748b;font-weight:500;font-size:.8rem;text-transform:uppercase;letter-spacing:.5px}
        .section-title{font-size:1rem;font-weight:700;color:var(--dark);margin-bottom:1.2rem;display:flex;align-items:center;gap:.5rem}
        .logout-btn{padding:.5rem 1rem;background:#ef4444;color:#fff;text-decoration:none;border-radius:.3rem;font-size:.9rem}
        .print-btn{padding:.5rem 1.2rem;background:var(--primary);color:#fff;border:none;border-radius:.5rem;cursor:pointer;font-family:inherit;font-size:.9rem;display:inline-flex;align-items:center;gap:.4rem}
        .date-filter{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}
        .date-filter input{padding:.5rem .8rem;border:1.5px solid var(--border);border-radius:.5rem;font-family:inherit;font-size:.88rem;outline:none}
        .date-filter input:focus{border-color:var(--primary)}
        .date-filter button{padding:.5rem 1rem;background:var(--primary);color:#fff;border:none;border-radius:.5rem;cursor:pointer;font-family:inherit;font-size:.88rem}
        .progress-bar{height:8px;background:#f1f5f9;border-radius:999px;overflow:hidden;margin-top:.4rem}
        .progress-fill{height:100%;border-radius:999px;background:linear-gradient(90deg,#4f46e5,#7c3aed)}
        @media print{.sidebar,.header .logout-btn,.header .print-btn,.date-filter{display:none!important}.main-content{padding:0}}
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
        <a href="coupons.php" class="nav-link"><i class='bx bxs-coupon'></i> Coupons</a>
        <a href="flash_sales.php" class="nav-link"><i class='bx bxs-zap'></i> Flash Sales</a>
        <a href="users.php" class="nav-link"><i class='bx bxs-group'></i> Users</a>
        <a href="newsletter.php" class="nav-link"><i class='bx bx-mail-send'></i> Newsletter</a>
        <a href="reports.php" class="nav-link active"><i class='bx bx-bar-chart-alt-2'></i> Reports</a>
        <a href="settings.php" class="nav-link"><i class='bx bx-cog'></i> Settings</a>
        <a href="admins.php" class="nav-link"><i class='bx bxs-user-badge'></i> Admins</a>
    </nav>
</aside>

<main class="main-content">
    <div class="header">
        <div>
            <h1>Reports & Analytics</h1>
            <p style="color:#64748b;font-size:.9rem;margin-top:.2rem;">Generated on <?php echo date('M d, Y \a\t H:i'); ?></p>
        </div>
        <div style="display:flex;gap:.8rem;align-items:center;flex-wrap:wrap;">
            <form method="GET" class="date-filter">
                <span style="font-size:.88rem;color:#64748b;">From</span>
                <input type="date" name="from" value="<?php echo $date_from; ?>">
                <span style="font-size:.88rem;color:#64748b;">To</span>
                <input type="date" name="to" value="<?php echo $date_to; ?>">
                <button type="submit">Filter</button>
            </form>
            <button class="print-btn" onclick="window.print()"><i class='bx bx-printer'></i> Print</button>
            <a href="logout.php" class="logout-btn">Log Out</a>
        </div>
    </div>

    <!-- ===== KPI CARDS ===== -->
    <div class="grid-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#eef2ff;color:#4f46e5;"><i class='bx bx-receipt'></i></div>
            <div>
                <div class="stat-value"><?php echo number_format($totals['total_orders']); ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#f0fdf4;color:#16a34a;"><i class='bx bx-money'></i></div>
            <div>
                <div class="stat-value">ETB <?php echo number_format($totals['total_revenue'], 0); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#fef9c3;color:#854d0e;"><i class='bx bx-trending-up'></i></div>
            <div>
                <div class="stat-value">ETB <?php echo number_format($totals['avg_order'], 0); ?></div>
                <div class="stat-label">Avg Order Value</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#fce7f3;color:#9d174d;"><i class='bx bxs-group'></i></div>
            <div>
                <div class="stat-value"><?php echo $new_customers_count; ?></div>
                <div class="stat-label">New Customers</div>
                <div class="stat-change" style="color:#64748b;"><?php echo $date_from; ?> â€“ <?php echo $date_to; ?></div>
            </div>
        </div>
    </div>

    <!-- ===== DATE RANGE SUMMARY ===== -->
    <div class="grid-2">
        <div class="card">
            <div class="section-title"><i class='bx bx-calendar' style="color:var(--primary);"></i> Period Summary</div>
            <p style="color:#64748b;font-size:.85rem;margin-bottom:1rem;"><?php echo $date_from; ?> to <?php echo $date_to; ?></p>
            <div style="display:flex;justify-content:space-between;padding:.7rem 0;border-bottom:1px solid var(--border);">
                <span style="color:#64748b;">Orders in period</span>
                <strong><?php echo number_format($range_summary['count']); ?></strong>
            </div>
            <div style="display:flex;justify-content:space-between;padding:.7rem 0;">
                <span style="color:#64748b;">Revenue in period</span>
                <strong style="color:#16a34a;">ETB <?php echo number_format($range_summary['revenue'], 2); ?></strong>
            </div>
        </div>

        <!-- Inventory alerts -->
        <div class="card">
            <div class="section-title"><i class='bx bxs-error' style="color:#f59e0b;"></i> Inventory Alerts</div>
            <div style="display:flex;justify-content:space-between;padding:.7rem 0;border-bottom:1px solid var(--border);">
                <span style="color:#64748b;">Low stock (â‰¤10 units)</span>
                <span style="background:#fef3c7;color:#92400e;padding:.2rem .7rem;border-radius:999px;font-size:.82rem;font-weight:600;"><?php echo $low_stock_count; ?> products</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:.7rem 0;">
                <span style="color:#64748b;">Out of stock</span>
                <span style="background:#fee2e2;color:#991b1b;padding:.2rem .7rem;border-radius:999px;font-size:.82rem;font-weight:600;"><?php echo $out_of_stock; ?> products</span>
            </div>
            <a href="products.php" style="display:inline-block;margin-top:.8rem;font-size:.85rem;color:var(--primary);text-decoration:none;">View Products â†’</a>
        </div>
    </div>

    <!-- ===== ORDER STATUS BREAKDOWN ===== -->
    <div class="grid-2">
        <div class="card">
            <div class="section-title"><i class='bx bx-pie-chart-alt-2' style="color:var(--primary);"></i> Orders by Status</div>
            <?php
            $total_o = array_sum(array_column($order_statuses, 'count'));
            foreach ($order_statuses as $os):
                $sc = $status_colors[$os['status']] ?? ['bg'=>'#f1f5f9','color'=>'#334155','dot'=>'#94a3b8'];
                $pct = $total_o > 0 ? round($os['count'] / $total_o * 100) : 0;
            ?>
            <div style="margin-bottom:1rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.3rem;">
                    <div style="display:flex;align-items:center;gap:.5rem;">
                        <div style="width:10px;height:10px;border-radius:50%;background:<?php echo $sc['dot']; ?>;"></div>
                        <span style="font-weight:500;font-size:.9rem;"><?php echo htmlspecialchars($os['status']); ?></span>
                    </div>
                    <div style="display:flex;align-items:center;gap:1rem;">
                        <span style="color:#64748b;font-size:.85rem;">ETB <?php echo number_format($os['revenue'], 0); ?></span>
                        <span style="background:<?php echo $sc['bg']; ?>;color:<?php echo $sc['color']; ?>;padding:.15rem .6rem;border-radius:999px;font-size:.8rem;font-weight:700;"><?php echo $os['count']; ?></span>
                    </div>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $sc['dot']; ?>;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Payment methods -->
        <div class="card">
            <div class="section-title"><i class='bx bx-credit-card' style="color:var(--primary);"></i> Payment Methods</div>
            <?php
            $total_pm = array_sum(array_column($payment_methods, 'count'));
            $pm_colors = ['cash_on_delivery'=>'#f59e0b','stripe'=>'#635BFF','cbebirr'=>'#7c3aed','telebirr'=>'#16a34a','chapa'=>'#1DC071'];
            foreach ($payment_methods as $pm):
                $color = $pm_colors[$pm['payment_method']] ?? '#94a3b8';
                $pct = $total_pm > 0 ? round($pm['count'] / $total_pm * 100) : 0;
                $label = ucwords(str_replace('_',' ',$pm['payment_method']));
            ?>
            <div style="margin-bottom:1rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.3rem;">
                    <div style="display:flex;align-items:center;gap:.5rem;">
                        <div style="width:10px;height:10px;border-radius:50%;background:<?php echo $color; ?>;"></div>
                        <span style="font-weight:500;font-size:.9rem;"><?php echo $label; ?></span>
                    </div>
                    <div style="display:flex;align-items:center;gap:1rem;">
                        <span style="color:#64748b;font-size:.85rem;">ETB <?php echo number_format($pm['revenue'], 0); ?></span>
                        <span style="background:#f1f5f9;color:#334155;padding:.15rem .6rem;border-radius:999px;font-size:.8rem;font-weight:700;"><?php echo $pct; ?>%</span>
                    </div>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $color; ?>;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ===== REVENUE CHART ===== -->
    <div class="card" style="margin-bottom:1.5rem;">
        <div class="section-title"><i class='bx bx-line-chart' style="color:var(--primary);"></i> Revenue & Orders â€” Last 30 Days</div>
        <canvas id="revenueChart" height="70"></canvas>
    </div>

    <!-- ===== TOP PRODUCTS & CATEGORIES ===== -->
    <div class="grid-2">
        <div class="card">
            <div class="section-title"><i class='bx bxs-star' style="color:#f59e0b;"></i> Top 10 Products by Sales</div>
            <table>
                <thead><tr><th>#</th><th>Product</th><th>Units</th><th>Revenue</th></tr></thead>
                <tbody>
                    <?php if (empty($top_products)): ?>
                    <tr><td colspan="4" style="text-align:center;color:#94a3b8;padding:1.5rem;">No sales data yet.</td></tr>
                    <?php else: foreach ($top_products as $i => $p): ?>
                    <tr>
                        <td style="color:#94a3b8;font-weight:600;"><?php echo $i+1; ?></td>
                        <td>
                            <div style="font-weight:500;"><?php echo htmlspecialchars($p['title']); ?></div>
                            <div style="font-size:.78rem;color:#94a3b8;"><?php echo ucfirst($p['category']); ?></div>
                        </td>
                        <td><span style="background:#e0e7ff;color:#3730a3;padding:.2rem .6rem;border-radius:999px;font-size:.8rem;font-weight:600;"><?php echo $p['units_sold']; ?></span></td>
                        <td style="font-weight:600;color:#16a34a;">ETB <?php echo number_format($p['revenue'], 0); ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <div style="display:flex;flex-direction:column;gap:1.5rem;">
            <!-- Top categories -->
            <div class="card" style="margin-bottom:0;">
                <div class="section-title"><i class='bx bx-category' style="color:var(--primary);"></i> Revenue by Category</div>
                <?php
                $max_rev = !empty($top_categories) ? max(array_column($top_categories, 'revenue')) : 1;
                foreach ($top_categories as $cat):
                    $pct = $max_rev > 0 ? round($cat['revenue'] / $max_rev * 100) : 0;
                ?>
                <div style="margin-bottom:.9rem;">
                    <div style="display:flex;justify-content:space-between;font-size:.88rem;margin-bottom:.3rem;">
                        <span style="font-weight:500;"><?php echo htmlspecialchars(ucfirst($cat['category'])); ?></span>
                        <span style="color:#16a34a;font-weight:600;">ETB <?php echo number_format($cat['revenue'], 0); ?></span>
                    </div>
                    <div class="progress-bar"><div class="progress-fill" style="width:<?php echo $pct; ?>%;"></div></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Coupon usage -->
            <div class="card" style="margin-bottom:0;">
                <div class="section-title"><i class='bx bxs-coupon' style="color:#f59e0b;"></i> Top Coupons Used</div>
                <?php if (empty($coupon_usage)): ?>
                <p style="color:#94a3b8;font-size:.88rem;">No coupons used yet.</p>
                <?php else: ?>
                <table>
                    <thead><tr><th>Code</th><th>Uses</th><th>Discount Given</th></tr></thead>
                    <tbody>
                        <?php foreach ($coupon_usage as $cu): ?>
                        <tr>
                            <td style="font-weight:600;color:var(--primary);"><?php echo htmlspecialchars($cu['coupon_code']); ?></td>
                            <td><?php echo $cu['uses']; ?>Ã—</td>
                            <td style="color:#ef4444;">- ETB <?php echo number_format($cu['total_discount'], 0); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

</main>

<script>
const labels  = <?php echo json_encode($chart_labels); ?>;
const orders  = <?php echo json_encode($chart_orders); ?>;
const revenue = <?php echo json_encode($chart_revenue); ?>;

new Chart(document.getElementById('revenueChart'), {
    data: {
        labels,
        datasets: [
            {
                type: 'bar',
                label: 'Revenue (ETB)',
                data: revenue,
                backgroundColor: 'rgba(79,70,229,0.12)',
                borderColor: '#4f46e5',
                borderWidth: 2,
                borderRadius: 6,
                yAxisID: 'y',
            },
            {
                type: 'line',
                label: 'Orders',
                data: orders,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16,185,129,0.08)',
                borderWidth: 2.5,
                pointRadius: 3,
                pointBackgroundColor: '#10b981',
                tension: 0.4,
                fill: true,
                yAxisID: 'y1',
            }
        ]
    },
    options: {
        responsive: true,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { position: 'top' } },
        scales: {
            y:  { beginAtZero: true, position: 'left',  ticks: { callback: v => 'ETB ' + v.toLocaleString() } },
            y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { stepSize: 1 } }
        }
    }
});
</script>
</body>
</html>
