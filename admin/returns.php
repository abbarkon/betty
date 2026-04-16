<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php"); exit();
}
require_once '../includes/db.php';
require_once '../includes/mailer.php';

$new_messages_count = 0;
try { $new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn(); } catch(Exception $e){}

$success = '';

// Handle approve / reject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_id'], $_POST['action'])) {
    $rid    = intval($_POST['return_id']);
    $action = $_POST['action']; // 'Approved' or 'Rejected'
    $note   = trim($_POST['admin_note'] ?? '');

    $pdo->prepare("UPDATE return_requests SET status = ?, admin_note = ? WHERE id = ?")
        ->execute([$action, $note, $rid]);

    // Fetch return details to notify customer
    $r = $pdo->prepare("SELECT * FROM return_requests WHERE id = ?");
    $r->execute([$rid]);
    $ret = $r->fetch();

    if ($ret && !empty($ret['customer_email'])) {
        $status_word = $action === 'Approved' ? 'Approved ✅' : 'Rejected ❌';
        $body  = "Hi {$ret['customer_name']},\n\n";
        $body .= "Your return request for Order #{$ret['order_id']} has been {$action}.\n\n";
        if ($note) $body .= "Note from our team:\n{$note}\n\n";
        if ($action === 'Approved') {
            $body .= "Please pack the item(s) securely and drop them off at your nearest courier. We will process your refund within 5–7 business days after receiving the return.\n\n";
        } else {
            $body .= "If you have questions, please contact us via our support page.\n\n";
        }
        $body .= "Thank you,\nBetty Store";
        send_email($ret['customer_email'], "Return Request {$status_word} — Order #{$ret['order_id']}", $body, $err);
    }

    $success = "Return request #{$rid} has been {$action}.";
    header("Location: returns.php?msg=" . urlencode($success)); exit();
}

$filter = $_GET['filter'] ?? 'Pending';
$returns = $pdo->prepare("
    SELECT rr.*, o.total_amount, o.payment_method
    FROM return_requests rr
    JOIN orders o ON o.id = rr.order_id
    WHERE rr.status = ?
    ORDER BY rr.created_at DESC
");
$returns->execute([$filter]);
$returns = $returns->fetchAll();

$counts = $pdo->query("SELECT status, COUNT(*) as c FROM return_requests GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Returns - Betty Admin</title>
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
        .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;flex-wrap:wrap;gap:1rem}
        .header h1{color:var(--dark);font-size:1.8rem}
        .card{background:#fff;border-radius:1rem;box-shadow:0 2px 12px rgba(0,0,0,.05);padding:1.5rem;margin-bottom:1.5rem}
        .tabs{display:flex;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap}
        .tab{padding:.5rem 1.2rem;border-radius:999px;font-size:.88rem;font-weight:600;text-decoration:none;border:1.5px solid var(--border);color:#64748b;transition:.2s}
        .tab:hover,.tab.active{background:var(--primary);color:#fff;border-color:var(--primary)}
        .tab .cnt{background:rgba(255,255,255,0.25);border-radius:999px;padding:0 6px;font-size:.75rem;margin-left:4px}
        table{width:100%;border-collapse:collapse}
        th,td{padding:.9rem 1rem;text-align:left;border-bottom:1px solid var(--border);font-size:.88rem}
        th{color:#64748b;font-weight:500;font-size:.8rem;text-transform:uppercase;letter-spacing:.5px}
        .logout-btn{padding:.5rem 1rem;background:#ef4444;color:#fff;text-decoration:none;border-radius:.3rem;font-size:.9rem}
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center}
        .modal-overlay.open{display:flex}
        .modal{background:#fff;border-radius:1rem;padding:2rem;max-width:480px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,.2)}
        textarea{width:100%;padding:.7rem 1rem;border:1.5px solid var(--border);border-radius:.6rem;font-family:inherit;font-size:.9rem;outline:none;resize:vertical}
        textarea:focus{border-color:var(--primary)}
        .btn{padding:.7rem 1.4rem;border:none;border-radius:.6rem;cursor:pointer;font-family:inherit;font-size:.9rem;font-weight:600}
        .btn-approve{background:#16a34a;color:#fff}
        .btn-reject{background:#ef4444;color:#fff}
        .btn-cancel{background:#f1f5f9;color:var(--dark)}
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
        <a href="returns.php" class="nav-link active"><i class='bx bx-undo'></i> Returns
            <?php if (!empty($counts['Pending'])): ?><span class="nav-badge"><?php echo $counts['Pending']; ?></span><?php endif; ?>
        </a>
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
        <h1>Return Requests</h1>
        <a href="logout.php" class="logout-btn">Log Out</a>
    </div>

    <?php if (isset($_GET['msg'])): ?>
    <div style="background:#f0fdf4;border:1px solid #86efac;color:#166534;padding:.9rem 1.2rem;border-radius:.6rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.5rem;">
        <i class='bx bxs-check-circle'></i> <?php echo htmlspecialchars($_GET['msg']); ?>
    </div>
    <?php endif; ?>

    <!-- Filter tabs -->
    <div class="tabs">
        <?php foreach (['Pending','Approved','Rejected'] as $tab):
            $cnt = $counts[$tab] ?? 0;
        ?>
        <a href="returns.php?filter=<?php echo $tab; ?>" class="tab <?php echo $filter===$tab?'active':''; ?>">
            <?php echo $tab; ?> <?php if ($cnt): ?><span class="cnt"><?php echo $cnt; ?></span><?php endif; ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr><th>#</th><th>Order</th><th>Customer</th><th>Reason</th><th>Date</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (empty($returns)): ?>
                <tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:2rem;">No <?php echo strtolower($filter); ?> return requests.</td></tr>
                <?php else: foreach ($returns as $r):
                    $sc = ['Pending'=>['#fef9c3','#854d0e'],'Approved'=>['#dcfce7','#166534'],'Rejected'=>['#fee2e2','#991b1b']];
                    $c = $sc[$r['status']] ?? ['#f1f5f9','#334155'];
                ?>
                <tr>
                    <td style="color:#94a3b8;font-weight:600;">#<?php echo $r['id']; ?></td>
                    <td>
                        <a href="order_detail.php?id=<?php echo $r['order_id']; ?>" style="color:var(--primary);font-weight:600;text-decoration:none;">
                            #<?php echo $r['order_id']; ?>
                        </a>
                        <div style="font-size:.78rem;color:#94a3b8;">ETB <?php echo number_format($r['total_amount'],2); ?></div>
                    </td>
                    <td>
                        <div style="font-weight:500;"><?php echo htmlspecialchars($r['customer_name']); ?></div>
                        <div style="font-size:.78rem;color:#94a3b8;"><?php echo htmlspecialchars($r['customer_email']); ?></div>
                    </td>
                    <td>
                        <div><?php echo htmlspecialchars($r['reason']); ?></div>
                        <?php if ($r['details']): ?>
                        <div style="font-size:.78rem;color:#94a3b8;margin-top:2px;"><?php echo htmlspecialchars(mb_substr($r['details'],0,60)).(strlen($r['details'])>60?'…':''); ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="color:#64748b;font-size:.85rem;"><?php echo date('M d, Y', strtotime($r['created_at'])); ?></td>
                    <td><span style="background:<?php echo $c[0]; ?>;color:<?php echo $c[1]; ?>;padding:.2rem .7rem;border-radius:999px;font-size:.8rem;font-weight:700;"><?php echo $r['status']; ?></span></td>
                    <td>
                        <?php if ($r['status'] === 'Pending'): ?>
                        <div style="display:flex;gap:.5rem;">
                            <button onclick="openModal(<?php echo $r['id']; ?>,'Approved')" class="btn btn-approve" style="padding:.4rem .8rem;font-size:.8rem;">✓ Approve</button>
                            <button onclick="openModal(<?php echo $r['id']; ?>,'Rejected')" class="btn btn-reject" style="padding:.4rem .8rem;font-size:.8rem;">✗ Reject</button>
                        </div>
                        <?php else: ?>
                        <?php if ($r['admin_note']): ?>
                        <span style="font-size:.78rem;color:#64748b;font-style:italic;"><?php echo htmlspecialchars(mb_substr($r['admin_note'],0,50)); ?></span>
                        <?php else: ?>
                        <span style="color:#94a3b8;font-size:.82rem;">—</span>
                        <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- Action Modal -->
<div class="modal-overlay" id="action-modal">
    <div class="modal">
        <h3 id="modal-title" style="color:var(--dark);margin-bottom:.5rem;"></h3>
        <p id="modal-sub" style="color:#64748b;font-size:.88rem;margin-bottom:1.2rem;"></p>
        <form method="POST">
            <input type="hidden" name="return_id" id="modal-return-id">
            <input type="hidden" name="action" id="modal-action">
            <div style="margin-bottom:1.2rem;">
                <label style="display:block;font-weight:500;font-size:.88rem;margin-bottom:.4rem;">Note to customer <span style="color:#94a3b8;font-weight:400;">(optional)</span></label>
                <textarea name="admin_note" rows="3" placeholder="e.g. Please ship the item back to our Addis Ababa office..."></textarea>
            </div>
            <div style="display:flex;gap:.8rem;justify-content:flex-end;">
                <button type="button" onclick="closeModal()" class="btn btn-cancel">Cancel</button>
                <button type="submit" id="modal-submit-btn" class="btn">Confirm</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id, action) {
    document.getElementById('modal-return-id').value = id;
    document.getElementById('modal-action').value = action;
    const isApprove = action === 'Approved';
    document.getElementById('modal-title').textContent = isApprove ? '✅ Approve Return #' + id : '❌ Reject Return #' + id;
    document.getElementById('modal-sub').textContent = isApprove
        ? 'The customer will be notified to ship the item back and a refund will be processed.'
        : 'The customer will be notified that their return request was not accepted.';
    const btn = document.getElementById('modal-submit-btn');
    btn.textContent = isApprove ? 'Approve' : 'Reject';
    btn.className = 'btn ' + (isApprove ? 'btn-approve' : 'btn-reject');
    document.getElementById('action-modal').classList.add('open');
}
function closeModal() {
    document.getElementById('action-modal').classList.remove('open');
}
document.getElementById('action-modal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>
</body>
</html>
