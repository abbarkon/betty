<?php

require_once 'includes/bootstrap.php';
require_once 'includes/settings.php';

// Handle Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    require_csrf();
    $product_id = intval($_POST['product_id']);

    // Check stock before anything
    $stock_check = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
    $stock_check->execute([$product_id]);
    $current_stock = (int)($stock_check->fetchColumn() ?? 0);

    if ($current_stock <= 0) {
        $_SESSION['cart_error'] = 'out_of_stock';
        $_SESSION['cart_error_pid'] = $product_id;
        header("Location: product.php?id=" . $product_id);
        exit();
    }

    // Check if item exists in session cart
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['product_id'] == $product_id) {
            // Don't exceed stock
            if ($item['quantity'] < $current_stock) {
                $item['quantity'] += 1;
            }
            $found = true;
            break;
        }
    }
    unset($item);

    // If not found, fetch from DB and add
    if (!$found) {
        $stmt = $pdo->prepare("SELECT id, title, price, image_url FROM products WHERE id = :id");
        $stmt->execute(['id' => $product_id]);
        $product = $stmt->fetch();

        if ($product) {
            $_SESSION['cart'][] = [
                'product_id' => $product['id'],
                'title'      => $product['title'],
                'price'      => $product['price'],
                'image_url'  => $product['image_url'],
                'quantity'   => 1
            ];
        }
    }
    header("Location: cart.php");
    exit();
}

// Handle Remove from Cart (POST to protect from CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove') {
    require_csrf();
    $remove_id = intval($_POST['product_id'] ?? 0);
    foreach ($_SESSION['cart'] as $key => $item) {
        if (($item['product_id'] ?? null) == $remove_id) {
            unset($_SESSION['cart'][$key]);
            break;
        }
    }
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    header("Location: cart.php");
    exit();
}

// Handle quantity update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_qty') {
    require_csrf();
    $pid = intval($_POST['product_id'] ?? 0);
    $qty = intval($_POST['quantity'] ?? 1);
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['product_id'] == $pid) {
            if ($qty <= 0) {
                // Remove if quantity reaches 0
                $_SESSION['cart'] = array_values(array_filter($_SESSION['cart'], fn($i) => $i['product_id'] != $pid));
            } else {
                // Cap at stock level if available
                $stock_stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
                $stock_stmt->execute([$pid]);
                $stock = (int)($stock_stmt->fetchColumn() ?? 99);
                $item['quantity'] = min($qty, max($stock, 1));
            }
            break;
        }
    }
    unset($item);
    header("Location: cart.php");
    exit();
}

// Handle coupon apply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply_coupon') {
    require_csrf();
    $code = strtoupper(trim($_POST['coupon_code'] ?? ''));
    $subtotal_check = 0;
    foreach ($_SESSION['cart'] as $item) {
        $subtotal_check += ($item['price'] * $item['quantity']);
    }
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE()) AND (max_uses IS NULL OR used_count < max_uses)");
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();
    if (!$coupon) {
        $_SESSION['coupon_error'] = 'Invalid or expired coupon code.';
        unset($_SESSION['coupon']);
    } elseif ($subtotal_check < $coupon['min_order']) {
        $_SESSION['coupon_error'] = 'Minimum order of ETB ' . number_format($coupon['min_order'], 2) . ' required for this coupon.';
        unset($_SESSION['coupon']);
    } else {
        $_SESSION['coupon'] = $coupon;
        unset($_SESSION['coupon_error']);
    }
    header("Location: cart.php");
    exit();
}

// Handle coupon remove
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove_coupon') {
    require_csrf();
    unset($_SESSION['coupon'], $_SESSION['coupon_error']);
    header("Location: cart.php");
    exit();
}

// Calculate Totals
$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += ($item['price'] * $item['quantity']);
}

$discount = 0;
$applied_coupon = $_SESSION['coupon'] ?? null;
if ($applied_coupon) {
    if ($applied_coupon['discount_type'] === 'percent') {
        $discount = $subtotal * ($applied_coupon['discount_value'] / 100);
    } else {
        $discount = min((float)$applied_coupon['discount_value'], $subtotal);
    }
}

$tax_rate  = get_tax_rate($pdo);
$tax_label = get_tax_label($pdo);
$tax  = ($subtotal - $discount) * $tax_rate;$total = $subtotal - $discount + $tax;

$page_css = 'cart';
include 'includes/header.php';

?>

<main class="cart-page section-padding">
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <h1>Shopping Cart</h1>
            <div class="breadcrumb">
                <a href="index.php">Home</a> / <span>Cart</span>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="cart-container">
            <div class="cart-items">
                <?php if (empty($_SESSION['cart'])): ?>
                    <p>Your cart is empty. <a href="shop.php" style="color:var(--primary-color);">Continue Shopping</a></p>
                <?php
else: ?>
                    <?php foreach ($_SESSION['cart'] as $item):
                        // Fetch current stock for this item
                        $s = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
                        $s->execute([$item['product_id']]);
                        $stock_limit = (int)($s->fetchColumn() ?: 99);
                    ?>
                    <div class="cart-item">
                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                        <div class="item-details">
                            <h4><a href="product.php?id=<?php echo $item['product_id']; ?>"><?php echo htmlspecialchars($item['title']); ?></a></h4>
                            <span class="item-size">Item ID: #<?php echo $item['product_id']; ?></span>
                            <div class="item-price">ETB <?php echo number_format($item['price'], 2); ?></div>
                        </div>

                        <!-- Quantity stepper -->
                        <div class="item-qty">
                            <form action="cart.php" method="POST" style="display:flex; align-items:center; gap:0;" id="qty-form-<?php echo (int)$item['product_id']; ?>">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="update_qty">
                                <input type="hidden" name="product_id" value="<?php echo (int)$item['product_id']; ?>">
                                <input type="hidden" name="quantity" id="qty-<?php echo (int)$item['product_id']; ?>" value="<?php echo (int)$item['quantity']; ?>">
                                <button type="button" class="qty-btn"
                                    onclick="stepQty(<?php echo (int)$item['product_id']; ?>, -1, <?php echo (int)$stock_limit; ?>)">−</button>
                                <span id="qty-display-<?php echo (int)$item['product_id']; ?>" style="min-width:36px; text-align:center; font-weight:600; font-size:1rem;"><?php echo (int)$item['quantity']; ?></span>
                                <button type="button" class="qty-btn"
                                    id="qty-plus-<?php echo (int)$item['product_id']; ?>"
                                    onclick="stepQty(<?php echo (int)$item['product_id']; ?>, 1, <?php echo (int)$stock_limit; ?>)"
                                    <?php echo $item['quantity'] >= $stock_limit ? 'disabled title="Max stock reached"' : ''; ?>>+</button>
                            </form>
                        </div>

                        <div class="item-total">ETB <?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>

                        <form action="cart.php" method="POST" style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?php echo (int)$item['product_id']; ?>">
                            <button type="submit" class="item-remove" style="background:none; border:none; cursor:pointer;">
                                <i class='bx bx-x'></i>
                            </button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                <?php
endif; ?>
            </div>

            <div class="cart-summary">
                <h3>Order Summary</h3>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>ETB <?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span>Free</span>
                </div>
                <?php if ($discount > 0): ?>
                <div class="summary-row" style="color:#16a34a;">
                    <span>Discount (<?php echo htmlspecialchars($applied_coupon['code']); ?>)</span>
                    <span>- ETB <?php echo number_format($discount, 2); ?></span>
                </div>
                <?php endif; ?>
                <div class="summary-row">
                    <span><?php echo htmlspecialchars($tax_label); ?></span>
                    <span>ETB <?php echo number_format($tax, 2); ?></span>
                </div>
                <div class="summary-divider"></div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span>ETB <?php echo number_format($total, 2); ?></span>
                </div>

                <!-- Coupon -->
                <?php if ($applied_coupon): ?>
                <div style="background:#f0fdf4; border:1px solid #86efac; border-radius:0.6rem; padding:0.8rem 1rem; margin-top:1rem; display:flex; align-items:center; justify-content:space-between;">
                    <span style="color:#166534; font-size:0.9rem;"><i class='bx bxs-coupon'></i> <strong><?php echo htmlspecialchars($applied_coupon['code']); ?></strong> applied</span>
                    <form method="POST" style="margin:0;">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="remove_coupon">
                        <button type="submit" style="background:none; border:none; color:#dc2626; cursor:pointer; font-size:0.85rem;">Remove</button>
                    </form>
                </div>
                <?php else: ?>
                <?php if (!empty($_SESSION['coupon_error'])): ?>
                <p style="color:#dc2626; font-size:0.85rem; margin-top:0.8rem;"><i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($_SESSION['coupon_error']); unset($_SESSION['coupon_error']); ?></p>
                <?php endif; ?>
                <form method="POST" class="promo-code mt-4" style="display:flex; gap:0.5rem; margin-top:1rem;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="apply_coupon">
                    <input type="text" name="coupon_code" placeholder="Promo Code" style="flex:1; padding:0.6rem 0.8rem; border:1.5px solid #e2e8f0; border-radius:0.5rem; font-size:0.9rem; outline:none;">
                    <button type="submit" class="btn btn-outline" style="padding:0.6rem 1rem; white-space:nowrap;">Apply</button>
                </form>
                <?php endif; ?>

                <?php if (!empty($_SESSION['cart'])): ?>
                    <?php if (empty($_SESSION['user_id'])): ?>
                        <a href="login.php?redirect=checkout.php" class="btn btn-primary w-100" style="margin-top:1rem; display:block; text-align:center;">
                            <i class='bx bx-lock-alt'></i> Login to Checkout
                        </a>
                        <p style="text-align:center; font-size:0.82rem; color:#94a3b8; margin-top:0.5rem;">
                            Don't have an account? <a href="register.php" style="color:var(--primary-color);">Register here</a>
                        </p>
                    <?php else: ?>
                        <a href="checkout.php" class="btn btn-primary w-100 mt-4" style="margin-top:1rem; display:block; text-align:center;">Proceed to Checkout <i class='bx bx-right-arrow-alt'></i></a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<style>
.qty-btn {
    width: 32px;
    height: 32px;
    border: 1.5px solid #e2e8f0;
    background: #fff;
    border-radius: 0.4rem;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.2s, border-color 0.2s;
    color: var(--secondary-color);
    line-height: 1;
}
.qty-btn:hover:not(:disabled) {
    background: var(--primary-color);
    border-color: var(--primary-color);
    color: #fff;
}
.qty-btn:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}
</style>

<script>
function stepQty(pid, delta, maxStock) {
    const input   = document.getElementById('qty-' + pid);
    const display = document.getElementById('qty-display-' + pid);
    const plusBtn = document.getElementById('qty-plus-' + pid);
    const newQty  = Math.max(0, (parseInt(input.value) || 1) + delta);

    input.value   = newQty;
    display.textContent = newQty;
    plusBtn.disabled = newQty >= maxStock;

    // Submit the form after updating the value
    document.getElementById('qty-form-' + pid).submit();
}
</script>

<?php include 'includes/footer.php'; ?>
