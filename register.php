<?php
require_once 'includes/bootstrap.php';

// Already logged in
if (!empty($_SESSION['user_id'])) {
    header("Location: account.php");
    exit();
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (!$name || !$email || !$pass || !$pass2) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($pass !== $pass2) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'An account with that email already exists.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)")
                ->execute([$name, $email, $hash]);
            $success = true;
        }
    }
}

$page_css = 'home';
include 'includes/header.php';
?>

<main class="section-padding" style="min-height:70vh; background:var(--bg-light);">
    <div class="container" style="max-width:480px; margin:3rem auto;">
        <div style="background:#fff; padding:2.5rem; border-radius:1rem; box-shadow:0 4px 6px -1px rgba(0,0,0,0.07);">
            <h2 style="margin-bottom:0.3rem; color:var(--dark);">Create Account</h2>
            <p style="color:#64748b; margin-bottom:1.8rem; font-size:0.95rem;">Join Betty for a better shopping experience.</p>

            <?php if ($success): ?>
                <div style="background:#f0fdf4; border:1px solid #86efac; color:#166534; padding:1rem 1.2rem; border-radius:0.6rem; margin-bottom:1.2rem;">
                    <i class='bx bxs-check-circle'></i> Account created! <a href="login.php" style="color:#166534; font-weight:600;">Sign in now</a>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div style="background:#fef2f2; border:1px solid #fca5a5; color:#dc2626; padding:1rem 1.2rem; border-radius:0.6rem; margin-bottom:1.2rem;">
                    <i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!$success): ?>
            <form method="POST">
                <?php echo csrf_field(); ?>
                <div style="margin-bottom:1rem;">
                    <label style="display:block; font-weight:500; margin-bottom:0.4rem;">Full Name</label>
                    <input type="text" name="name" required class="form-input" placeholder="Abebe Kebede" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                </div>
                <div style="margin-bottom:1rem;">
                    <label style="display:block; font-weight:500; margin-bottom:0.4rem;">Email Address</label>
                    <input type="email" name="email" required class="form-input" placeholder="you@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                <div style="margin-bottom:1rem;">
                    <label style="display:block; font-weight:500; margin-bottom:0.4rem;">Password</label>
                    <input type="password" name="password" required class="form-input" placeholder="Min. 6 characters">
                </div>
                <div style="margin-bottom:1.5rem;">
                    <label style="display:block; font-weight:500; margin-bottom:0.4rem;">Confirm Password</label>
                    <input type="password" name="password2" required class="form-input" placeholder="Repeat password">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%; padding:0.9rem; font-size:1rem;">Create Account</button>
            </form>
            <?php endif; ?>

            <p style="text-align:center; margin-top:1.5rem; color:#64748b; font-size:0.9rem;">
                Already have an account? <a href="login.php" style="color:var(--primary); font-weight:600;">Sign In</a>
            </p>
        </div>
    </div>
</main>

<style>
.form-input { width:100%; padding:0.75rem 1rem; border:1.5px solid #e2e8f0; border-radius:0.6rem; font-family:var(--font-main); font-size:0.95rem; outline:none; transition:border-color 0.2s; }
.form-input:focus { border-color:var(--primary); }
</style>

<?php include 'includes/footer.php'; ?>
