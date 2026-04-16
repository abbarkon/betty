<?php
require_once __DIR__ . '/includes/bootstrap.php';

$page_css = 'shop';
$extra_css = 'home';
include __DIR__ . '/includes/header.php';

$favoriteIds = array_values(array_filter($_SESSION['favorites'], fn($v) => is_int($v) || ctype_digit((string)$v)));
$products = [];

if (!empty($favoriteIds)) {
    $placeholders = implode(',', array_fill(0, count($favoriteIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute(array_map('intval', $favoriteIds));
    $products = $stmt->fetchAll();
}
?>

<main class="shop-page section-padding">
    <div class="page-header">
        <div class="container">
            <h1>Favorites</h1>
            <div class="breadcrumb">
                <a href="index.php">Home</a> / <span>Favorites</span>
            </div>
        </div>
    </div>

    <div class="container shop-container" style="display:block;">
        <?php if (empty($products)): ?>
            <div style="background:#fff; padding:2rem; border-radius:1rem; box-shadow: var(--shadow-md);">
                <p style="color:var(--text-light); margin-bottom:1rem;">You don’t have any favorites yet.</p>
                <a class="btn btn-primary" href="shop.php">Browse products</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-img">
                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>">
                        <div class="product-actions">
                            <form action="favorite.php" method="POST" style="display:inline;">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars('favorites.php', ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" class="action-btn" title="Remove from favorites">
                                    <i class='bx bxs-heart' style="color:var(--danger);"></i>
                                </button>
                            </form>
                            <form action="cart.php" method="POST" style="display:inline;">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                                <button type="submit" class="action-btn"><i class='bx bx-cart-add'></i></button>
                            </form>
                        </div>
                        <?php if (!empty($product['badge'])): ?>
                            <span class="badge <?php echo strtolower((string)$product['badge']); ?>"><?php echo htmlspecialchars($product['badge']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <span class="category"><?php echo htmlspecialchars(ucfirst((string)$product['category'])); ?></span>
                        <h3 class="product-title"><a href="shop.php?category=<?php echo urlencode((string)$product['category']); ?>"><?php echo htmlspecialchars($product['title']); ?></a></h3>
                        <div class="product-price">
                            <span class="current-price">$<?php echo number_format((float)$product['price'], 2); ?></span>
                            <?php if (!empty($product['old_price'])): ?>
                                <span class="old-price">$<?php echo number_format((float)$product['old_price'], 2); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

