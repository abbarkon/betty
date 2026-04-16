<?php
require_once __DIR__ . '/../includes/bootstrap.php';
include __DIR__ . '/../includes/header.php';
?>

<main class="cart-page section-padding">
    <div class="page-header">
        <div class="container">
            <h1>Payment Cancelled</h1>
        </div>
    </div>

    <div class="container">
        <div class="cart-summary" style="text-align:center; padding: 4rem 2rem; max-width:600px; margin:0 auto;">
            <div style="font-size:5rem; color:#f59e0b; margin-bottom:1rem;">
                <i class='bx bxs-error-circle'></i>
            </div>
            <h2 style="margin-bottom:0.75rem; color:var(--dark);">You cancelled the payment</h2>
            <p style="color:var(--text-light); margin-bottom:2rem;">
                No money was taken. You can try again any time.
            </p>
            <div style="display:flex; gap:1rem; justify-content:center; flex-wrap:wrap;">
                <a href="../checkout.php" class="btn btn-primary">Return to Checkout</a>
                <a href="../index.php" class="btn" style="background:#f1f5f9; color:var(--dark);">Go Home</a>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>

