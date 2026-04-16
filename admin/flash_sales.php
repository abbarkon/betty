<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php"); exit();
}
require_once '../includes/db.php';

$new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn();

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM flash_sales WHERE id = ?")->execute([intval($_GET['delete'])]);
    header("Location: flash_sales.php"); exit();
}
if (isset($_GET['toggle'])) {
    $pdo->prepare("UPDATE flash_sales SET is_active = NOT is_active WHERE id = ?")->execute([intval($_GET['toggle'])]);
    header("Location: flash_sales.php"); exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title    = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $discount = intval($_POST['discount_percent'] ?? 10);
    $ends_at  = $_POST['ends_at'] ?? '';
    if (!$title || !$ends_at) {
        $error = 'Title and end date are required.';
    } else {
        $pdo->prepare("INSERT INTO flash_sales (title, subtitle, discount_percent, ends_at) VALUES (?, ?, ?, ?)")
            ->execute([$title, $subtitle, $discount, $ends_at]);
        header("Location: flash_sales.php"); exit();
    }
}

$sales = $pdo->query("SELECT * FROM flash_sales ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Flash Sales - Betty Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        :root{--primary:#4f46e5;--dark:#0f172a;--bg:#f8fafc;--text:#334155;--border:#e2e8f0}
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Outfit',sans-serif}
        body{background:var(--bg);color:var(--text);display:flex;min-height:100vh}
        .sidebar{width:250px;background:#fff;border-right:1px solid var(--border);padding:2rem 1rem}
        .logo{font-size:1.5rem;font-weight:700;color:var(--dark);padding:0 1rem;margin-bottom:2rem;display:block}
        .logo span{color:var(--primary)}
        .nav-link{display:flex;align-items:center;gap:.8rem;padding:.8rem 1rem;color:var(--text);text-decoration:none;border-radius:.5rem;transition:.3s;margin-bottom:.5rem}
        .nav-link:hover,.nav-link.active{background:var(--primary);color:#fff}
        .nav-badge{margin-left:auto;background:#ef4444;color:#fff;font-size:.72rem;font-weight:800;padding:.1rem .5rem;border-radius:999px}
        .main-content{flex:1;padding:2rem;overflow-y:auto}
        .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem}
        .header h1{color:var(--dark);font-size:1.8rem}
        .card{background:#fff;border-radius:1rem;box-shadow:0 4px 6px -1px rgba(0,0,0,.05);padding:1.5rem;margin-bottom:2rem}
        table{width:100%;border-collapse:collapse}
        th,td{padding:.9rem 1rem;text-align:left;border-bottom:1px solid var(--border);font-size:.9rem}
        th{color:#64748b;font-weight:500}
        input,select{padding:.7rem .9rem;border:1px solid var(--border);border-radius:.5rem;font-family:inherit;font-size:.9rem;outline:none}
        input:focus{border-color:var(--primary)}
        .btn{padding:.6rem 1.2rem;border-radius:.5rem;border:none;cursor:pointer;font-size:.9rem;font-family:inherit}
        .btn-primary{background:var(--primary);color:#fff}
        .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:1rem;margin-bottom:1rem}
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
        <a href="flash_sales.php" class="nav-link active"><i class='bx bxs-zap'></i> Flash Sales</a>
        <a href="users.php" class="nav-link"><i class='bx bxs-group'></i> Users</a>
        <a href="newsletter.php" class="nav-link"><i class='bx bx-mail-send'></i> Newsletter</a>
        <a href="reports.php" class="nav-link"><i class='bx bx-bar-chart-alt-2'></i> Reports</a>
        <a href="settings.php" class="nav-link"><i class='bx bx-cog'></i> Settings</a>
        <a href="admins.php" class="nav-link"><i class='bx bxs-user-badge'></i> Admins</a>
    </nav>
</aside>
<main class="main-content">
    <div class="header">
        <h1>Flash Sales</h1>
        <a href="logout.php" style="padding:.5rem 1rem;background:#ef4444;color:#fff;text-decoration:none;border-radius:.3rem;font-size:.9rem;">Log Out</a>
    </div>

    <div class="card">
        <h3 style="margin-bottom:1.2rem;color:var(--dark);">Create Flash Sale</h3>
        <?php if ($error): ?><p style="color:#dc2626;margin-bottom:1rem;"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <form method="POST">
            <div class="grid">
                <div>
                    <label style="display:block;font-size:.85rem;margin-bottom:.3rem;font-weight:500;">Banner Title</label>
                    <input type="text" name="title" placeholder="Flash Sale" required style="width:100%;">
                </div>
                <div>
                    <label style="display:block;font-size:.85rem;margin-bottom:.3rem;font-weight:500;">Subtitle / Message</label>
                    <input type="text" name="subtitle" placeholder="Use code SAVE50 for 10% off!" style="width:100%;">
                </div>
                <div>
                    <label style="display:block;font-size:.85rem;margin-bottom:.3rem;font-weight:500;">Discount % (display only)</label>
                    <input type="number" name="discount_percent" min="1" max="99" value="10" style="width:100%;">
                </div>
                <div>
                    <label style="display:block;font-size:.85rem;margin-bottom:.3rem;font-weight:500;">Ends At</label>
                    <input type="datetime-local" name="ends_at" required style="width:100%;">
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class='bx bx-plus'></i> Create</button>
        </form>
    </div>

    <div class="card">
        <table>
            <thead><tr><th>Title</th><th>Message</th><th>Discount</th><th>Ends At</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (empty($sales)): ?>
                    <tr><td colspan="6" style="text-align:center;color:#94a3b8;">No flash sales yet.</td></tr>
                <?php else: foreach ($sales as $s): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($s['title']); ?></strong></td>
                    <td style="color:#64748b;font-size:.85rem;"><?php echo htmlspecialchars($s['subtitle'] ?? 'â€”'); ?></td>
                    <td><?php echo $s['discount_percent']; ?>%</td>
                    <td><?php echo date('M d, Y H:i', strtotime($s['ends_at'])); ?></td>
                    <td>
                        <span style="background:<?php echo $s['is_active'] ? '#dcfce7' : '#fee2e2'; ?>;color:<?php echo $s['is_active'] ? '#166534' : '#991b1b'; ?>;padding:.2rem .6rem;border-radius:999px;font-size:.8rem;font-weight:600;">
                            <?php echo $s['is_active'] ? 'Active' : 'Inactive'; ?>
                        </span>
                    </td>
                    <td style="display:flex;gap:.5rem;">
                        <a href="flash_sales.php?toggle=<?php echo $s['id']; ?>" style="color:var(--primary);font-size:.85rem;text-decoration:none;"><?php echo $s['is_active'] ? 'Disable' : 'Enable'; ?></a>
                        <a href="flash_sales.php?delete=<?php echo $s['id']; ?>" style="color:#ef4444;font-size:.85rem;text-decoration:none;" onclick="return confirm('Delete?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
