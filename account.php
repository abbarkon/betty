<?php
require_once 'includes/bootstrap.php';

if (empty($_SESSION['user_id'])) {
    header("Location: login.php?redirect=account.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Fetch orders for this user
$orders = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$orders->execute([$user_id]);
$my_orders = $orders->fetchAll();

$page_css = 'home';
include 'includes/header.php';
?>

<main class="section-padding" style="min-height:70vh; background:var(--bg-light);">
    <div class="page-header">
        <div class="container">
            <h1>My Account</h1>
            <div class="breadcrumb"><a href="index.php">Home</a> / <span>Account</span></div>
        </div>
    </div>

    <div class="container" style="max-width:900px; margin:3rem auto;">

        <!-- Profile Card -->
        <div style="background:#fff; padding:1.8rem 2rem; border-radius:1rem; box-shadow:0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom:2rem; display:flex; align-items:center; gap:1.5rem;">
            <div style="width:64px; height:64px; border-radius:50%; background:var(--primary); display:flex; align-items:center; justify-content:center; color:#fff; font-size:1.8rem; font-weight:700; flex-shrink:0;">
                <?php echo strtoupper(mb_substr($_SESSION['user_name'], 0, 1)); ?>
            </div>
            <div>
                <h3 style="color:var(--dark); margin-bottom:0.2rem;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h3>
                <p style="color:#64748b; font-size:0.9rem;"><?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
            </div>
            <a href="logout.php" class="btn" style="margin-left:auto; background:#fef2f2; color:#dc2626; border:1px solid #fca5a5; padding:0.5rem 1.2rem; border-radius:0.5rem; font-size:0.9rem;">
                <i class='bx bx-log-out'></i> Sign Out
            </a>
        </div>

        <!-- Order History -->
        <div style="background:#fff; border-radius:1rem; box-shadow:0 4px 6px -1px rgba(0,0,0,0.05); padding:1.8rem 2rem;">
            <h3 style="color:var(--dark); margin-bottom:1.5rem; font-size:1.2rem;">Order History</h3>

            <?php if (empty($my_orders)): ?>
                <div style="text-align:center; padding:3rem 1rem; color:#64748b;">
                    <i class='bx bx-package' style="font-size:3rem; display:block; margin-bottom:1rem;"></i>
                    <p>You haven't placed any orders yet.</p>
                    <a href="shop.php" class="btn btn-primary" style="margin-top:1rem; display:inline-block;">Start Shopping</a>
                </div>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; font-size:0.95rem;">
                        <thead>
                            <tr style="border-bottom:2px solid #f1f5f9;">
                                <th style="padding:0.8rem 1rem; text-align:left; color:#64748b; font-weight:500;">Order #</th>
                                <th style="padding:0.8rem 1rem; text-align:left; color:#64748b; font-weight:500;">Date</th>
                                <th style="padding:0.8rem 1rem; text-align:left; color:#64748b; font-weight:500;">Total</th>
                                <th style="padding:0.8rem 1rem; text-align:left; color:#64748b; font-weight:500;">Payment</th>
                                <th style="padding:0.8rem 1rem; text-align:left; color:#64748b; font-weight:500;">Status</th>
                                <th style="padding:0.8rem 1rem; text-align:left; color:#64748b; font-weight:500;">Track</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($my_orders as $o): ?>
                            <?php
                                $status_colors = [
                                    'Pending'    => ['bg'=>'#fef9c3','color'=>'#854d0e'],
                                    'Processing' => ['bg'=>'#dbeafe','color'=>'#1e40af'],
                                    'Shipped'    => ['bg'=>'#e0e7ff','color'=>'#3730a3'],
                                    'Delivered'  => ['bg'=>'#dcfce7','color'=>'#166534'],
                                    'Cancelled'  => ['bg'=>'#fee2e2','color'=>'#991b1b'],
                                ];
                                $sc = $status_colors[$o['status']] ?? ['bg'=>'#f1f5f9','color'=>'#334155'];
                            ?>
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:0.9rem 1rem; font-weight:600; color:var(--dark);">#<?php echo $o['id']; ?></td>
                                <td style="padding:0.9rem 1rem; color:#64748b;"><?php echo date('M d, Y', strtotime($o['created_at'])); ?></td>
                                <td style="padding:0.9rem 1rem; font-weight:600;">ETB <?php echo number_format($o['total_amount'], 2); ?></td>
                                <td style="padding:0.9rem 1rem; color:#64748b; text-transform:capitalize;"><?php echo str_replace('_', ' ', htmlspecialchars($o['payment_method'])); ?></td>
                                <td style="padding:0.9rem 1rem;">
                                    <span style="background:<?php echo $sc['bg']; ?>; color:<?php echo $sc['color']; ?>; padding:0.25rem 0.7rem; border-radius:999px; font-size:0.82rem; font-weight:600;">
                                        <?php echo htmlspecialchars($o['status']); ?>
                                    </span>
                                </td>
                                <td style="padding:0.9rem 1rem;">
                                    <a href="track_order.php" style="color:var(--primary); font-size:0.9rem; text-decoration:none;"><i class='bx bx-map-pin'></i> Track</a>
                                    <?php if ($o['status'] === 'Delivered'): ?>
                                    &nbsp;·&nbsp;
                                    <a href="return_request.php?order_id=<?php echo $o['id']; ?>" style="color:#ef4444; font-size:0.9rem; text-decoration:none;"><i class='bx bx-undo'></i> Return</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
