<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php"); exit();
}
require_once '../includes/db.php';

$new_messages_count = 0;
try { $new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn(); } catch(Exception $e){}

$messages = [];
try {
    $messages = $pdo->query("SELECT * FROM telegram_messages ORDER BY received_at DESC LIMIT 100")->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Telegram Messages - Betty Admin</title>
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
        .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem}
        .header h1{color:var(--dark);font-size:1.8rem}
        .msg-card{background:#fff;border-radius:1rem;box-shadow:0 2px 8px rgba(0,0,0,.05);padding:1.2rem 1.5rem;margin-bottom:1rem;border-left:4px solid #0088cc;}
        .msg-card.is-reply{border-left-color:#7c3aed;}
        .logout-btn{padding:.5rem 1rem;background:#ef4444;color:#fff;text-decoration:none;border-radius:.3rem;font-size:.9rem}
    </style>
</head>
<body>
<aside class="sidebar">
    <a href="index.php" class="logo">Bet<span>ty</span>. View</a>
    <nav>
        <a href="index.php" class="nav-link"><i class='bx bxs-dashboard'></i> Dashboard</a>
        <a href="products.php" class="nav-link"><i class='bx bx-shopping-bag'></i> Products</a>
        <a href="orders.php" class="nav-link"><i class='bx bx-receipt'></i> Orders</a>
        <a href="returns.php" class="nav-link"><i class='bx bx-undo'></i> Returns</a>
        <a href="messages.php" class="nav-link">
            <i class='bx bx-envelope'></i> Messages
            <?php if ($new_messages_count > 0): ?><span class="nav-badge"><?php echo $new_messages_count; ?></span><?php endif; ?>
        </a>
        <a href="telegram_messages.php" class="nav-link active"><i class='bx bxl-telegram'></i> Telegram</a>
        <a href="coupons.php" class="nav-link"><i class='bx bxs-coupon'></i> Coupons</a>
        <a href="reports.php" class="nav-link"><i class='bx bx-bar-chart-alt-2'></i> Reports</a>
        <a href="settings.php" class="nav-link"><i class='bx bx-cog'></i> Settings</a>
        <a href="admins.php" class="nav-link"><i class='bx bxs-user-badge'></i> Admins</a>
    </nav>
</aside>
<main class="main-content">
    <div class="header">
        <div>
            <h1>Telegram Group Messages</h1>
            <p style="color:#64748b;font-size:.88rem;margin-top:.2rem;">Last 100 messages from your group</p>
        </div>
        <a href="logout.php" class="logout-btn">Log Out</a>
    </div>

    <?php if (empty($messages)): ?>
    <div style="text-align:center;padding:4rem;background:#fff;border-radius:1rem;box-shadow:0 2px 8px rgba(0,0,0,.05);">
        <i class='bxl-telegram' style="font-size:3rem;color:#0088cc;display:block;margin-bottom:1rem;"></i>
        <h3 style="color:#0f172a;margin-bottom:.5rem;">No messages yet</h3>
        <p style="color:#64748b;font-size:.9rem;">Messages from your Telegram group will appear here once the webhook is set up.</p>
    </div>
    <?php else: ?>
    <?php foreach ($messages as $m): ?>
    <div class="msg-card <?php echo $m['is_reply'] ? 'is-reply' : ''; ?>">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.6rem;">
            <div style="display:flex;align-items:center;gap:.6rem;">
                <div style="width:36px;height:36px;border-radius:50%;background:#0088cc;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.9rem;flex-shrink:0;">
                    <?php echo strtoupper(mb_substr($m['from_name'],0,1)); ?>
                </div>
                <div>
                    <span style="font-weight:600;color:#0f172a;"><?php echo htmlspecialchars($m['from_name']); ?></span>
                    <?php if ($m['username']): ?>
                    <span style="color:#0088cc;font-size:.82rem;margin-left:.3rem;">@<?php echo htmlspecialchars($m['username']); ?></span>
                    <?php endif; ?>
                    <?php if ($m['is_reply']): ?>
                    <span style="background:#e0e7ff;color:#3730a3;font-size:.72rem;font-weight:700;padding:.1rem .5rem;border-radius:999px;margin-left:.4rem;">Reply</span>
                    <?php endif; ?>
                </div>
            </div>
            <span style="color:#94a3b8;font-size:.78rem;"><?php echo date('M d, Y H:i', strtotime($m['received_at'])); ?></span>
        </div>

        <?php if ($m['is_reply'] && $m['replied_to']): ?>
        <div style="background:#f8fafc;border-left:3px solid #e2e8f0;border-radius:0 6px 6px 0;padding:.6rem .9rem;margin-bottom:.6rem;color:#94a3b8;font-size:.82rem;line-height:1.5;">
            <?php echo htmlspecialchars(mb_substr($m['replied_to'],0,120)); ?><?php echo mb_strlen($m['replied_to'])>120?'…':''; ?>
        </div>
        <?php endif; ?>

        <p style="color:#334155;font-size:.92rem;line-height:1.7;"><?php echo nl2br(htmlspecialchars($m['message'])); ?></p>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
