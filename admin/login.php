<?php
session_start();

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: index.php"); exit();
}

require_once '../includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Try DB first
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id']        = $admin['id'];
        $_SESSION['admin_name']      = $admin['name'];
        $_SESSION['admin_role']      = $admin['role'];
        header("Location: index.php"); exit();
    }

    // Fallback: hardcoded credentials (for first-time setup before DB migration)
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id']        = 0;
        $_SESSION['admin_name']      = 'Admin';
        $_SESSION['admin_role']      = 'superadmin';
        header("Location: index.php"); exit();
    }

    $error = "Invalid username or password.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Betty</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        :root { --primary: #4f46e5; }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Outfit',sans-serif; }
        body { background:#f8fafc; display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .box { background:#fff; padding:3rem; border-radius:1.2rem; box-shadow:0 10px 40px rgba(0,0,0,0.08); width:100%; max-width:400px; }
        .logo { font-size:2rem; font-weight:700; color:#0f172a; text-align:center; margin-bottom:0.3rem; }
        .logo span { color:var(--primary); }
        .sub { text-align:center; color:#94a3b8; font-size:0.88rem; margin-bottom:2rem; }
        .fg { margin-bottom:1.2rem; }
        .fg label { display:block; font-weight:500; font-size:0.9rem; color:#334155; margin-bottom:0.4rem; }
        .fg input { width:100%; padding:0.8rem 1rem; border:1.5px solid #e2e8f0; border-radius:0.6rem; outline:none; font-family:inherit; font-size:0.95rem; transition:border-color 0.2s; }
        .fg input:focus { border-color:var(--primary); }
        .btn { width:100%; padding:0.9rem; background:var(--primary); color:#fff; border:none; border-radius:0.6rem; font-size:1rem; font-weight:600; cursor:pointer; transition:0.2s; }
        .btn:hover { background:#4338ca; }
        .err { background:#fef2f2; border:1px solid #fca5a5; color:#dc2626; padding:0.8rem 1rem; border-radius:0.5rem; font-size:0.88rem; margin-bottom:1.2rem; display:flex; align-items:center; gap:0.5rem; }
    </style>
</head>
<body>
<div class="box">
    <div class="logo">Bet<span>ty</span>. Admin</div>
    <div class="sub">Sign in to your admin account</div>
    <?php if ($error): ?>
    <div class="err"><i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="fg">
            <label>Username</label>
            <input type="text" name="username" required autofocus value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
        </div>
        <div class="fg">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn">Sign In</button>
    </form>
</div>
</body>
</html>
