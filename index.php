<?php
require_once 'includes/bootstrap.php';
$page_css = 'home';
$extra_css = 'shop';
include 'includes/header.php';

// Stats
$total_products = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_orders   = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'paid'")->fetchColumn();

// Shop logic (embedded from shop.php)
$category_filter = $_GET['category'] ?? '';
$q = trim((string)($_GET['q'] ?? ''));

$catStmt = $pdo->query("SELECT DISTINCT category FROM products ORDER BY category ASC");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

$page     = isset($_GET['page']) && (int)$_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$per_page = 12;
$offset   = ($page - 1) * $per_page;

$whereClause = "WHERE 1=1";
$params = [];
if ($category_filter !== '') {
    $whereClause .= " AND category = :cat";
    $params['cat'] = $category_filter;
}
if ($q !== '') {
    $whereClause .= " AND (title LIKE :q1 OR description LIKE :q2)";
    $params['q1'] = '%' . $q . '%';
    $params['q2'] = '%' . $q . '%';
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products $whereClause");
$countStmt->execute($params);
$shop_total = (int)$countStmt->fetchColumn();
$total_pages = ceil($shop_total / $per_page);

$stmt = $pdo->prepare("SELECT * FROM products $whereClause ORDER BY id DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<main>

<!-- ===================== HERO ===================== -->
<section class="hero">
    <div class="hero-orb hero-orb-1"></div>
    <div class="hero-orb hero-orb-2"></div>
    <div class="hero-orb hero-orb-3"></div>
    <div class="hero-particles" id="hero-particles"></div>

    <div class="container" style="position:relative;z-index:1;text-align:center;padding:3rem 0 4rem;">

        <div class="hero-eyebrow" style="justify-content:center;">
            <span></span> Luxury Beauty &amp; Wellness
        </div>

        <h1 style="font-size:clamp(3rem,7vw,5.5rem);font-weight:900;line-height:1.05;letter-spacing:-2px;color:#fff;margin-bottom:1.2rem;">
            Glow Like<br><span class="gradient-text">Never Before.</span>
        </h1>

        <p style="font-size:1.1rem;color:rgba(255,255,255,0.5);max-width:520px;margin:0 auto 2rem;line-height:1.8;">
            Premium lotions, signature perfumes &amp; luxury hair care — curated for those who demand the finest.
        </p>

        <!-- Category pills -->
        <div style="display:flex;gap:0.6rem;flex-wrap:wrap;justify-content:center;margin-bottom:2.5rem;">
            <a href="#shop-section" class="hero-cat-pill <?php echo $category_filter==='' ? 'active' : ''; ?>" onclick="filterCat(event,'')">All</a>
            <?php foreach ($categories as $cat): ?>
            <a href="#shop-section" class="hero-cat-pill <?php echo $category_filter===$cat ? 'active' : ''; ?>" onclick="filterCat(event,'<?php echo htmlspecialchars($cat); ?>')">
                <?php echo htmlspecialchars(ucfirst($cat)); ?>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Search bar -->
        <form action="" method="GET" id="hero-search-form" style="max-width:480px;margin:0 auto 2.5rem;display:flex;gap:0.5rem;">
            <?php if ($category_filter): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($category_filter); ?>"><?php endif; ?>
            <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>"
                placeholder="Search products..."
                style="flex:1;padding:0.85rem 1.2rem;border-radius:14px;border:1px solid rgba(255,255,255,0.12);background:rgba(255,255,255,0.07);color:#fff;font-family:inherit;font-size:0.95rem;outline:none;backdrop-filter:blur(10px);">
            <button type="submit" style="padding:0.85rem 1.4rem;background:linear-gradient(135deg,#c084fc,#818cf8);color:#fff;border:none;border-radius:14px;cursor:pointer;font-size:1rem;">
                <i class='bx bx-search'></i>
            </button>
        </form>

        <!-- Stats row -->
        <div class="hero-stats" style="justify-content:center;border-top:1px solid rgba(255,255,255,0.07);padding-top:2rem;">
            <div>
                <div class="hero-stat-value"><?php echo $total_products; ?>+</div>
                <div class="hero-stat-label">Products</div>
            </div>
            <div>
                <div class="hero-stat-value"><?php echo $total_orders; ?>+</div>
                <div class="hero-stat-label">Happy Clients</div>
            </div>
            <div>
                <div class="hero-stat-value">4.9★</div>
                <div class="hero-stat-label">Avg Rating</div>
            </div>
        </div>
    </div>

    <!-- Scroll hint -->
    <div class="hero-scroll-hint">
        <div class="hero-scroll-mouse"><div class="hero-scroll-wheel"></div></div>
        <span>Scroll to shop</span>
    </div>
</section>

<!-- ===================== SHOP (embedded) ===================== -->
<section id="shop-section" style="background:#f8fafc;padding:5rem 0;">
    <div class="container">

        <!-- Top bar -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;flex-wrap:wrap;gap:1rem;">
            <div>
                <h2 style="font-size:1.8rem;font-weight:800;color:#0f172a;margin-bottom:0.2rem;">
                    <?php echo $category_filter ? htmlspecialchars(ucfirst($category_filter)) : 'All Products'; ?>
                </h2>
                <p style="color:#64748b;font-size:0.9rem;">
                    <?php if ($q): ?>
                        <?php echo $shop_total; ?> result<?php echo $shop_total !== 1 ? 's' : ''; ?> for "<strong><?php echo htmlspecialchars($q); ?></strong>"
                    <?php else: ?>
                        Showing <?php echo $shop_total; ?> product<?php echo $shop_total !== 1 ? 's' : ''; ?>
                    <?php endif; ?>
                </p>
            </div>
            <?php if ($q || $category_filter): ?>
            <a href="index.php" style="font-size:0.88rem;color:#64748b;text-decoration:none;display:flex;align-items:center;gap:0.3rem;border:1px solid #e2e8f0;padding:0.4rem 0.9rem;border-radius:999px;background:#fff;">
                <i class='bx bx-x'></i> Clear filters
            </a>
            <?php endif; ?>
        </div>

        <?php if (empty($products)): ?>
        <div style="text-align:center;padding:5rem 2rem;background:#fff;border-radius:1.5rem;box-shadow:0 2px 12px rgba(0,0,0,0.04);">
            <i class='bx bx-search' style="font-size:3.5rem;color:#cbd5e1;display:block;margin-bottom:1rem;"></i>
            <h3 style="color:#0f172a;margin-bottom:0.5rem;">No products found</h3>
            <p style="color:#64748b;">Try a different search or category.</p>
            <a href="index.php" style="display:inline-block;margin-top:1.5rem;padding:0.7rem 1.8rem;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;border-radius:999px;text-decoration:none;font-weight:600;">Browse All</a>
        </div>
        <?php else: ?>

        <div class="product-grid">
            <?php foreach ($products as $product): ?>
            <div class="product-card">
                <div class="product-img">
                    <a href="product.php?id=<?php echo $product['id']; ?>">
                        <?php
                        $src = htmlspecialchars($product['image_url']);
                        $src = str_starts_with($src, 'http') ? $src : $src;
                        ?>
                        <img src="<?php echo $src; ?>" alt="<?php echo htmlspecialchars($product['title']); ?>">
                    </a>
                    <div class="product-actions">
                        <?php $isFav = in_array((int)$product['id'], $_SESSION['favorites'] ?? [], true); ?>
                        <form action="favorite.php" method="POST" style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'index.php', ENT_QUOTES, 'UTF-8'); ?>">
                            <button type="submit" class="action-btn" title="<?php echo $isFav ? 'Remove' : 'Favorite'; ?>">
                                <i class='bx <?php echo $isFav ? "bxs-heart" : "bx-heart"; ?>' style="<?php echo $isFav ? "color:#ef4444;" : ""; ?>"></i>
                            </button>
                        </form>
                        <form action="cart.php" method="POST" style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="action-btn"><i class='bx bx-cart-add'></i></button>
                        </form>
                    </div>
                    <?php if ($product['badge']): ?>
                        <span class="badge <?php echo strtolower($product['badge']); ?>"><?php echo htmlspecialchars($product['badge']); ?></span>
                    <?php endif; ?>
                    <?php if (isset($product['stock']) && (int)$product['stock'] > 0 && (int)$product['stock'] <= 5): ?>
                        <span class="badge" style="background:linear-gradient(135deg,#f59e0b,#d97706);top:auto;bottom:1rem;left:1rem;">Only <?php echo (int)$product['stock']; ?> left!</span>
                    <?php elseif (isset($product['stock']) && (int)$product['stock'] === 0): ?>
                        <span class="badge" style="background:linear-gradient(135deg,#ef4444,#dc2626);top:auto;bottom:1rem;left:1rem;">Out of Stock</span>
                    <?php endif; ?>
                </div>
                <div class="product-info">
                    <span class="category"><?php echo htmlspecialchars(ucfirst($product['category'])); ?></span>
                    <h3 class="product-title"><a href="product.php?id=<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['title']); ?></a></h3>
                    <div class="rating">
                        <?php
                        $rating = floatval($product['rating']);
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= $rating) echo "<i class='bx bxs-star'></i>";
                            elseif ($i - 0.5 == $rating) echo "<i class='bx bxs-star-half'></i>";
                            else echo "<i class='bx bx-star'></i>";
                        }
                        ?>
                        <span class="reviews">(<?php echo (int)$product['reviews_count']; ?>)</span>
                    </div>
                    <div class="product-price">
                        <span class="current-price">ETB <?php echo number_format($product['price'], 2); ?></span>
                        <?php if ($product['old_price']): ?>
                            <span class="old-price">ETB <?php echo number_format($product['old_price'], 2); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination" style="margin-top:3rem;">
            <?php
            $qb = $_GET; unset($qb['page']);
            $qs = ($s = http_build_query($qb)) ? '&'.$s : '';
            if ($page > 1): ?>
                <a href="index.php?page=<?php echo $page-1; ?><?php echo $qs; ?>#shop-section" class="page-link"><i class='bx bx-left-arrow-alt'></i></a>
            <?php endif;
            for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="index.php?page=<?php echo $i; ?><?php echo $qs; ?>#shop-section" class="page-link <?php echo $i===$page?'active':''; ?>"><?php echo $i; ?></a>
            <?php endfor;
            if ($page < $total_pages): ?>
                <a href="index.php?page=<?php echo $page+1; ?><?php echo $qs; ?>#shop-section" class="page-link"><i class='bx bx-right-arrow-alt'></i></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php endif; ?>
    </div>
</section>

<!-- ===================== FEATURES STRIP ===================== -->
<section class="features">
    <div class="container">
        <div class="features-container">
            <?php foreach ([
                ['bx-package',      'Free Shipping',  'On all orders over ETB 500'],
                ['bx-check-shield', 'Secure Payment', '100% protected transactions'],
                ['bx-refresh',      '30-Day Returns', 'Hassle-free return policy'],
                ['bx-support',      '24/7 Support',   'Always here to help you'],
            ] as [$icon,$title,$sub]): ?>
            <div class="feature-box">
                <div class="feature-box-icon"><i class='bx <?php echo $icon; ?>'></i></div>
                <div><h4><?php echo $title; ?></h4><p><?php echo $sub; ?></p></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

</main>

<style>
/* Category filter pills in hero */
.hero-cat-pill {
    display: inline-block;
    padding: 0.45rem 1.1rem;
    border-radius: 999px;
    font-size: 0.82rem;
    font-weight: 600;
    color: rgba(255,255,255,0.6);
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.1);
    text-decoration: none;
    transition: all 0.25s;
    cursor: pointer;
}
.hero-cat-pill:hover,
.hero-cat-pill.active {
    background: linear-gradient(135deg,#c084fc,#818cf8);
    color: #fff;
    border-color: transparent;
    box-shadow: 0 4px 16px rgba(192,132,252,0.35);
}
</style>

<script>
// Particles
(function() {
    const c = document.getElementById('hero-particles');
    if (!c) return;
    for (let i = 0; i < 28; i++) {
        const p = document.createElement('div');
        p.className = 'hero-particle';
        p.style.cssText = `left:${Math.random()*100}%;width:${Math.random()*3+1}px;height:${Math.random()*3+1}px;animation-duration:${Math.random()*12+8}s;animation-delay:${Math.random()*10}s;background:${Math.random()>.5?'rgba(192,132,252,0.7)':'rgba(249,168,212,0.6)'};`;
        c.appendChild(p);
    }
})();

// Category filter — submits form with category param and scrolls to shop
function filterCat(e, cat) {
    e.preventDefault();
    const url = new URL(window.location.href);
    if (cat) url.searchParams.set('category', cat);
    else url.searchParams.delete('category');
    url.searchParams.delete('page');
    url.hash = 'shop-section';
    window.location.href = url.toString();
}
</script>

<?php include 'includes/footer.php'; ?>
