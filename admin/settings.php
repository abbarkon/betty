<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php"); exit();
}
require_once '../includes/db.php';

$new_messages_count = 0;
try { $new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn(); } catch(Exception $e){}

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tax_rate    = trim($_POST['tax_rate'] ?? '15');
    $tax_label   = trim($_POST['tax_label'] ?? 'VAT');
    $tax_enabled = isset($_POST['tax_enabled']) ? '1' : '0';

    if (!is_numeric($tax_rate) || (float)$tax_rate < 0 || (float)$tax_rate > 100) {
        $error = 'Tax rate must be a number between 0 and 100.';
    } else {
        $upsert = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
        $upsert->execute(['tax_rate',    $tax_rate]);
        $upsert->execute(['tax_label',   $tax_label]);
        $upsert->execute(['tax_enabled', $tax_enabled]);
        $success = 'Settings saved successfully.';
    }
}

// Load current values
function s(PDO $pdo, string $key, string $default): string {
    try {
        $r = $pdo->prepare("SELECT value FROM settings WHERE `key` = ?");
        $r->execute([$key]);
        $v = $r->fetchColumn();
        return $v !== false ? (string)$v : $default;
    } catch(Exception $e) { return $default; }
}

$cur_rate    = s($pdo, 'tax_rate', '15');
$cur_label   = s($pdo, 'tax_label', 'VAT');
$cur_enabled = s($pdo, 'tax_enabled', '1');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings - Betty Admin</title>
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
        .main-content{flex:1;padding:2rem;overflow-y:auto;max-width:700px}
        .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem}
        .header h1{color:var(--dark);font-size:1.8rem}
        .card{background:#fff;border-radius:1rem;box-shadow:0 4px 6px -1px rgba(0,0,0,.05);padding:2rem;margin-bottom:2rem}
        .form-group{margin-bottom:1.5rem}
        label{display:block;font-weight:600;font-size:.9rem;color:var(--dark);margin-bottom:.5rem}
        input[type=text],input[type=number]{width:100%;padding:.8rem 1rem;border:1.5px solid var(--border);border-radius:.6rem;font-family:inherit;font-size:.95rem;outline:none;transition:border-color .2s}
        input:focus{border-color:var(--primary)}
        .hint{font-size:.78rem;color:#94a3b8;margin-top:.3rem}
        .toggle-row{display:flex;align-items:center;justify-content:space-between;background:#f8fafc;border:1px solid var(--border);border-radius:.8rem;padding:1rem 1.2rem}
        .toggle-label{font-weight:600;color:var(--dark)}
        .toggle-sub{font-size:.82rem;color:#64748b;margin-top:2px}
        .toggle{position:relative;width:48px;height:26px;flex-shrink:0}
        .toggle input{opacity:0;width:0;height:0}
        .slider-toggle{position:absolute;inset:0;background:#cbd5e1;border-radius:999px;cursor:pointer;transition:.3s}
        .slider-toggle::before{content:'';position:absolute;width:20px;height:20px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.3s}
        input:checked + .slider-toggle{background:var(--primary)}
        input:checked + .slider-toggle::before{transform:translateX(22px)}
        .btn-save{padding:.9rem 2rem;background:var(--primary);color:#fff;border:none;border-radius:.7rem;font-size:1rem;font-weight:700;cursor:pointer;transition:.2s;display:inline-flex;align-items:center;gap:.5rem}
        .btn-save:hover{background:#4338ca}
        .preview-box{background:linear-gradient(135deg,#eef2ff,#f5f3ff);border:1px solid #c7d2fe;border-radius:.8rem;padding:1.2rem 1.5rem;margin-top:1.5rem}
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
        <a href="settings.php" class="nav-link active"><i class='bx bx-cog'></i> Settings</a>
        <a href="admins.php" class="nav-link"><i class='bx bxs-user-badge'></i> Admins</a>
    </nav>
</aside>

<main class="main-content">
    <div class="header">
        <h1>Store Settings</h1>
        <a href="logout.php" class="logout-btn">Log Out</a>
    </div>

    <?php if ($success): ?>
    <div style="background:#f0fdf4;border:1px solid #86efac;color:#166534;padding:.9rem 1.2rem;border-radius:.6rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.5rem;">
        <i class='bx bxs-check-circle'></i> <?php echo htmlspecialchars($success); ?>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div style="background:#fef2f2;border:1px solid #fca5a5;color:#dc2626;padding:.9rem 1.2rem;border-radius:.6rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.5rem;">
        <i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <form method="POST">
        <div class="card">
            <h3 style="color:var(--dark);margin-bottom:1.5rem;display:flex;align-items:center;gap:.6rem;">
                <i class='bx bx-receipt' style="color:var(--primary);font-size:1.3rem;"></i> Tax / VAT Settings
            </h3>

            <!-- Enable/Disable toggle -->
            <div class="toggle-row" style="margin-bottom:1.5rem;">
                <div>
                    <div class="toggle-label">Enable Tax</div>
                    <div class="toggle-sub">When disabled, no tax is added to orders</div>
                </div>
                <label class="toggle">
                    <input type="checkbox" name="tax_enabled" <?php echo $cur_enabled === '1' ? 'checked' : ''; ?> onchange="updatePreview()">
                    <span class="slider-toggle"></span>
                </label>
            </div>

            <div class="form-group">
                <label>Tax Rate (%)</label>
                <input type="number" name="tax_rate" id="tax_rate" min="0" max="100" step="0.01"
                    value="<?php echo htmlspecialchars($cur_rate); ?>"
                    oninput="updatePreview()" required>
                <p class="hint">Enter a number between 0 and 100. Ethiopia VAT is 15%.</p>
            </div>

            <div class="form-group">
                <label>Tax Label</label>
                <input type="text" name="tax_label" id="tax_label" maxlength="30"
                    value="<?php echo htmlspecialchars($cur_label); ?>"
                    oninput="updatePreview()" placeholder="e.g. VAT, Tax, GST">
                <p class="hint">This label appears on the cart and checkout pages.</p>
            </div>

            <!-- Live preview -->
            <div class="preview-box">
                <p style="font-size:.78rem;color:#6366f1;font-weight:700;text-transform:uppercase;letter-spacing:1px;margin-bottom:.8rem;">Live Preview</p>
                <div style="display:flex;justify-content:space-between;font-size:.95rem;color:#334155;margin-bottom:.4rem;">
                    <span>Subtotal</span><span>ETB 1,000.00</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:.95rem;color:#334155;margin-bottom:.4rem;">
                    <span id="preview-label">VAT (15%)</span>
                    <span id="preview-amount">ETB 150.00</span>
                </div>
                <div style="height:1px;background:#c7d2fe;margin:.6rem 0;"></div>
                <div style="display:flex;justify-content:space-between;font-weight:800;font-size:1.05rem;color:var(--dark);">
                    <span>Total</span><span id="preview-total">ETB 1,150.00</span>
                </div>
            </div>
        </div>

        <button type="submit" class="btn-save">
            <i class='bx bx-save'></i> Save Settings
        </button>
    </form>
</main>

<script>
function updatePreview() {
    const rate    = parseFloat(document.getElementById('tax_rate').value) || 0;
    const label   = document.getElementById('tax_label').value || 'Tax';
    const enabled = document.querySelector('input[name=tax_enabled]').checked;
    const base    = 1000;
    const tax     = enabled ? base * (rate / 100) : 0;
    const total   = base + tax;
    const rateStr = enabled ? rate + '%' : '0%';

    document.getElementById('preview-label').textContent  = label + ' (' + rateStr + ')';
    document.getElementById('preview-amount').textContent = 'ETB ' + tax.toFixed(2);
    document.getElementById('preview-total').textContent  = 'ETB ' + total.toFixed(2);
}
updatePreview();
</script>
</body>
</html>
