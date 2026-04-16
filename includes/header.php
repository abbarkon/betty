<?php
// Flash sale banner
$flash = null;
try {
    $flash = $pdo->query("SELECT * FROM flash_sales WHERE is_active = 1 AND ends_at > NOW() ORDER BY id DESC LIMIT 1")->fetch();
} catch (Exception $e) {}

// Nav categories
$nav_cats = [];
try {
    $nav_cats = $pdo->query("SELECT name, slug FROM categories ORDER BY name ASC LIMIT 10")->fetchAll();
} catch (Exception $e) {}

$cart_count = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
$fav_count  = isset($_SESSION['favorites']) ? count($_SESSION['favorites']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Betty | Premium Online Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="css/style.css">
    <?php if (isset($page_css) && $page_css): ?>
    <link rel="stylesheet" href="css/<?php echo $page_css; ?>.css">
    <?php endif; ?>
    <?php if (isset($extra_css) && $extra_css): ?>
    <link rel="stylesheet" href="css/<?php echo $extra_css; ?>.css">
    <?php endif; ?>
    <style>
    /* ===== AMAZON-STYLE NAVBAR ===== */
    .amz-nav { background:#0f172a; position:sticky; top:0; z-index:1000; box-shadow:0 2px 8px rgba(0,0,0,0.4); }

    /* Top bar */
    .amz-top { display:flex; align-items:center; gap:0; padding:0.55rem 1.5rem; }

    /* Logo */
    .amz-logo { color:#fff; font-size:1.6rem; font-weight:900; text-decoration:none; letter-spacing:-0.5px; padding:0.3rem 0.6rem; border:2px solid transparent; border-radius:4px; white-space:nowrap; flex-shrink:0; }
    .amz-logo span { color:#a78bfa; }
    .amz-logo:hover { border-color:rgba(255,255,255,0.5); }

    /* Deliver to */
    .amz-deliver { display:flex; flex-direction:column; padding:0.3rem 0.8rem; border:2px solid transparent; border-radius:4px; cursor:pointer; flex-shrink:0; }
    .amz-deliver:hover { border-color:rgba(255,255,255,0.5); }
    .amz-deliver-top { font-size:0.7rem; color:#94a3b8; }
    .amz-deliver-bot { font-size:0.82rem; font-weight:700; color:#fff; display:flex; align-items:center; gap:0.2rem; }

    /* Search bar */
    .amz-search { flex:1; display:flex; margin:0 0.8rem; border-radius:8px; overflow:hidden; min-width:0; }
    .amz-search-cat { background:#e2e8f0; border:none; padding:0 0.7rem; font-size:0.82rem; color:#334155; cursor:pointer; border-right:1px solid #cbd5e1; outline:none; font-family:inherit; }
    .amz-search-input { flex:1; border:none; padding:0.6rem 0.8rem; font-size:0.95rem; outline:none; font-family:inherit; min-width:0; }
    .amz-search-btn { background:#a78bfa; border:none; padding:0 1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:background 0.2s; }
    .amz-search-btn:hover { background:#7c3aed; }
    .amz-search-btn i { font-size:1.3rem; color:#fff; }

    /* Right icons */
    .amz-right { display:flex; align-items:center; gap:0; flex-shrink:0; }
    .amz-icon-btn { display:flex; flex-direction:column; align-items:flex-start; padding:0.3rem 0.8rem; border:2px solid transparent; border-radius:4px; text-decoration:none; color:#fff; white-space:nowrap; transition:border-color 0.15s; }
    .amz-icon-btn:hover { border-color:rgba(255,255,255,0.5); color:#fff; }
    .amz-icon-btn-top { font-size:0.7rem; color:#94a3b8; }
    .amz-icon-btn-bot { font-size:0.88rem; font-weight:700; }

    .amz-cart { display:flex; align-items:center; gap:0.4rem; padding:0.3rem 0.8rem; border:2px solid transparent; border-radius:4px; text-decoration:none; color:#fff; position:relative; }
    .amz-cart:hover { border-color:rgba(255,255,255,0.5); }
    .amz-cart i { font-size:2rem; }
    .amz-cart-count { position:absolute; top:2px; left:28px; background:#a78bfa; color:#fff; font-size:0.72rem; font-weight:800; min-width:18px; height:18px; border-radius:999px; display:flex; align-items:center; justify-content:center; padding:0 3px; }
    .amz-cart-label { font-size:0.82rem; font-weight:700; }

    /* Bottom nav bar */
    .amz-bottom { background:#1e1b4b; display:flex; align-items:center; padding:0 1rem; overflow-x:auto; scrollbar-width:none; }
    .amz-bottom::-webkit-scrollbar { display:none; }
    .amz-bottom-link { color:rgba(255,255,255,0.85); font-size:0.82rem; font-weight:500; padding:0.55rem 0.9rem; white-space:nowrap; text-decoration:none; border:2px solid transparent; border-radius:3px; transition:border-color 0.15s; flex-shrink:0; }
    .amz-bottom-link:hover { border-color:rgba(255,255,255,0.6); color:#fff; }
    .amz-bottom-link.active { color:#fff; font-weight:700; }
    .amz-all-btn { display:flex; align-items:center; gap:0.4rem; color:#fff; font-size:0.85rem; font-weight:700; padding:0.55rem 1rem; border:2px solid transparent; border-radius:3px; cursor:pointer; background:none; font-family:inherit; flex-shrink:0; }
    .amz-all-btn:hover { border-color:rgba(255,255,255,0.6); }

    /* Mobile menu toggle */
    .amz-mobile-toggle { display:none; background:none; border:none; color:#fff; font-size:1.6rem; cursor:pointer; padding:0.3rem; margin-left:auto; }

    /* Flash banner */
    .flash-banner { background:linear-gradient(90deg,#4f46e5,#7c3aed); color:#fff; text-align:center; padding:0.55rem 1rem; font-size:0.85rem; position:relative; z-index:1002; }

    /* Body padding to account for sticky nav */
    body { padding-top: 0; }

    @media (max-width: 768px) {
        .amz-deliver, .amz-search-cat { display:none; }
        .amz-icon-btn-top { display:none; }
        .amz-icon-btn-bot { font-size:.8rem; }
        .amz-top { padding:0.5rem 0.8rem; gap:0.3rem; }
        .amz-mobile-toggle { display:block; }
        .amz-bottom { display:none; }
        .amz-bottom.open { display:flex; flex-direction:column; align-items:flex-start; }
        .amz-bottom-link { padding:0.6rem 1rem; width:100%; }
    }
    </style>
</head>
<body>

<?php if ($flash): ?>
<div class="flash-banner" id="flash-banner">
    <i class='bx bxs-zap' style="color:#fbbf24;"></i>
    <strong><?php echo htmlspecialchars($flash['title']); ?></strong>
    <?php if ($flash['subtitle']): ?> &mdash; <?php echo htmlspecialchars($flash['subtitle']); ?><?php endif; ?>
    &nbsp;|&nbsp; Ends in: <strong id="flash-countdown"></strong>
    <button onclick="document.getElementById('flash-banner').style.display='none'"
        style="position:absolute;right:1rem;top:50%;transform:translateY(-50%);background:none;border:none;color:#fff;font-size:1.2rem;cursor:pointer;opacity:0.7;">&times;</button>
</div>
<script>
(function(){
    const end = new Date("<?php echo date('Y-m-d\TH:i:s', strtotime($flash['ends_at'])); ?>").getTime();
    function tick(){
        const d=end-Date.now(); if(d<=0){document.getElementById('flash-countdown').textContent='Expired';return;}
        const h=Math.floor(d/3600000),m=Math.floor((d%3600000)/60000),s=Math.floor((d%60000)/1000);
        document.getElementById('flash-countdown').textContent=String(h).padStart(2,'0')+'h '+String(m).padStart(2,'0')+'m '+String(s).padStart(2,'0')+'s';
    }
    tick(); setInterval(tick,1000);
})();
</script>
<?php endif; ?>

<nav class="amz-nav">
    <!-- TOP BAR -->
    <div class="amz-top">

        <!-- Logo -->
        <a href="index.php" class="amz-logo">Bet<span>ty</span>.</a>

        <!-- Deliver to -->
        <div class="amz-deliver">
            <span class="amz-deliver-top">Deliver to</span>
            <span class="amz-deliver-bot"><i class='bx bx-map-pin' style="font-size:.9rem;"></i> Ethiopia</span>
        </div>

        <!-- Search -->
        <form action="shop.php" method="GET" class="amz-search">
            <select class="amz-search-cat" name="category">
                <option value="">All</option>
                <?php foreach ($nav_cats as $nc): ?>
                <option value="<?php echo htmlspecialchars($nc['slug']); ?>"><?php echo htmlspecialchars($nc['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="q" class="amz-search-input" placeholder="Search Betty Store..." autocomplete="off">
            <button type="submit" class="amz-search-btn"><i class='bx bx-search'></i></button>
        </form>

        <!-- Right icons -->
        <div class="amz-right">
            <!-- Account -->
            <?php if (!empty($_SESSION['admin_logged_in'])): ?>
            <a href="admin/index.php" class="amz-icon-btn">
                <span class="amz-icon-btn-top">Admin</span>
                <span class="amz-icon-btn-bot"><i class='bx bx-user-check' style="font-size:.9rem;"></i> Dashboard</span>
            </a>
            <?php elseif (!empty($_SESSION['user_id'])): ?>
            <a href="account.php" class="amz-icon-btn">
                <span class="amz-icon-btn-top">Hello, <?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
                <span class="amz-icon-btn-bot">Account &amp; Orders</span>
            </a>
            <?php else: ?>
            <a href="login.php" class="amz-icon-btn">
                <span class="amz-icon-btn-top">Hello, sign in</span>
                <span class="amz-icon-btn-bot">Account &amp; Lists</span>
            </a>
            <?php endif; ?>

            <!-- Returns & Orders dropdown -->
            <div style="position:relative;" id="returns-menu">
                <button onclick="toggleReturnsMenu()" class="amz-icon-btn" style="background:none;border:2px solid transparent;border-radius:4px;cursor:pointer;text-align:left;">
                    <span class="amz-icon-btn-top">Returns</span>
                    <span class="amz-icon-btn-bot">&amp; Orders <i class='bx bx-chevron-down' style="font-size:.8rem;vertical-align:middle;"></i></span>
                </button>
                <div id="returns-dropdown" style="display:none;position:absolute;top:calc(100% + 6px);right:0;background:#fff;border-radius:10px;box-shadow:0 8px 32px rgba(0,0,0,0.15);min-width:200px;z-index:2000;overflow:hidden;border:1px solid #e2e8f0;">
                    <a href="track_order.php" style="display:flex;align-items:center;gap:.7rem;padding:.9rem 1.2rem;color:#334155;text-decoration:none;font-size:.9rem;font-weight:500;border-bottom:1px solid #f1f5f9;transition:background .15s;">
                        <i class='bx bx-map-pin' style="color:#4f46e5;font-size:1.1rem;"></i> Track My Order
                    </a>
                    <a href="return_request.php" style="display:flex;align-items:center;gap:.7rem;padding:.9rem 1.2rem;color:#334155;text-decoration:none;font-size:.9rem;font-weight:500;transition:background .15s;">
                        <i class='bx bx-undo' style="color:#ef4444;font-size:1.1rem;"></i> Return an Item
                    </a>
                </div>
            </div>

            <!-- Favorites -->
            <a href="favorites.php" class="amz-cart" title="Favorites">
                <i class='bx bx-heart'></i>
                <?php if ($fav_count > 0): ?>
                <span class="amz-cart-count"><?php echo $fav_count; ?></span>
                <?php endif; ?>
                <span class="amz-cart-label">Wishlist</span>
            </a>

            <!-- Cart -->
            <a href="cart.php" class="amz-cart">
                <i class='bx bx-shopping-bag'></i>
                <span class="amz-cart-count"><?php echo $cart_count; ?></span>
                <span class="amz-cart-label">Cart</span>
            </a>

            <!-- Mobile toggle -->
            <button class="amz-mobile-toggle" onclick="document.querySelector('.amz-bottom').classList.toggle('open')">
                <i class='bx bx-menu'></i>
            </button>
        </div>
    </div>

    <!-- BOTTOM NAV BAR -->
    <div class="amz-bottom" id="amz-bottom-nav">
        <button class="amz-all-btn"><i class='bx bx-menu'></i> All</button>
        <a href="index.php" class="amz-bottom-link">Home</a>
        <a href="shop.php" class="amz-bottom-link">Shop</a>
        <?php foreach ($nav_cats as $nc): ?>
        <a href="shop.php?category=<?php echo htmlspecialchars($nc['slug']); ?>" class="amz-bottom-link">
            <?php echo htmlspecialchars($nc['name']); ?>
        </a>
        <?php endforeach; ?>
        <a href="shipping.php" class="amz-bottom-link">Shipping &amp; Returns</a>
        <a href="contact.php" class="amz-bottom-link">Contact</a>
        <a href="track_order.php" class="amz-bottom-link">Track Order</a>
    </div>
<script>
function toggleReturnsMenu() {
    const d = document.getElementById('returns-dropdown');
    d.style.display = d.style.display === 'none' ? 'block' : 'none';
}
document.addEventListener('click', function(e) {
    const menu = document.getElementById('returns-menu');
    if (menu && !menu.contains(e.target)) {
        document.getElementById('returns-dropdown').style.display = 'none';
    }
});
// Hover effect on dropdown links
document.querySelectorAll('#returns-dropdown a').forEach(a => {
    a.addEventListener('mouseenter', () => a.style.background = '#f8fafc');
    a.addEventListener('mouseleave', () => a.style.background = '');
});
</script>

