<?php
require_once 'includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    header("Location: account.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!$email || !$pass) {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email']= $user['email'];
            $redirect = $_GET['redirect'] ?? 'account.php';
            header("Location: " . $redirect);
            exit();
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$page_css = 'home';
include 'includes/header.php';
?>

<main class="section-padding" style="min-height:70vh; background:var(--bg-light);">
    <div class="container" style="max-width:440px; margin:3rem auto;">
        <div style="background:#fff; padding:2.5rem; border-radius:1rem; box-shadow:0 4px 6px -1px rgba(0,0,0,0.07);">
            <h2 style="margin-bottom:0.3rem; color:var(--dark);">Welcome Back</h2>
            <p style="color:#64748b; margin-bottom:1.8rem; font-size:0.95rem;">Sign in to your Betty account.</p>

            <?php if ($error): ?>
                <div style="background:#fef2f2; border:1px solid #fca5a5; color:#dc2626; padding:1rem 1.2rem; border-radius:0.6rem; margin-bottom:1.2rem;">
                    <i class='bx bxs-error-circle'></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <?php echo csrf_field(); ?>
                <div style="margin-bottom:1rem;">
                    <label style="display:block; font-weight:500; margin-bottom:0.4rem;">Email Address</label>
                    <input type="email" name="email" required class="form-input" placeholder="you@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                <div style="margin-bottom:1.5rem;">
                    <label style="display:block; font-weight:500; margin-bottom:0.4rem;">Password</label>
                    <input type="password" name="password" required class="form-input" placeholder="Your password">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%; padding:0.9rem; font-size:1rem;">Sign In</button>
            </form>

            <p style="text-align:center; margin-top:1.5rem; color:#64748b; font-size:0.9rem;">
                Don't have an account? <a href="register.php" style="color:var(--primary); font-weight:600;">Create one</a>
            </p>
        </div>
    </div>
</main>

<style>
.form-input { width:100%; padding:0.75rem 1rem; border:1.5px solid #e2e8f0; border-radius:0.6rem; font-family:var(--font-main); font-size:0.95rem; outline:none; transition:border-color 0.2s; }
.form-input:focus { border-color:var(--primary); }
</style>

<?php include 'includes/footer.php'; ?>
