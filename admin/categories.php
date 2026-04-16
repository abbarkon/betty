<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php"); exit();
}
require_once '../includes/db.php';

$new_messages_count = 0;
try { $new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn(); } catch(Exception $e){}

$error = '';
$success = '';

// Delete
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    // Check if any products use this category
    $cat = $pdo->prepare("SELECT slug FROM categories WHERE id = ?");
    $cat->execute([$del_id]);
    $row = $cat->fetch();
    if ($row) {
        $used = (int)$pdo->prepare("SELECT COUNT(*) FROM products WHERE category = ?")->execute([$row['slug']]) ? $pdo->query("SELECT COUNT(*) FROM products WHERE category = '{$row['slug']}'")->fetchColumn() : 0;
        if ($used > 0) {
            $error = "Cannot delete â€” {$used} product(s) are using this category.";
        } else {
            $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$del_id]);
            header("Location: categories.php"); exit();
        }
    }
}

// Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? 'bx-tag');
    $edit_id = intval($_POST['edit_id'] ?? 0);

    // Auto-generate slug from name
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name));
    $slug = trim($slug, '-');

    if (!$name) {
        $error = 'Category name is required.';
    } else {
        try {
            if ($edit_id > 0) {
                $pdo->prepare("UPDATE categories SET name = ?, icon = ? WHERE id = ?")
                    ->execute([$name, $icon, $edit_id]);
                $success = 'Category updated.';
            } else {
                $pdo->prepare("INSERT INTO categories (name, slug, icon) VALUES (?, ?, ?)")
                    ->execute([$name, $slug, $icon]);
                $success = 'Category added.';
            }
        } catch (Exception $e) {
            $error = 'That category name/slug already exists.';
        }
    }
}

// Edit prefill
$edit_cat = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $s->execute([intval($_GET['edit'])]);
    $edit_cat = $s->fetch();
}

$cats = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category = c.slug) as product_count FROM categories c ORDER BY c.name ASC")->fetchAll();

// Common boxicons for the picker
$icon_options = [
    'bx-tag','bx-laptop','bxs-t-shirt','bx-watch','bxs-spa','bx-home-heart',
    'bxs-droplet','bxs-droplet-half','bx-wind','bx-shopping-bag','bxs-crown',
    'bx-gift','bxs-star','bx-dumbbell','bx-food-menu','bx-camera','bx-music',
    'bx-book','bx-car','bxs-baby-carriage','bx-run','bxs-dog','bx-leaf',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Categories - Betty Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        :root{--primary:#4f46e5;--dark:#0f172a;--bg:#f8fafc;--text:#334155;--border:#e2e8f0}
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Outfit',sans-serif}
        body{background:var(--bg);color:var(--text);display:flex;min-height:100vh}
        .sidebar{width:250px;background:#fff;border-right:1px solid var(--border);padding:2rem 1rem;flex-shrink:0}
        .logo{font-size:1.5rem;font-weight:700;color:var(--dark);padding:0 1rem;margin-bottom:2rem;display:block;text-decoration:none}
        .logo span{color:var(--primary)}
        .nav-link{display:flex;align-items:center;gap:.8rem;padding:.8rem 1rem;color:var(--text);text-decoration:none;border-radius:.5rem;transition:.3s;margin-bottom:.5rem}
        .nav-link:hover,.nav-link.active{background:var(--primary);color:#fff}
        .nav-badge{margin-left:auto;background:#ef4444;color:#fff;font-size:.72rem;font-weight:800;padding:.1rem .5rem;border-radius:999px}
        .main-content{flex:1;padding:2rem;overflow-y:auto}
        .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem}
        .header h1{color:var(--dark);font-size:1.8rem}
        .card{background:#fff;border-radius:1rem;box-shadow:0 4px 6px -1px rgba(0,0,0,.05);padding:1.8rem;margin-bottom:2rem}
        .form-group{margin-bottom:1.2rem}
        .form-group label{display:block;font-weight:500;font-size:.9rem;margin-bottom:.4rem;color:var(--dark)}
        input[type=text]{width:100%;padding:.75rem 1rem;border:1.5px solid var(--border);border-radius:.6rem;font-family:inherit;font-size:.95rem;outline:none;transition:border-color .2s}
        input[type=text]:focus{border-color:var(--primary)}
        .btn-primary{padding:.7rem 1.4rem;background:var(--primary);color:#fff;border:none;border-radius:.6rem;cursor:pointer;font-family:inherit;font-size:.95rem;font-weight:600}
        .btn-outline{padding:.7rem 1.4rem;background:#fff;color:var(--text);border:1.5px solid var(--border);border-radius:.6rem;cursor:pointer;font-family:inherit;font-size:.95rem;text-decoration:none;display:inline-block}
        table{width:100%;border-collapse:collapse}
        th,td{padding:.9rem 1rem;text-align:left;border-bottom:1px solid var(--border);font-size:.9rem}
        th{color:#64748b;font-weight:500}
        .icon-grid{display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.5rem}
        .icon-opt{width:40px;height:40px;border:1.5px solid var(--border);border-radius:.5rem;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:1.2rem;transition:all .2s}
        .icon-opt:hover,.icon-opt.selected{border-color:var(--primary);background:#eef2ff;color:var(--primary)}
        .logout-btn{padding:.5rem 1rem;background:#ef4444;color:#fff;text-decoration:none;border-radius:.3rem;font-size:.9rem}
    </style>
</head>
<body>
<aside class="sidebar">
    <a href="index.php" class="logo">Bet<span>ty</span>. View</a>
    <nav>
        <a href="index.php" class="nav-link"><i class='bx bxs-dashboard'></i> Dashboard</a>
        <a href="products.php" class="nav-link"><i class='bx bx-shopping-bag'></i> Products</a>
        <a href="categories.php" class="nav-link active"><i class='bx bx-category'></i> Categories</a>
        <a href="orders.php" class="nav-link"><i class='bx bx-receipt'></i> Orders</a>
        <a href="returns.php" class="nav-link"><i class='bx bx-undo'></i> Returns</a>
        <a href="messages.php" class="nav-link">
            <i class='bx bx-envelope'></i> Messages
            <?php if ($new_messages_count > 0): ?><span class="nav-badge"><?php echo $new_messages_count; ?></span><?php endif; ?>
        </a>
        <a href="coupons.php" class="nav-link"><i class='bx bxs-coupon'></i> Coupons</a>
        <a href="flash_sales.php" class="nav-link"><i class='bx bxs-zap'></i> Flash Sales</a>
        <a href="users.php" class="nav-link"><i class='bx bxs-group'></i> Users</a>
        <a href="newsletter.php" class="nav-link"><i class='bx bx-mail-send'></i> Newsletter</a>
        <a href="reports.php" class="nav-link"><i class='bx bx-bar-chart-alt-2'></i> Reports</a>
        <a href="settings.php" class="nav-link"><i class='bx bx-cog'></i> Settings</a>
        <a href="admins.php" class="nav-link"><i class='bx bxs-user-badge'></i> Admins</a>
    </nav>
</aside>

<main class="main-content">
    <div class="header">
        <h1><?php echo $edit_cat ? 'Edit Category' : 'Categories'; ?></h1>
        <a href="logout.php" class="logout-btn">Log Out</a>
    </div>

    <?php if ($error): ?>
    <div style="background:#fef2f2;border:1px solid #fca5a5;color:#dc2626;padding:.9rem 1.2rem;border-radius:.6rem;margin-bottom:1.5rem;">
        <i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div style="background:#f0fdf4;border:1px solid #86efac;color:#166534;padding:.9rem 1.2rem;border-radius:.6rem;margin-bottom:1.5rem;">
        <i class='bx bxs-check-circle'></i> <?php echo htmlspecialchars($success); ?>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:340px 1fr;gap:2rem;align-items:start;">

        <!-- Form -->
        <div class="card">
            <h3 style="margin-bottom:1.5rem;color:var(--dark);"><?php echo $edit_cat ? 'Edit Category' : 'Add New Category'; ?></h3>
            <form method="POST">
                <input type="hidden" name="edit_id" value="<?php echo $edit_cat ? $edit_cat['id'] : 0; ?>">

                <div class="form-group">
                    <label>Category Name</label>
                    <input type="text" name="name" required placeholder="e.g. Hair Care"
                        value="<?php echo htmlspecialchars($edit_cat['name'] ?? ''); ?>">
                    <p style="font-size:.78rem;color:#94a3b8;margin-top:.3rem;">Slug is auto-generated from the name.</p>
                </div>

                <div class="form-group">
                    <label>Icon <span style="color:#94a3b8;font-weight:400;">(click to select)</span></label>
                    <input type="hidden" name="icon" id="icon-input" value="<?php echo htmlspecialchars($edit_cat['icon'] ?? 'bx-tag'); ?>">
                    <div class="icon-grid">
                        <?php foreach ($icon_options as $ico): ?>
                        <div class="icon-opt <?php echo ($edit_cat['icon'] ?? 'bx-tag') === $ico ? 'selected' : ''; ?>"
                             onclick="selectIcon('<?php echo $ico; ?>')" title="<?php echo $ico; ?>">
                            <i class='bx <?php echo $ico; ?>'></i>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div style="display:flex;gap:.8rem;margin-top:1.5rem;">
                    <button type="submit" class="btn-primary" style="flex:1;">
                        <?php echo $edit_cat ? 'Update' : 'Add Category'; ?>
                    </button>
                    <?php if ($edit_cat): ?>
                    <a href="categories.php" class="btn-outline">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="card">
            <h3 style="margin-bottom:1.5rem;color:var(--dark);">All Categories (<?php echo count($cats); ?>)</h3>
            <table>
                <thead>
                    <tr><th>Icon</th><th>Name</th><th>Slug</th><th>Products</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($cats)): ?>
                    <tr><td colspan="5" style="text-align:center;color:#94a3b8;padding:2rem;">No categories yet.</td></tr>
                    <?php else: foreach ($cats as $c): ?>
                    <tr>
                        <td>
                            <div style="width:36px;height:36px;border-radius:10px;background:#eef2ff;display:flex;align-items:center;justify-content:center;color:var(--primary);font-size:1.1rem;">
                                <i class='bx <?php echo htmlspecialchars($c['icon']); ?>'></i>
                            </div>
                        </td>
                        <td style="font-weight:600;"><?php echo htmlspecialchars($c['name']); ?></td>
                        <td style="color:#64748b;font-size:.85rem;"><?php echo htmlspecialchars($c['slug']); ?></td>
                        <td>
                            <span style="background:#e0e7ff;color:var(--primary);padding:.2rem .7rem;border-radius:999px;font-size:.82rem;font-weight:600;">
                                <?php echo (int)$c['product_count']; ?>
                            </span>
                        </td>
                        <td style="display:flex;gap:.6rem;align-items:center;">
                            <a href="categories.php?edit=<?php echo $c['id']; ?>" style="color:var(--primary);font-size:.85rem;text-decoration:none;"><i class='bx bx-edit'></i> Edit</a>
                            <a href="categories.php?delete=<?php echo $c['id']; ?>" style="color:#ef4444;font-size:.85rem;text-decoration:none;" onclick="return confirm('Delete this category?')"><i class='bx bx-trash'></i> Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
function selectIcon(ico) {
    document.getElementById('icon-input').value = ico;
    document.querySelectorAll('.icon-opt').forEach(el => el.classList.remove('selected'));
    event.currentTarget.classList.add('selected');
}
</script>
</body>
</html>
