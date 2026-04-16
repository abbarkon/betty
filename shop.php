<?php

require_once 'includes/bootstrap.php';
$page_css = 'shop';
$extra_css = 'home';
include 'includes/header.php';

$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$q = trim((string)($_GET['q'] ?? ''));

// Fetch all distinct categories
$catStmt = $pdo->query("SELECT DISTINCT category FROM products ORDER BY category ASC");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

// Pagination logic
$page = isset($_GET['page']) && (int)$_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$per_page = 9;
$offset = ($page - 1) * $per_page;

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

// Get total count for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products $whereClause");
$countStmt->execute($params);
$total_products = (int)$countStmt->fetchColumn();
$total_pages = ceil($total_products / $per_page);

// Fetch products with LIMIT and OFFSET
$stmt = $pdo->prepare("SELECT * FROM products $whereClause ORDER BY id DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<main class="shop-page section-padding">
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <h1>Shop</h1>
            <div class="breadcrumb">
                <a href="index.php">Home</a> / <span>Shop</span>
            </div>
        </div>
    </div>

    <div class="container shop-container">
        <!-- Sidebar Filter Form -->
        <aside class="shop-sidebar">
            <form action="shop.php" method="GET">
                <div class="filter-group">
                    <h3>Search</h3>
                    <div style="display:flex; gap:0.5rem; margin-top:0.5rem; margin-bottom:1rem;">
                        <input type="text" name="q" placeholder="Search..." value="<?php echo htmlspecialchars($q); ?>" style="width:100%; padding:0.6rem; border:1px solid var(--border); border-radius:0.4rem; font-family:inherit;">
                    </div>
                </div>

                <div class="filter-group">
                    <h3>Categories</h3>
                    <ul class="filter-list">
                        <li>
                            <label>
                                <input type="radio" name="category" value="" <?php echo $category_filter === '' ? 'checked' : ''; ?>> 
                                All Categories
                            </label>
                        </li>
                        <?php foreach ($categories as $cat): ?>
                            <li>
                                <label>
                                    <input type="radio" name="category" value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category_filter === $cat ? 'checked' : ''; ?>> 
                                    <?php echo htmlspecialchars(ucfirst($cat)); ?>
                                </label>
                            </li>
                        <?php
endforeach; ?>
                    </ul>
                </div>
                
                <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                <?php if ($q !== '' || $category_filter !== ''): ?>
                    <a href="shop.php" style="display:block; text-align:center; margin-top:1rem; color:var(--text); text-decoration:underline;">Clear Filters</a>
                <?php
endif; ?>
            </form>
        </aside>

        <!-- Product List -->
        <div class="shop-products">
            <div class="shop-topbar">
                <div class="results-count">
                    Showing <?php echo min($total_products, $offset + 1); ?> - <?php echo min($total_products, $offset + count($products)); ?> of <?php echo $total_products; ?> result(s)
                    <?php if ($q !== ''): ?>
                        for “<?php echo htmlspecialchars($q); ?>”
                    <?php
endif; ?>
                </div>
            </div>

            <?php if (empty($products)): ?>
                <div style="text-align:center; padding: 4rem 2rem; background: #fff; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                    <i class='bx bx-search' style="font-size: 4rem; color: #cbd5e1; margin-bottom:1rem;"></i>
                    <h3 style="color: var(--dark);">No products found</h3>
                    <p style="color: #64748b; margin-top: 0.5rem;">Try adjusting your filters or search terms.</p>
                </div>
            <?php
else: ?>
                <div class="product-grid">
                    <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-img">
                            <a href="product.php?id=<?php echo $product['id']; ?>">
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['title']); ?>">
                            </a>
                            <div class="product-actions">
                                <?php $isFav = in_array((int)$product['id'], $_SESSION['favorites'] ?? [], true); ?>
                                <form action="favorite.php" method="POST" style="display:inline;">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI'] ?? 'shop.php', ENT_QUOTES, 'UTF-8'); ?>">
                                    <button type="submit" class="action-btn" title="<?php echo $isFav ? 'Remove from favorites' : 'Add to favorites'; ?>">
                                        <i class='bx <?php echo $isFav ? "bxs-heart" : "bx-heart"; ?>' style="<?php echo $isFav ? "color:var(--danger);" : ""; ?>"></i>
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
                            <?php
        endif; ?>
                        </div>
                        <div class="product-info">
                            <span class="category"><?php echo htmlspecialchars(ucfirst($product['category'])); ?></span>
                            <h3 class="product-title"><a href="product.php?id=<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['title']); ?></a></h3>
                            <div class="rating">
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
                                <span class="reviews">(<?php echo htmlspecialchars($product['reviews_count']); ?>)</span>
                            </div>
                            <div class="product-price">
                                <span class="current-price">$<?php echo number_format($product['price'], 2); ?></span>
                                <?php if ($product['old_price']): ?>
                                    <span class="old-price">$<?php echo number_format($product['old_price'], 2); ?></span>
                                <?php
        endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php
    endforeach; ?>
                </div>

                <!-- Dynamic Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php
        // Build baseline query string for pagination links
        $qb = $_GET;
        unset($qb['page']);
        $qs = http_build_query($qb);
        $qs = $qs ? '&' . $qs : '';

        // Prev link
        if ($page > 1): ?>
                            <a href="shop.php?page=<?php echo $page - 1; ?><?php echo $qs; ?>" class="page-link"><i class='bx bx-left-arrow-alt'></i></a>
                        <?php
        endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="shop.php?page=<?php echo $i; ?><?php echo $qs; ?>" class="page-link <?php echo $i === $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php
        endfor; ?>

                        <?php
        // Next link
        if ($page < $total_pages): ?>
                            <a href="shop.php?page=<?php echo $page + 1; ?><?php echo $qs; ?>" class="page-link"><i class='bx bx-right-arrow-alt'></i></a>
                        <?php
        endif; ?>
                    </div>
                <?php
    endif; ?>
            <?php
endif; ?>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
