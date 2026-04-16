<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db.php';
require_once '../includes/bootstrap.php';

// Manual Telegram post for existing product
if (isset($_GET['tg']) && isset($_GET['id'])) {
    require_once '../includes/telegram.php';
    $tg_id = intval($_GET['id']);
    $tg_p  = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $tg_p->execute([$tg_id]);
    $tg_product = $tg_p->fetch();
    if ($tg_product) {
        telegram_post(telegram_product_message($tg_product, APP_BASE_URL), (string)$tg_product['image_url']);
    }
    header("Location: product_form.php?id={$tg_id}&tg_sent=1"); exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$product = [
    'title' => '', 'description' => '', 'price' => '', 'old_price' => '',
    'category' => 'electronics', 'image_url' => '', 'is_trending' => 0, 'badge' => '', 'stock' => 100
];

// Load existing data if edit mode
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $fetch = $stmt->fetch();
    if ($fetch)
        $product = $fetch;
}

$upload_error = '';

// Handle Form Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p_title = trim($_POST['title']);
    $p_desc  = trim($_POST['description']);
    $p_price = floatval($_POST['price']);
    $p_old   = !empty($_POST['old_price']) ? floatval($_POST['old_price']) : null;
    $p_cat   = $_POST['category'];
    $p_trend = isset($_POST['is_trending']) ? 1 : 0;
    $p_badge = !empty($_POST['badge']) ? trim($_POST['badge']) : null;
    $p_stock = max(0, intval($_POST['stock'] ?? 100));

    // --- Image handling ---
    $p_img = trim($_POST['image_url'] ?? ''); // fallback to URL field

    if (!empty($_FILES['image_file']['name'])) {
        $file     = $_FILES['image_file'];
        $allowed  = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5 MB

        if (!in_array($file['type'], $allowed)) {
            $upload_error = 'Only JPG, PNG, WEBP, or GIF images are allowed.';
        } elseif ($file['size'] > $max_size) {
            $upload_error = 'Image must be under 5 MB.';
        } else {
            $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'product_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
            $dest     = dirname(__DIR__) . '/assets/images/' . $filename;

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $p_img = 'assets/images/' . $filename;
            } else {
                $upload_error = 'Failed to save the uploaded file. Check folder permissions.';
            }
        }
    }

    if (!$upload_error) {
        if ($id > 0) {
            // Check if stock is being restocked from 0
            $old_stock_stmt = $pdo->prepare("SELECT stock, title FROM products WHERE id = ?");
            $old_stock_stmt->execute([$id]);
            $old = $old_stock_stmt->fetch();
            $was_out_of_stock = $old && (int)$old['stock'] === 0 && $p_stock > 0;

            $sql  = "UPDATE products SET title=?, description=?, price=?, old_price=?, category=?, image_url=?, is_trending=?, badge=?, stock=? WHERE id=?";
            $pdo->prepare($sql)->execute([$p_title, $p_desc, $p_price, $p_old, $p_cat, $p_img, $p_trend, $p_badge, $p_stock, $id]);

            // Send restock notifications
            if ($was_out_of_stock) {
                require_once '../includes/mailer.php';
                require_once '../includes/email_templates.php';
                $notify_stmt = $pdo->prepare("SELECT email FROM stock_notifications WHERE product_id = ?");
                $notify_stmt->execute([$id]);
                $notify_emails = $notify_stmt->fetchAll(PDO::FETCH_COLUMN);
                foreach ($notify_emails as $ne) {
                    $html = email_back_in_stock($p_title, $id, APP_BASE_URL);
                    send_email($ne, "Back in Stock: {$p_title}", $html, $err, true);
                }
                $pdo->prepare("DELETE FROM stock_notifications WHERE product_id = ?")->execute([$id]);
            }
        } else {
            $sql  = "INSERT INTO products (title, description, price, old_price, category, image_url, is_trending, badge, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([$p_title, $p_desc, $p_price, $p_old, $p_cat, $p_img, $p_trend, $p_badge, $p_stock]);
            $new_id = $pdo->lastInsertId();

            // Post to Telegram group
            require_once '../includes/telegram.php';
            $new_product = [
                'id'          => $new_id,
                'title'       => $p_title,
                'description' => $p_desc,
                'price'       => $p_price,
                'old_price'   => $p_old,
                'category'    => $p_cat,
                'image_url'   => $p_img,
                'badge'       => $p_badge,
            ];
            // Post to Telegram group — pass raw image_url (local path or http URL)
            telegram_post(telegram_product_message($new_product, APP_BASE_URL), (string)$p_img);
        }
        header("Location: products.php");
        exit();
    }
}

// Scan existing images in assets/images for the picker
$images_dir  = dirname(__DIR__) . '/assets/images/';
$image_exts  = ['jpg','jpeg','png','webp','gif'];
$local_images = [];
if (is_dir($images_dir)) {
    foreach (scandir($images_dir) as $f) {
        if ($f === '.' || $f === '..') continue;
        if (in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), $image_exts)) {
            $local_images[] = $f;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Product - Betty Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        :root { --primary: #4f46e5; --dark: #0f172a; --bg: #f8fafc; --text: #334155; --border: #e2e8f0; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Outfit', sans-serif; }
        body { background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background: #fff; border-right: 1px solid var(--border); padding: 2rem 1rem; }
        .logo { font-size: 1.5rem; font-weight: 700; color: var(--dark); padding: 0 1rem; margin-bottom: 2rem; }
        .logo span { color: var(--primary); }
        .nav-link { display: flex; align-items: center; gap: 0.8rem; padding: 0.8rem 1rem; color: var(--text); text-decoration: none; border-radius: 0.5rem; transition: 0.3s; margin-bottom: 0.5rem; }
        .nav-link:hover, .nav-link.active { background: var(--primary); color: #fff; }
        .main-content { flex: 1; padding: 2rem; overflow-y: auto; max-width: 800px; }
        .header { display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; }
        .header h1 { color: var(--dark); font-size: 1.8rem; }
        
        .form-container { background: #fff; padding: 2rem; border-radius: 1rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--dark); }
        input[type="text"], input[type="number"], select, textarea {
            width: 100%; padding: 0.8rem; border: 1px solid var(--border); border-radius: 0.5rem; outline: none; font-family: inherit;
        }
        input:focus, select:focus, textarea:focus { border-color: var(--primary); }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        .btn-primary { padding: 0.8rem 1.5rem; background: var(--primary); color: #fff; border: none; border-radius: 0.5rem; font-size: 1rem; cursor: pointer; transition: 0.3s; }
        .btn-primary:hover { background: #4338ca; }
        .btn-outline { padding: 0.8rem 1.5rem; background: transparent; color: var(--dark); border: 1px solid var(--border); border-radius: 0.5rem; text-decoration: none; display:inline-block; margin-right: 1rem; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="logo">Bet<span>ty</span>. View</div>
        <nav>
            <a href="index.php" class="nav-link"><i class='bx bxs-dashboard'></i> Dashboard</a>
            <a href="products.php" class="nav-link active"><i class='bx bx-shopping-bag'></i> Products</a>
        <a href="categories.php" class="nav-link"><i class='bx bx-category'></i> Categories</a>
            <a href="orders.php" class="nav-link"><i class='bx bx-receipt'></i> Orders</a>
        <a href="returns.php" class="nav-link"><i class='bx bx-undo'></i> Returns</a>
            <a href="messages.php" class="nav-link"><i class='bx bx-envelope'></i> Messages</a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="header">
            <a href="products.php" style="color:var(--text); font-size:1.5rem;"><i class='bx bx-arrow-back'></i></a>
            <h1><?php echo $id > 0 ? 'Edit Product' : 'Add New Product'; ?></h1>
        </div>

        <div class="form-container">
            <form action="product_form.php<?php echo $id > 0 ? '?id=' . $id : ''; ?>" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Product Title</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($product['title']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Description (Optional)</label>
                    <textarea name="description" rows="3"><?php echo htmlspecialchars($product['description']); ?></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Price ($)</label>
                        <input type="number" step="0.01" name="price" value="<?php echo $product['price']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Old Price ($) - <i>Optional for Sale</i></label>
                        <input type="number" step="0.01" name="old_price" value="<?php echo $product['old_price']; ?>">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category">
                            <?php
                            $cat_list = $pdo->query("SELECT name, slug FROM categories ORDER BY name ASC")->fetchAll();
                            if (empty($cat_list)):
                                // Fallback if categories table not yet created
                                $fallback = ['electronics'=>'Electronics','fashion'=>'Fashion','accessories'=>'Accessories','beauty'=>'Beauty','home'=>'Home & Living','perfumes'=>'Perfumes','haircare'=>'Hair Care','lotions'=>'Lotions'];
                                foreach ($fallback as $slug => $label):
                            ?>
                                <option value="<?php echo $slug; ?>" <?php echo $product['category']==$slug?'selected':''; ?>><?php echo $label; ?></option>
                            <?php   endforeach;
                            else:
                                foreach ($cat_list as $cl):
                            ?>
                                <option value="<?php echo htmlspecialchars($cl['slug']); ?>" <?php echo $product['category']==$cl['slug']?'selected':''; ?>>
                                    <?php echo htmlspecialchars($cl['name']); ?>
                                </option>
                            <?php   endforeach;
                            endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Badge - <i>e.g., Sale, New</i></label>
                        <input type="text" name="badge" value="<?php echo htmlspecialchars($product['badge']); ?>">
                    </div>
                </div>

                <?php if (isset($_GET['tg_sent'])): ?>
        <div style="background:#e8f4fd;border:1px solid #bfdbfe;color:#1d4ed8;padding:.9rem 1.2rem;border-radius:.6rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.5rem;">
            <i class='bx bxl-telegram'></i> Product posted to Telegram successfully!
        </div>
        <?php endif; ?>
        <?php if ($upload_error): ?>
                <div style="background:#fef2f2; border:1px solid #fca5a5; color:#dc2626; padding:0.9rem 1rem; border-radius:0.5rem; margin-bottom:1rem;">
                    <i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($upload_error); ?>
                </div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Product Image</label>
                    <?php $cur = htmlspecialchars($product['image_url']); ?>
                    <div style="margin-bottom:1rem;">
                        <img id="img-preview"
                             src="<?php echo $cur ? (str_starts_with($cur,'http') ? $cur : '../'.$cur) : ''; ?>"
                             alt="Preview"
                             style="width:160px; height:160px; object-fit:cover; border-radius:0.6rem; border:2px solid var(--border); background:#f1f5f9; <?php echo $cur ? '' : 'display:none;'; ?>">
                    </div>
                    <div style="display:flex; margin-bottom:1rem; border:1px solid var(--border); border-radius:0.5rem; overflow:hidden; width:fit-content;">
                        <button type="button" id="tab-upload"  onclick="switchTab('upload')"  style="padding:0.5rem 1.1rem; border:none; cursor:pointer; font-family:inherit; font-size:0.9rem; background:var(--primary); color:#fff;"><i class='bx bx-upload'></i> Upload</button>
                        <button type="button" id="tab-library" onclick="switchTab('library')" style="padding:0.5rem 1.1rem; border:none; cursor:pointer; font-family:inherit; font-size:0.9rem; background:#fff; color:var(--text);"><i class='bx bx-images'></i> Library</button>
                        <button type="button" id="tab-url"     onclick="switchTab('url')"     style="padding:0.5rem 1.1rem; border:none; cursor:pointer; font-family:inherit; font-size:0.9rem; background:#fff; color:var(--text);"><i class='bx bx-link'></i> URL</button>
                    </div>
                    <div id="panel-upload">
                        <label for="image_file" style="display:flex; flex-direction:column; align-items:center; justify-content:center; border:2px dashed var(--border); border-radius:0.6rem; padding:2rem; cursor:pointer; background:#fafafa;">
                            <i class='bx bx-cloud-upload' style="font-size:2.5rem; color:#94a3b8; margin-bottom:0.5rem;"></i>
                            <span style="font-weight:500; color:var(--dark);">Click to upload or drag &amp; drop</span>
                            <span style="font-size:0.82rem; color:#94a3b8; margin-top:0.3rem;">JPG, PNG, WEBP, GIF &mdash; max 5 MB</span>
                            <input type="file" id="image_file" name="image_file" accept="image/*" style="display:none;" onchange="previewFile(this)">
                        </label>
                    </div>
                    <div id="panel-library" style="display:none;">
                        <?php if (empty($local_images)): ?>
                            <p style="color:#94a3b8; font-size:0.9rem; padding:1rem 0;">No images in assets/images yet. Upload one first.</p>
                        <?php else: ?>
                        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(90px,1fr)); gap:0.6rem; max-height:260px; overflow-y:auto; padding:0.3rem;">
                            <?php foreach ($local_images as $img): ?>
                            <div onclick="selectLibraryImage('assets/images/<?php echo htmlspecialchars($img); ?>')"
                                 class="lib-thumb"
                                 style="cursor:pointer; border-radius:0.5rem; overflow:hidden; border:2px solid transparent; transition:border-color 0.2s;">
                                <img src="../assets/images/<?php echo htmlspecialchars($img); ?>"
                                     alt="<?php echo htmlspecialchars($img); ?>"
                                     style="width:100%; height:80px; object-fit:cover; display:block;">
                                <p style="font-size:0.7rem; color:#64748b; padding:0.2rem 0.3rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin:0;"><?php echo htmlspecialchars($img); ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div id="panel-url" style="display:none;">
                        <input type="text" id="image_url_input"
                               placeholder="https://images.unsplash.com/..."
                               value="<?php echo str_starts_with($cur,'http') ? $cur : ''; ?>"
                               oninput="updatePreviewFromUrl(this.value)"
                               style="width:100%;">
                        <p style="font-size:0.82rem; color:#94a3b8; margin-top:0.4rem;">Paste any public image URL.</p>
                    </div>
                    <input type="hidden" name="image_url" id="image_url_hidden" value="<?php echo htmlspecialchars($product['image_url']); ?>">
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock" min="0" value="<?php echo (int)($product['stock'] ?? 100); ?>" required>
                    </div>
                    <div class="form-group" style="display:flex; align-items:flex-end; padding-bottom:0.3rem;">
                        <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                            <input type="checkbox" name="is_trending" value="1" <?php if ($product['is_trending']) echo 'checked'; ?>>
                            Show in Trending (Homepage)
                        </label>
                    </div>
                </div>

                <div style="margin-top: 2rem; display:flex; align-items:center; gap:1rem; flex-wrap:wrap;">
                    <a href="products.php" class="btn-outline">Cancel</a>
                    <button type="submit" class="btn-primary">Save Product</button>
                    <?php if ($id > 0): ?>
                    <a href="product_form.php?id=<?php echo $id; ?>&tg=1" class="btn-outline" style="display:inline-flex;align-items:center;gap:.4rem;color:#0088cc;border-color:#0088cc;" onclick="return confirm('Post this product to Telegram?')">
                        <i class='bx bxl-telegram'></i> Post to Telegram
                    </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </main>
<script>
function switchTab(tab) {
    ['upload','library','url'].forEach(t => {
        document.getElementById('panel-' + t).style.display = t === tab ? 'block' : 'none';
        const btn = document.getElementById('tab-' + t);
        btn.style.background = t === tab ? 'var(--primary)' : '#fff';
        btn.style.color      = t === tab ? '#fff' : 'var(--text)';
    });
    // Clear file input when switching away from upload
    if (tab !== 'upload') document.getElementById('image_file').value = '';
}

function previewFile(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        showPreview(e.target.result);
        // Clear the hidden URL field so PHP uses the uploaded file
        document.getElementById('image_url_hidden').value = '';
    };
    reader.readAsDataURL(input.files[0]);
}

function selectLibraryImage(path) {
    document.querySelectorAll('.lib-thumb').forEach(el => el.style.borderColor = 'transparent');
    event.currentTarget.style.borderColor = 'var(--primary)';
    document.getElementById('image_url_hidden').value = path;
    // Show preview (path is relative to project root, we need ../ for admin context)
    showPreview('../' + path);
    // Clear file input
    document.getElementById('image_file').value = '';
}

function updatePreviewFromUrl(val) {
    document.getElementById('image_url_hidden').value = val;
    if (val) showPreview(val);
}

function showPreview(src) {
    const img = document.getElementById('img-preview');
    img.src = src;
    img.style.display = 'block';
}

// Auto-detect which tab to open on load based on existing value
(function() {
    const hidden = document.getElementById('image_url_hidden').value;
    if (!hidden) return;
    if (hidden.startsWith('assets/images/')) {
        switchTab('library');
        // Highlight the matching thumb
        document.querySelectorAll('.lib-thumb').forEach(el => {
            if (el.dataset && el.getAttribute('onclick') && el.getAttribute('onclick').includes(hidden)) {
                el.style.borderColor = 'var(--primary)';
            }
        });
    } else if (hidden.startsWith('http')) {
        switchTab('url');
        document.getElementById('image_url_input').value = hidden;
    }
})();
</script>
</body>
</html>
