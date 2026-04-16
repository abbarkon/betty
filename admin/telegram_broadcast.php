<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php"); exit();
}
require_once '../includes/db.php';
require_once '../includes/bootstrap.php';
require_once '../includes/telegram.php';

$results = [];
$done    = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $products = $pdo->query("SELECT * FROM products ORDER BY id ASC")->fetchAll();

    foreach ($products as $p) {
        $msg = telegram_product_message($p, APP_BASE_URL);
        $ok  = telegram_post($msg, (string)$p['image_url']);
        $results[] = ['id' => $p['id'], 'title' => $p['title'], 'ok' => $ok];
        // Telegram rate limit: max ~30 messages/sec, 1 msg/sec to same group is safe
        sleep(1);
    }
    $done = true;
}

$total = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Telegram Broadcast - Betty Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        :root{--primary:#4f46e5;--dark:#0f172a;--bg:#f8fafc;--text:#334155;--border:#e2e8f0}
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Outfit',sans-serif}
        body{background:var(--bg);color:var(--text);display:flex;min-height:100vh;align-items:center;justify-content:center;}
        .box{background:#fff;border-radius:1.2rem;box-shadow:0 8px 32px rgba(0,0,0,.08);padding:2.5rem;max-width:560px;width:90%;}
        .btn{padding:.9rem 2rem;background:#0088cc;color:#fff;border:none;border-radius:.7rem;font-size:1rem;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:.5rem;transition:.2s;}
        .btn:hover{background:#006fa8;}
        .btn:disabled{opacity:.5;cursor:not-allowed;}
        .result-row{display:flex;align-items:center;gap:.6rem;padding:.5rem 0;border-bottom:1px solid var(--border);font-size:.88rem;}
        .ok{color:#16a34a;font-size:1.1rem;}
        .fail{color:#ef4444;font-size:1.1rem;}
    </style>
</head>
<body>
<div class="box">
    <div style="text-align:center;margin-bottom:1.5rem;">
        <i class='bx bxl-telegram' style="font-size:3rem;color:#0088cc;"></i>
        <h2 style="color:var(--dark);margin:.5rem 0 .3rem;">Broadcast All Products</h2>
        <p style="color:#64748b;font-size:.9rem;">This will post all <strong><?php echo $total; ?> products</strong> to your Telegram group one by one.</p>
    </div>

    <?php if (!$done): ?>
    <div style="background:#fef9c3;border:1px solid #fde68a;border-radius:.6rem;padding:.9rem 1.2rem;margin-bottom:1.5rem;font-size:.88rem;color:#854d0e;">
        ⚠️ This may take ~<?php echo $total; ?> seconds due to Telegram rate limits. Don't close the page.
    </div>
    <form method="POST" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').innerHTML='<i class=\'bx bx-loader-alt bx-spin\'></i> Sending...';">
        <button type="submit" class="btn" style="width:100%;justify-content:center;">
            <i class='bx bxl-telegram'></i> Send All Products to Telegram
        </button>
    </form>

    <?php else: ?>
    <?php
        $sent   = count(array_filter($results, fn($r) => $r['ok']));
        $failed = count($results) - $sent;
    ?>
    <div style="background:<?php echo $failed===0?'#f0fdf4':'#fef9c3'; ?>;border:1px solid <?php echo $failed===0?'#86efac':'#fde68a'; ?>;border-radius:.6rem;padding:1rem 1.2rem;margin-bottom:1.5rem;text-align:center;">
        <strong style="font-size:1.1rem;color:<?php echo $failed===0?'#166534':'#854d0e'; ?>;">
            <?php echo $failed===0 ? "✅ All {$sent} products sent!" : "⚠️ {$sent} sent, {$failed} failed"; ?>
        </strong>
    </div>

    <div style="max-height:320px;overflow-y:auto;margin-bottom:1.5rem;">
        <?php foreach ($results as $r): ?>
        <div class="result-row">
            <span class="<?php echo $r['ok']?'ok':'fail'; ?>">
                <i class='bx <?php echo $r['ok']?'bxs-check-circle':'bxs-error-circle'; ?>'></i>
            </span>
            <span style="color:#94a3b8;font-size:.8rem;">#<?php echo $r['id']; ?></span>
            <span style="flex:1;"><?php echo htmlspecialchars($r['title']); ?></span>
            <span style="font-size:.78rem;color:<?php echo $r['ok']?'#16a34a':'#ef4444'; ?>;"><?php echo $r['ok']?'Sent':'Failed'; ?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <a href="products.php" style="display:block;text-align:center;color:var(--primary);font-size:.9rem;text-decoration:none;">← Back to Products</a>
    <?php endif; ?>
</div>
</body>
</html>
