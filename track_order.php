<?php
require_once 'includes/bootstrap.php';
$page_css = 'home'; // Reusing general styles
include 'includes/header.php';

$order_status = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $order_id = intval($_POST['order_id']);
    $email = trim($_POST['email']);

    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = :id AND email = :email");
    $stmt->execute(['id' => $order_id, 'email' => $email]);
    $order = $stmt->fetch();

    if ($order) {
        $order_status = $order;
    }
    else {
        $error = "No order found with that ID and Email combination.";
    }
}
?>

<main class="section-padding" style="min-height: 60vh; background: var(--bg-light);">
    <div class="page-header">
        <div class="container">
            <h1>Track Your Order</h1>
        </div>
    </div>

    <div class="container" style="max-width: 600px; margin: 3rem auto;">
        <div style="background: #fff; padding: 2.5rem; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
            <p style="margin-bottom: 2rem; color: var(--text-light); text-align: center;">Enter your order ID and the email address used during checkout to view the current status of your shipment.</p>
            
            <?php if ($error): ?>
                <div style="background: #fee2e2; color: #ef4444; padding: 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem; text-align: center;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php
endif; ?>

            <form action="track_order.php" method="POST">
                <?php echo csrf_field(); ?>
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Order ID</label>
                    <input type="text" name="order_id" required style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 0.5rem; font-family: inherit;">
                </div>
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Billing Email</label>
                    <input type="email" name="email" required style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 0.5rem; font-family: inherit;">
                </div>
                <button type="submit" class="btn btn-primary w-100">Track Order</button>
            </form>

            <?php if ($order_status): ?>
                <div style="margin-top: 3rem; padding-top: 2rem; border-top: 1px solid #ddd;">
                    <h3 style="margin-bottom: 1.5rem; text-align: center;">Order Details: #<?php echo $order_status['id']; ?></h3>
                    
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 2rem; position: relative;">
                        <!-- Simple Progress Bar UI -->
                        <div style="flex: 1; text-align: center;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: var(--primary-color); color: white; display:flex; align-items:center; justify-content:center; margin: 0 auto 0.5rem;">
                                <i class='bx bx-check'></i>
                            </div>
                            <span style="font-size: 0.8rem; font-weight: 600;">Placed</span>
                        </div>
                        <div style="flex: 1; height: 4px; background: <?php echo in_array($order_status['status'], ['Processing', 'Shipped', 'Delivered']) ? 'var(--primary-color)' : '#ddd'; ?>;"></div>
                        <div style="flex: 1; text-align: center;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: <?php echo in_array($order_status['status'], ['Shipped', 'Delivered']) ? 'var(--primary-color)' : '#ddd'; ?>; color: white; display:flex; align-items:center; justify-content:center; margin: 0 auto 0.5rem;">
                                <i class='bx bx-package'></i>
                            </div>
                            <span style="font-size: 0.8rem; font-weight: 600;">Shipped</span>
                        </div>
                        <div style="flex: 1; height: 4px; background: <?php echo $order_status['status'] == 'Delivered' ? 'var(--primary-color)' : '#ddd'; ?>;"></div>
                        <div style="flex: 1; text-align: center;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: <?php echo $order_status['status'] == 'Delivered' ? 'var(--primary-color)' : '#ddd'; ?>; color: white; display:flex; align-items:center; justify-content:center; margin: 0 auto 0.5rem;">
                                <i class='bx bxs-home-smile'></i>
                            </div>
                            <span style="font-size: 0.8rem; font-weight: 600;">Delivered</span>
                        </div>
                    </div>

                    <div style="background: var(--bg-light); padding: 1.5rem; border-radius: 0.5rem;">
                        <p style="margin-bottom: 0.5rem;"><strong>Current Status:</strong> <span style="color: var(--primary-color); font-weight: 600;"><?php echo htmlspecialchars($order_status['status']); ?></span></p>
                        <p style="margin-bottom: 0.5rem;"><strong>Date Placed:</strong> <?php echo date('F j, Y', strtotime($order_status['created_at'])); ?></p>
                        <p style="margin-bottom: 0;"><strong>Shipping To:</strong> <?php echo htmlspecialchars($order_status['address'] . ', ' . $order_status['city'] . ' ' . $order_status['zip']); ?></p>
                    </div>
                </div>
            <?php
endif; ?>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
