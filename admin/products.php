<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php"); exit();
}
require_once '../includes/db.php';

$new_messages_count = 0;
try {
    $new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn();
} catch (Exception $e) {}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([intval($_GET['delete'])]);
    header("Location: products.php"); exit();
}

$products = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Products - Betty Admin</title>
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
        .btn-primary{padding:.6rem 1.2rem;background:var(--primary);color:#fff;text-decoration:none;border-radius:.5rem;font-size:.9rem;display:inline-flex;align-items:center;gap:.5rem;border:none;cursor:pointer}
        .logout-btn{padding:.5rem 1rem;background:#ef4444;color:#fff;text-decoration:none;border-radius:.3rem;font-size:.9rem}
        .table-container{background:#fff;border-radius:1rem;box-shadow:0 4px 6px -1px rgba(0,0,0,.05);padding:1.5rem;overflow-x:auto}
        table{width:100%;border-collapse:collapse}
        th,td{padding:.9rem 1rem;text-align:left;border-bottom:1px solid var(--border);font-size:.9rem}
        th{color:#64748b;font-weight:500}
        .thumb{width:52px;height:52px;object-fit:cover;border-radius:.5rem;border:1px solid var(--border)}
        .actions a{margin-right:.5rem;color:#64748b;font-size:1.2rem;text-decoration:none}
        .actions a:hover{color:var(--primary)}
        .actions a.delete:hover{color:#ef4444}
        .stock-low{color:#f59e0b;font-weight:600}
        .stock-out{color:#ef4444;font-weight:600}
    </style>
</head>
<body>
<aside class="sidebar">
    <a href="index.php" class="logo">Bet<span>ty</span>. View</a>
    <nav>
        <a href="index.php" class="nav-link"><i class='bx bxs-dashboard'></i> Dashboard</a>
        <a href="products.php" class="nav-link active"><i class='bx bx-shopping-bag'></i> Products</a>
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
        <h1>Products (<?php echo count($products); ?>)</h1>
        <div style="display:flex;gap:.8rem;align-items:center;">
            <a href="product_form.php" class="btn-primary"><i class='bx bx-plus'></i> Add New</a>
            <a href="telegram_broadcast.php" style="padding:.6rem 1.2rem;background:#0088cc;color:#fff;text-decoration:none;border-radius:.5rem;font-size:.9rem;display:inline-flex;align-items:center;gap:.4rem;"><i class='bx bxl-telegram'></i> Broadcast</a>
            <a href="logout.php" class="logout-btn">Log Out</a>
        </div>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Image</th><th>Title</th><th>Category</th>
                    <th>Price</th><th>Stock</th><th>Trending</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <?php $src = htmlspecialchars($p['image_url']); ?>
                        <img src="<?php echo str_starts_with($src,'http') ? $src : '../'.$src; ?>" class="thumb" alt="">
                    </td>
                    <td style="font-weight:500;"><?php echo htmlspecialchars($p['title']); ?></td>
                    <td><?php echo htmlspecialchars(ucfirst($p['category'])); ?></td>
                    <td>ETB <?php echo number_format($p['price'], 2); ?></td>
                    <td>
                        <?php $stock = (int)($p['stock'] ?? 0); ?>
                        <?php if ($stock === 0): ?>
                            <span class="stock-out">Out of Stock</span>
                        <?php elseif ($stock <= 10): ?>
                            <span class="stock-low"><?php echo $stock; ?> left</span>
                        <?php else: ?>
                            <?php echo $stock; ?>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $p['is_trending'] ? '<i class="bx bxs-star" style="color:#f59e0b;"></i>' : 'â€”'; ?></td>
                    <td class="actions">
                        <a href="product_form.php?id=<?php echo $p['id']; ?>" title="Edit"><i class='bx bx-edit'></i></a>
                        <a href="products.php?delete=<?php echo $p['id']; ?>" class="delete" title="Delete" onclick="return confirm('Delete this product?')"><i class='bx bx-trash'></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
