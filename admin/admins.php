<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php"); exit();
}
// Only superadmin can manage admins
if (($_SESSION['admin_role'] ?? '') !== 'superadmin') {
    header("Location: index.php"); exit();
}

require_once '../includes/db.php';

$new_messages_count = 0;
try { $new_messages_count = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'New'")->fetchColumn(); } catch(Exception $e){}

$error = $success = '';

// Delete
if (isset($_GET['delete'])) {
    $del = intval($_GET['delete']);
    if ($del === (int)($_SESSION['admin_id'] ?? 0)) {
        $error = "You cannot delete your own account.";
    } else {
        $pdo->prepare("DELETE FROM admins WHERE id = ?")->execute([$del]);
        header("Location: admins.php"); exit();
    }
}

// Edit prefill
$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
    $s->execute([intval($_GET['edit'])]);
    $edit = $s->fetch();
}

// Add / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $edit_id  = intval($_POST['edit_id'] ?? 0);
    $name     = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role     = $_POST['role'] ?? 'admin';
    $password = $_POST['password'] ?? '';

    if (!$name || !$username) {
        $error = 'Name and username are required.';
    } elseif ($edit_id === 0 && strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        try {
            if ($edit_id > 0) {
                if ($password !== '') {
                    $pdo->prepare("UPDATE admins SET name=?, username=?, role=?, password=? WHERE id=?")
                        ->execute([$name, $username, $role, password_hash($password, PASSWORD_DEFAULT), $edit_id]);
                } else {
                    $pdo->prepare("UPDATE admins SET name=?, username=?, role=? WHERE id=?")
                        ->execute([$name, $username, $role, $edit_id]);
                }
                $success = 'Admin updated successfully.';
            } else {
                $pdo->prepare("INSERT INTO admins (name, username, password, role) VALUES (?, ?, ?, ?)")
                    ->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
                $success = 'Admin account created.';
            }
            $edit = null;
        } catch (Exception $e) {
            $error = 'Username already exists.';
        }
    }
}

$admins = $pdo->query("SELECT * FROM admins ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Admins - Betty</title>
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
        label{display:block;font-weight:500;font-size:.9rem;color:var(--dark);margin-bottom:.4rem}
        input[type=text],input[type=password],select{width:100%;padding:.75rem 1rem;border:1.5px solid var(--border);border-radius:.6rem;font-family:inherit;font-size:.95rem;outline:none;transition:border-color .2s}
        input:focus,select:focus{border-color:var(--primary)}
        .hint{font-size:.78rem;color:#94a3b8;margin-top:.3rem}
        .grid-2{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
        .btn-primary{padding:.75rem 1.5rem;background:var(--primary);color:#fff;border:none;border-radius:.6rem;cursor:pointer;font-family:inherit;font-size:.95rem;font-weight:600}
        .btn-outline{padding:.75rem 1.5rem;background:#fff;color:var(--text);border:1.5px solid var(--border);border-radius:.6rem;cursor:pointer;font-family:inherit;font-size:.95rem;text-decoration:none;display:inline-block}
        table{width:100%;border-collapse:collapse}
        th,td{padding:.9rem 1rem;text-align:left;border-bottom:1px solid var(--border);font-size:.9rem}
        th{color:#64748b;font-weight:500}
        .avatar{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.95rem;color:#fff;flex-shrink:0}
        .logout-btn{padding:.5rem 1rem;background:#ef4444;color:#fff;text-decoration:none;border-radius:.3rem;font-size:.9rem}
    </style>
</head>
<body>
<aside class="sidebar">
    <a href="index.php" class="logo">Bet<span>ty</span>. View</a>
    <nav>
        <a href="index.php" class="nav-link"><i class='bx bxs-dashboard'></i> Dashboard</a>
        <a href="products.php" class="nav-link"><i class='bx bx-shopping-bag'></i> Products</a>
        <a href="categories.php" class="nav-link"><i class='bx bx-category'></i> Categories</a>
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
        <a href="admins.php" class="nav-link active"><i class='bx bxs-user-badge'></i> Admins</a>
    </nav>
</aside>

<main class="main-content">
    <div class="header">
        <h1>Admin Accounts</h1>
        <a href="logout.php" class="logout-btn">Log Out</a>
    </div>

    <?php if ($error): ?>
    <div style="background:#fef2f2;border:1px solid #fca5a5;color:#dc2626;padding:.9rem 1.2rem;border-radius:.6rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.5rem;">
        <i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div style="background:#f0fdf4;border:1px solid #86efac;color:#166534;padding:.9rem 1.2rem;border-radius:.6rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.5rem;">
        <i class='bx bxs-check-circle'></i> <?php echo htmlspecialchars($success); ?>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:360px 1fr;gap:2rem;align-items:start;">

        <!-- Form -->
        <div class="card">
            <h3 style="margin-bottom:1.5rem;color:var(--dark);"><?php echo $edit ? 'Edit Admin' : 'Add New Admin'; ?></h3>
            <form method="POST">
                <input type="hidden" name="edit_id" value="<?php echo $edit ? $edit['id'] : 0; ?>">

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" required placeholder="e.g. Abebe Kebede"
                        value="<?php echo htmlspecialchars($edit['name'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required placeholder="e.g. abebe"
                        value="<?php echo htmlspecialchars($edit['username'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Password <?php echo $edit ? '<span style="color:#94a3b8;font-weight:400;">(leave blank to keep current)</span>' : ''; ?></label>
                    <input type="password" name="password" <?php echo $edit ? '' : 'required'; ?> placeholder="Min. 6 characters">
                </div>

                <div class="form-group">
                    <label>Role</label>
                    <select name="role">
                        <option value="admin" <?php echo ($edit['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="superadmin" <?php echo ($edit['role'] ?? '') === 'superadmin' ? 'selected' : ''; ?>>Super Admin</option>
                    </select>
                    <p class="hint">Super Admin can manage other admin accounts.</p>
                </div>

                <div style="display:flex;gap:.8rem;margin-top:1.5rem;">
                    <button type="submit" class="btn-primary" style="flex:1;">
                        <?php echo $edit ? 'Update Admin' : 'Create Admin'; ?>
                    </button>
                    <?php if ($edit): ?>
                    <a href="admins.php" class="btn-outline">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="card">
            <h3 style="margin-bottom:1.5rem;color:var(--dark);">All Admins (<?php echo count($admins); ?>)</h3>
            <table>
                <thead>
                    <tr><th>Admin</th><th>Username</th><th>Role</th><th>Created</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($admins)): ?>
                    <tr><td colspan="5" style="text-align:center;color:#94a3b8;padding:2rem;">No admins yet. Run the migration SQL first.</td></tr>
                    <?php else: foreach ($admins as $a):
                        $colors = ['superadmin'=>'#4f46e5','admin'=>'#0891b2'];
                        $bg = $colors[$a['role']] ?? '#64748b';
                    ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:.8rem;">
                                <div class="avatar" style="background:<?php echo $bg; ?>;"><?php echo strtoupper(mb_substr($a['name'],0,1)); ?></div>
                                <span style="font-weight:600;"><?php echo htmlspecialchars($a['name']); ?></span>
                            </div>
                        </td>
                        <td style="color:#64748b;">@<?php echo htmlspecialchars($a['username']); ?></td>
                        <td>
                            <span style="background:<?php echo $a['role']==='superadmin'?'#e0e7ff':'#e0f2fe'; ?>;color:<?php echo $a['role']==='superadmin'?'#3730a3':'#0369a1'; ?>;padding:.2rem .7rem;border-radius:999px;font-size:.8rem;font-weight:600;">
                                <?php echo $a['role'] === 'superadmin' ? 'â­ Super Admin' : 'Admin'; ?>
                            </span>
                        </td>
                        <td style="color:#64748b;font-size:.85rem;"><?php echo date('M d, Y', strtotime($a['created_at'])); ?></td>
                        <td style="display:flex;gap:.6rem;align-items:center;">
                            <a href="admins.php?edit=<?php echo $a['id']; ?>" style="color:var(--primary);font-size:.85rem;text-decoration:none;"><i class='bx bx-edit'></i> Edit</a>
                            <?php if ($a['id'] !== (int)($_SESSION['admin_id'] ?? -1)): ?>
                            <a href="admins.php?delete=<?php echo $a['id']; ?>" style="color:#ef4444;font-size:.85rem;text-decoration:none;" onclick="return confirm('Delete this admin?')"><i class='bx bx-trash'></i> Delete</a>
                            <?php else: ?>
                            <span style="color:#94a3b8;font-size:.82rem;">You</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
</body>
</html>
