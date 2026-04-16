<?php
require_once 'includes/bootstrap.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: shop.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: shop.php");
    exit();
}

// Track recently viewed (session-based, max 5)
if (!isset($_SESSION['recently_viewed'])) $_SESSION['recently_viewed'] = [];
$_SESSION['recently_viewed'] = array_filter($_SESSION['recently_viewed'], fn($v) => $v !== $id);
array_unshift($_SESSION['recently_viewed'], $id);
$_SESSION['recently_viewed'] = array_slice($_SESSION['recently_viewed'], 0, 5);

// Handle review submission
$review_error = '';
$review_success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    require_csrf();
    $reviewer_name = trim($_POST['reviewer_name'] ?? '');
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if (!$reviewer_name || !$comment || $rating < 1 || $rating > 5) {
        $review_error = 'Please fill in all fields and select a rating.';
    } else {
        $user_id = $_SESSION['user_id'] ?? null;
        $pdo->prepare("INSERT INTO reviews (product_id, user_id, reviewer_name, rating, comment) VALUES (?, ?, ?, ?, ?)")
            ->execute([$id, $user_id, $reviewer_name, $rating, $comment]);
        // Update product avg rating
        $pdo->prepare("UPDATE products SET rating = (SELECT AVG(rating) FROM reviews WHERE product_id = ?), reviews_count = (SELECT COUNT(*) FROM reviews WHERE product_id = ?) WHERE id = ?")
            ->execute([$id, $id, $id]);
        $review_success = true;
        // Refresh product data
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();
    }
}

// Fetch reviews
$reviews_stmt = $pdo->prepare("SELECT * FROM reviews WHERE product_id = ? ORDER BY created_at DESC");
$reviews_stmt->execute([$id]);
$reviews = $reviews_stmt->fetchAll();

// Related products (same category, exclude current)
$related_stmt = $pdo->prepare("SELECT * FROM products WHERE category = ? AND id != ? LIMIT 4");
$related_stmt->execute([$product['category'], $id]);
$related_products = $related_stmt->fetchAll();

// Handle "Notify Me" submission
$notify_success = false;
$notify_error   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['notify_me'])) {
    require_csrf();
    $notify_email = trim($_POST['notify_email'] ?? '');
    if (!filter_var($notify_email, FILTER_VALIDATE_EMAIL)) {
        $notify_error = 'Please enter a valid email address.';
    } else {
        try {
            $pdo->prepare("INSERT IGNORE INTO stock_notifications (product_id, email) VALUES (?, ?)")
                ->execute([$id, $notify_email]);
            $notify_success = true;
        } catch (Exception $e) {
            $notify_error = 'Something went wrong. Please try again.';
        }
    }
}

$page_css = 'shop';
$extra_css = 'home';
include 'includes/header.php';
?>

<main class="product-page section-padding">
    <div class="page-header">
        <div class="container">
            <h1><?php echo htmlspecialchars($product['title']); ?></h1>
            <div class="breadcrumb">
                <a href="index.php">Home</a> / 
                <a href="shop.php">Shop</a> / 
                <a href="shop.php?category=<?php echo urlencode((string)$product['category']); ?>"><?php echo htmlspecialchars(ucfirst($product['category'])); ?></a> / 
                <span><?php echo htmlspecialchars($product['title']); ?></span>
            </div>
        </div>
    </div>

    <div class="container" style="margin-top: 3rem;">
        <div class="product-details-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; align-items: start;">
            <!-- Product Image -->
            <div class="product-image-container" style="background: #fff; border-radius: 1rem; overflow: hidden; padding: 2rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>" style="width: 100%; height: auto; object-fit: cover; border-radius: 0.5rem;">
            </div>

            <!-- Product Info -->
            <div class="product-info-container">
                <?php if ($product['badge']): ?>
                    <span class="badge" style="background: var(--primary); color: #fff; padding: 0.2rem 0.6rem; border-radius: 1rem; font-size: 0.8rem; font-weight: 600; text-transform: uppercase;">
                        <?php echo htmlspecialchars($product['badge']); ?>
                    </span>
                <?php
endif; ?>
                
                <h2 style="font-size: 2.5rem; color: var(--dark); margin: 1rem 0;"><?php echo htmlspecialchars($product['title']); ?></h2>
                
                <div class="rating" style="display: flex; align-items: center; gap: 0.5rem; color: #f59e0b; margin-bottom: 1.5rem;">
                    <?php
$rating = floatval($product['rating']);
for ($i = 1; $i <= 5; $i++) {
    if ($i <= $rating)
        echo "<i class='bx bxs-star'></i>";
    elseif ($i - 0.5 == $rating)
        echo "<i class='bx bxs-star-half'></i>";
    else
        echo "<i class='bx bx-star'></i>";
}
?>
                    <span style="color: #64748b; font-size: 0.9rem;">(<?php echo htmlspecialchars($product['reviews_count']); ?> reviews)</span>
                </div>

                <div class="price-container" style="margin-bottom: 2rem;">
                    <span style="font-size: 2rem; font-weight: 700; color: var(--primary);">$<?php echo number_format($product['price'], 2); ?></span>
                    <?php if ($product['old_price']): ?>
                        <span style="font-size: 1.2rem; text-decoration: line-through; color: #94a3b8; margin-left: 1rem;">$<?php echo number_format($product['old_price'], 2); ?></span>
                    <?php
endif; ?>
                </div>

                <p style="font-size: 1.1rem; color: var(--text); line-height: 1.6; margin-bottom: 2rem;">
                    <?php echo nl2br(htmlspecialchars((string)$product['description'])); ?>
                </p>

                <div class="actions" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <?php if ((int)$product['stock'] > 0): ?>
                    <!-- Add to Cart Form -->
                    <form action="cart.php" method="POST" style="flex: 1; display: flex; gap: 1rem;">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <input type="number" name="quantity" value="1" min="1" max="<?php echo (int)$product['stock']; ?>"
                            style="width: 80px; padding: 0.8rem; border: 1px solid var(--border); border-radius: 0.5rem; font-size: 1rem; outline: none; text-align: center;">
                        <button type="submit" class="btn btn-primary" style="flex: 1; padding: 1rem; border-radius: 0.5rem; font-size: 1.1rem; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                            <i class='bx bx-cart-add'></i> Add to Cart
                        </button>
                    </form>
                    <?php else: ?>
                    <!-- Out of Stock — Notify Me -->
                    <div style="flex:1;">
                        <div style="background:#fef2f2; border:1px solid #fca5a5; border-radius:0.6rem; padding:0.9rem 1.2rem; margin-bottom:1rem; display:flex; align-items:center; gap:0.6rem;">
                            <i class='bx bxs-error-circle' style="color:#ef4444; font-size:1.2rem;"></i>
                            <span style="color:#dc2626; font-weight:600;">This product is currently out of stock.</span>
                        </div>
                        <?php if ($notify_success): ?>
                            <div style="background:#f0fdf4; border:1px solid #86efac; color:#166534; padding:0.9rem 1.2rem; border-radius:0.6rem;">
                                <i class='bx bxs-check-circle'></i> Got it! We'll email you as soon as it's back in stock.
                            </div>
                        <?php else: ?>
                            <?php if ($notify_error): ?>
                                <p style="color:#dc2626; font-size:0.88rem; margin-bottom:0.6rem;"><i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($notify_error); ?></p>
                            <?php endif; ?>
                            <form method="POST" style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                                <?php echo csrf_field(); ?>
                                <input type="email" name="notify_email" required
                                    value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>"
                                    placeholder="Enter your email"
                                    style="flex:1; min-width:200px; padding:0.8rem 1rem; border:1.5px solid #e2e8f0; border-radius:0.5rem; font-family:var(--font-main); font-size:0.95rem; outline:none;">
                                <button type="submit" name="notify_me" class="btn btn-primary" style="padding:0.8rem 1.4rem; white-space:nowrap;">
                                    <i class='bx bx-bell'></i> Notify Me
                                </button>
                            </form>
                            <p style="font-size:0.82rem; color:#94a3b8; margin-top:0.5rem;">We'll send you one email when this item is restocked.</p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Add to Favorites Form -->
                    <?php $isFav = in_array((int)$product['id'], $_SESSION['favorites'] ?? [], true); ?>
                    <form action="favorite.php" method="POST">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                        <input type="hidden" name="redirect" value="product.php?id=<?php echo $product['id']; ?>">
                        <button type="submit" class="btn" style="padding: 1rem; border: 1px solid var(--border); background: #fff; border-radius: 0.5rem; font-size: 1.3rem; color: <?php echo $isFav ? 'var(--danger)' : 'var(--text)'; ?>; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.3s;" title="<?php echo $isFav ? 'Remove from favorites' : 'Add to favorites'; ?>">
                            <i class='bx <?php echo $isFav ? "bxs-heart" : "bx-heart"; ?>'></i>
                        </button>
                    </form>
                </div>
                
                <div class="product-meta" style="margin-top: 3rem; padding-top: 2rem; border-top: 1px solid var(--border); display: flex; flex-direction: column; gap: 0.8rem; font-size: 0.95rem; color: #64748b;">
                    <div><strong>Category:</strong> <a href="shop.php?category=<?php echo urlencode($product['category']); ?>" style="color: var(--primary); text-decoration: none;"><?php echo htmlspecialchars(ucfirst($product['category'])); ?></a></div>
                    <div><strong>Availability:</strong>
                        <?php if ((int)$product['stock'] > 0): ?>
                            <span style="color: #10b981; font-weight: 500;">In Stock (<?php echo (int)$product['stock']; ?> left)</span>
                        <?php else: ?>
                            <span style="color: #ef4444; font-weight: 500;">Out of Stock</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reviews Section -->
    <div class="container" style="margin-top:4rem;">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:3rem; align-items:start;">

            <!-- Existing Reviews -->
            <div>
                <h3 style="color:var(--dark); margin-bottom:1.5rem; font-size:1.3rem;">Customer Reviews (<?php echo count($reviews); ?>)</h3>
                <?php if (empty($reviews)): ?>
                    <p style="color:#64748b;">No reviews yet. Be the first to review this product.</p>
                <?php else: ?>
                    <?php foreach ($reviews as $r): ?>
                    <div style="background:#fff; border-radius:0.8rem; padding:1.2rem 1.5rem; margin-bottom:1rem; box-shadow:0 2px 4px rgba(0,0,0,0.04);">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                            <strong style="color:var(--dark);"><?php echo htmlspecialchars($r['reviewer_name']); ?></strong>
                            <span style="color:#94a3b8; font-size:0.82rem;"><?php echo date('M d, Y', strtotime($r['created_at'])); ?></span>
                        </div>
                        <div style="color:#f59e0b; margin-bottom:0.5rem;">
                            <?php for ($i=1;$i<=5;$i++) echo $i<=(int)$r['rating'] ? "<i class='bx bxs-star'></i>" : "<i class='bx bx-star'></i>"; ?>
                        </div>
                        <p style="color:#475569; font-size:0.95rem; line-height:1.6;"><?php echo nl2br(htmlspecialchars($r['comment'])); ?></p>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Write a Review -->
            <div>
                <h3 style="color:var(--dark); margin-bottom:1.5rem; font-size:1.3rem;">Write a Review</h3>
                <div style="background:#fff; border-radius:0.8rem; padding:1.8rem; box-shadow:0 2px 4px rgba(0,0,0,0.04);">
                    <?php if ($review_success): ?>
                        <div style="background:#f0fdf4; border:1px solid #86efac; color:#166534; padding:1rem; border-radius:0.6rem; margin-bottom:1rem;">
                            <i class='bx bxs-check-circle'></i> Thank you for your review!
                        </div>
                    <?php endif; ?>
                    <?php if ($review_error): ?>
                        <div style="background:#fef2f2; border:1px solid #fca5a5; color:#dc2626; padding:1rem; border-radius:0.6rem; margin-bottom:1rem;">
                            <i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($review_error); ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST">
                        <?php echo csrf_field(); ?>
                        <div style="margin-bottom:1rem;">
                            <label style="display:block; font-weight:500; margin-bottom:0.4rem; font-size:0.9rem;">Your Name</label>
                            <input type="text" name="reviewer_name" required class="form-input" placeholder="Abebe Kebede"
                                value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ($_POST['reviewer_name'] ?? '')); ?>">
                        </div>
                        <div style="margin-bottom:1rem;">
                            <label style="display:block; font-weight:500; margin-bottom:0.4rem; font-size:0.9rem;">Rating</label>
                            <div class="star-rating" style="display:flex; gap:0.3rem; font-size:1.8rem; color:#d1d5db; cursor:pointer;">
                                <?php for ($i=1;$i<=5;$i++): ?>
                                <i class='bx bx-star' data-val="<?php echo $i; ?>" onclick="setRating(<?php echo $i; ?>)"></i>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" name="rating" id="rating_input" value="0">
                        </div>
                        <div style="margin-bottom:1.2rem;">
                            <label style="display:block; font-weight:500; margin-bottom:0.4rem; font-size:0.9rem;">Comment</label>
                            <textarea name="comment" required rows="4" class="form-input" placeholder="Share your experience..." style="resize:vertical;"><?php echo htmlspecialchars($_POST['comment'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" name="submit_review" class="btn btn-primary" style="width:100%; padding:0.85rem;">Submit Review</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($related_products)): ?>
    <div class="container" style="margin-top:4rem; margin-bottom:2rem;">
        <h3 style="color:var(--dark); margin-bottom:1.5rem; font-size:1.3rem;">Related Products</h3>
        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:1.5rem;">
            <?php foreach ($related_products as $rp): ?>
            <a href="product.php?id=<?php echo $rp['id']; ?>" style="text-decoration:none; background:#fff; border-radius:1rem; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.06); transition:transform 0.2s;" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform=''">
                <img src="<?php echo htmlspecialchars($rp['image_url']); ?>" alt="<?php echo htmlspecialchars($rp['title']); ?>" style="width:100%; height:180px; object-fit:cover;">
                <div style="padding:1rem;">
                    <p style="color:var(--dark); font-weight:600; font-size:0.95rem; margin-bottom:0.3rem;"><?php echo htmlspecialchars($rp['title']); ?></p>
                    <span style="color:var(--primary); font-weight:700;">ETB <?php echo number_format($rp['price'], 2); ?></span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</main>

<style>
@media (max-width: 768px) {
    .product-details-grid { grid-template-columns: 1fr !important; }
    .product-details-grid + div > div { grid-template-columns: 1fr !important; }
}
.form-input { width:100%; padding:0.75rem 1rem; border:1.5px solid #e2e8f0; border-radius:0.6rem; font-family:var(--font-main); font-size:0.95rem; outline:none; transition:border-color 0.2s; }
.form-input:focus { border-color:var(--primary); }
</style>

<script>
function setRating(val) {
    document.getElementById('rating_input').value = val;
    document.querySelectorAll('.star-rating i').forEach((el, i) => {
        el.className = i < val ? "bx bxs-star" : "bx bx-star";
        el.style.color = i < val ? "#f59e0b" : "#d1d5db";
    });
}
</script>

<?php include 'includes/footer.php'; ?>
