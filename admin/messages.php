<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db.php';
require_once '../includes/bootstrap.php';

// Handle missing table gracefully
$table_missing = false;
$table_error = '';
$new_messages_count = 0;
$flash = '';

try {
    $new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn();
} catch (Exception $e) {
    $new_messages_count = 0;
}

// CSRF for admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
}

// Handle minimal status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_id'], $_POST['status'])) {
    $id = intval($_POST['message_id']);
    $status = $_POST['status'];
    try {
        $stmt = $pdo->prepare("UPDATE contacts SET status = :st WHERE id = :id");
        $stmt->execute(['st' => $status, 'id' => $id]);
    } catch (PDOException $e) {
        if (($e->getCode() ?? '') === '42S02') {
            $table_missing = true;
            $table_error = "The 'contacts' table is missing. Import database.sql to create it.";
        } else {
            throw $e;
        }
    }
    header("Location: messages.php");
    exit();
}

// Handle reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reply' && isset($_POST['message_id'])) {
    $id = (int)$_POST['message_id'];
    $reply = trim((string)($_POST['reply_message'] ?? ''));
    $send_email = !empty($_POST['send_email']);

    if ($reply !== '') {
        try {
            // Get message email/subject/name/original message
            $s = $pdo->prepare("SELECT email, subject, name, message FROM contacts WHERE id = ?");
            $s->execute([$id]);
            $row = $s->fetch();

            $stmt = $pdo->prepare("UPDATE contacts SET reply_message = ?, replied_at = NOW(), status = 'Replied' WHERE id = ?");
            $stmt->execute([$reply, $id]);

            if ($send_email && !empty($row['email'])) {
                require_once __DIR__ . '/../includes/mailer.php';
                require_once __DIR__ . '/../includes/email_templates.php';
                $to      = (string)$row['email'];
                $subject = 'Betty Support Reply' . (!empty($row['subject']) ? (': ' . (string)$row['subject']) : '');
                $html    = email_support_reply(
                    (string)($row['name'] ?? 'Customer'),
                    (string)($row['subject'] ?? 'Your Inquiry'),
                    (string)($row['message'] ?? ''),
                    $reply,
                    APP_BASE_URL
                );
                $mailErr = null;
                $ok = send_email($to, $subject, $html, $mailErr, true);
                if (!$ok) {
                    $flash = "Reply saved, but email was not sent: " . htmlspecialchars((string)$mailErr);
                }
            }
            if (!$flash) {
                header("Location: messages.php");
                exit();
            }
        } catch (PDOException $e) {
            $flash = "Reply failed: " . htmlspecialchars($e->getMessage());
        }
    } else {
        $flash = "Reply message cannot be empty.";
    }
}

$messages = [];
try {
    $messages = $pdo->query("SELECT * FROM contacts ORDER BY created_at DESC")->fetchAll();
} catch (PDOException $e) {
    if (($e->getCode() ?? '') === '42S02') {
        $table_missing = true;
        $table_error = "The 'contacts' table is missing. Import database.sql to create it.";
    } else {
        throw $e;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Messages - Betty Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://unpkg.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        :root { --primary: #4f46e5; --dark: #0f172a; --bg: #f8fafc; --text: #334155; --border: #e2e8f0; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Outfit', sans-serif; }
        body { background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background: #fff; border-right: 1px solid var(--border); padding: 2rem 1rem; }
        .logo { font-size: 1.5rem; font-weight: 700; color: var(--dark); padding: 0 1rem; margin-bottom: 2rem; }
        .logo span { color: var(--primary); }
        .nav-link { display: flex; align-items: center; gap: 0.8rem; padding: 0.8rem 1rem; color: var(--text); text-decoration: none; border-radius: 0.5rem; transition: 0.3s; margin-bottom: 0.5rem; }
        .nav-link:hover, .nav-link.active { background: var(--primary); color: #fff; }
        .nav-badge { margin-left: auto; background:#ef4444; color:#fff; font-size:0.72rem; font-weight:800; padding:0.1rem 0.5rem; border-radius:999px; }
        .main-content { flex: 1; padding: 2rem; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .header h1 { color: var(--dark); font-size: 1.8rem; }
        
        .table-container { background: #fff; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); padding: 1.5rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid var(--border); vertical-align: top; }
        th { color: #64748b; font-weight: 500; font-size: 0.9rem; }
        .status-select { padding: 0.4rem; border: 1px solid var(--border); border-radius: 0.3rem; font-family: inherit; font-size: 0.9rem; outline: none; }
        .btn-update { padding: 0.4rem 0.8rem; background: var(--primary); color: #fff; border: none; border-radius: 0.3rem; cursor: pointer; font-size: 0.8rem; }
        
        details summary { font-weight: 600; cursor: pointer; outline: none; margin-bottom: 0.5rem; color: var(--primary); }
        details p { font-size: 0.9rem; color: var(--text); line-height: 1.5; margin-top: 0.5rem; background: var(--bg); padding: 1rem; border-radius: 0.5rem; }
        .badge-new { background: #fee2e2; color: #ef4444; padding: 0.2rem 0.5rem; border-radius: 1rem; font-size: 0.7rem; font-weight: 700; margin-left: 0.5rem; }
        .reply-box { margin-top: 0.75rem; }
        .reply-box textarea { width:100%; min-height:110px; padding:0.8rem 1rem; border:1px solid var(--border); border-radius:0.5rem; font-family:inherit; resize:vertical; }
        .reply-actions { display:flex; gap:0.75rem; align-items:center; margin-top:0.6rem; }
        .btn-reply { padding: 0.5rem 0.9rem; background: #10b981; color:#fff; border:none; border-radius:0.35rem; cursor:pointer; font-size:0.85rem; }
        .reply-meta { font-size:0.85rem; color:#64748b; margin-top:0.5rem; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="logo">Bet<span>ty</span>. View</div>
        <nav>
            <a href="index.php" class="nav-link"><i class='bx bxs-dashboard'></i> Dashboard</a>
            <a href="products.php" class="nav-link"><i class='bx bx-shopping-bag'></i> Products</a>
        <a href="categories.php" class="nav-link"><i class='bx bx-category'></i> Categories</a>
            <a href="orders.php" class="nav-link"><i class='bx bx-receipt'></i> Orders</a>
        <a href="returns.php" class="nav-link"><i class='bx bx-undo'></i> Returns</a>
            <a href="messages.php" class="nav-link active">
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
            <h1>Customer Messages</h1>
            <a href="logout.php" style="padding:.5rem 1rem;background:#ef4444;color:#fff;text-decoration:none;border-radius:.3rem;font-size:.9rem;">Log Out</a>
        </div>

        <div class="table-container">
            <?php if ($flash): ?>
                <div style="background:#fff7ed; border:1px solid #fdba74; color:#9a3412; padding:0.9rem 1.1rem; border-radius:0.75rem; margin-bottom:1rem;">
                    <?php echo $flash; ?>
                </div>
            <?php endif; ?>
            <?php if ($table_missing): ?>
                <div style="background:#fef2f2; border:1px solid #fca5a5; color:#b91c1c; padding:1rem 1.25rem; border-radius:0.75rem; margin-bottom:1rem;">
                    <strong>Database setup needed:</strong> <?php echo htmlspecialchars($table_error); ?>
                </div>
            <?php endif; ?>
            <table>
                <thead>
                    <tr>
                        <th width="80">ID</th>
                        <th width="200">Customer</th>
                        <th>Subject & Message</th>
                        <th width="120">Date</th>
                        <th width="200">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($messages)): ?>
                        <tr><td colspan="5" style="text-align:center;">No customer messages found.</td></tr>
                    <?php
else: ?>
                        <?php foreach ($messages as $m): ?>
                        <tr>
                            <td>#<?php echo $m['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($m['name']); ?></strong><br>
                                <span style="font-size: 0.85rem; color: #64748b;"><?php echo htmlspecialchars($m['email']); ?></span>
                            </td>
                            <td>
                                <details>
                                    <summary>
                                        <?php echo htmlspecialchars($m['subject']); ?>
                                        <?php if ($m['status'] == 'New')
            echo '<span class="badge-new">NEW</span>'; ?>
                                    </summary>
                                    <p><?php echo nl2br(htmlspecialchars($m['message'])); ?></p>

                                    <?php if (!empty($m['reply_message'])): ?>
                                        <div class="reply-meta">
                                            <strong>Reply:</strong><br>
                                            <?php echo nl2br(htmlspecialchars($m['reply_message'])); ?><br>
                                            <?php if (!empty($m['replied_at'])): ?>
                                                <span>Replied at: <?php echo htmlspecialchars((string)$m['replied_at']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="reply-box">
                                        <form action="messages.php" method="POST">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="reply">
                                            <input type="hidden" name="message_id" value="<?php echo (int)$m['id']; ?>">
                                            <textarea name="reply_message" placeholder="Write a reply to the customer..."><?php echo htmlspecialchars((string)($m['reply_message'] ?? '')); ?></textarea>
                                            <div class="reply-actions">
                                                <label style="display:flex; gap:0.5rem; align-items:center; font-size:0.85rem; color:#475569;">
                                                    <input type="checkbox" name="send_email" value="1">
                                                    Send email (requires PHP mail configured)
                                                </label>
                                                <button type="submit" class="btn-reply">Send Reply</button>
                                            </div>
                                        </form>
                                    </div>
                                </details>
                            </td>
                            <td style="font-size: 0.9rem;"><?php echo date('M j, Y\nH:i', strtotime($m['created_at'])); ?></td>
                            <td>
                                <form action="messages.php" method="POST" style="display:flex; gap:0.5rem; align-items:center;">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="message_id" value="<?php echo $m['id']; ?>">
                                    <select name="status" class="status-select">
                                        <option value="New" <?php if ($m['status'] == 'New')
            echo 'selected'; ?>>New</option>
                                        <option value="Read" <?php if ($m['status'] == 'Read')
            echo 'selected'; ?>>Read</option>
                                        <option value="Replied" <?php if ($m['status'] == 'Replied')
            echo 'selected'; ?>>Replied</option>
                                    </select>
                                    <button type="submit" class="btn-update">Update</button>
                                </form>
                            </td>
                        </tr>
                        <?php
    endforeach; ?>
                    <?php
endif; ?>
                </tbody>
            </table>
        </div>
    </main>

</body>
</html>
