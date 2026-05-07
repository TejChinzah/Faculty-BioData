<?php
require_once __DIR__ . '/../includes/config.php';

if (isAdminLoggedIn()) { header('Location: ' . BASE_URL . '/admin/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_email'] = $admin['email'];
            header('Location: ' . BASE_URL . '/admin/dashboard.php');
            exit;
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    } else {
        $error = 'Please enter both email and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | MZU Faculty Information System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <div class="login-icon"><i class="fas fa-microchip"></i></div>
            <div class="login-title">Admin Portal</div>
            <div class="login-subtitle">MZU Faculty Information System</div>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-error" data-auto-dismiss>
            <i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" data-validate>
            <div class="form-group" style="margin-bottom: 18px;">
                <label class="form-label">Email Address <span class="req">*</span></label>
                <div style="position: relative;">
                    <i class="fas fa-envelope" style="position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:14px;"></i>
                    <input type="email" name="email" class="form-input" style="padding-left:42px;"
                           placeholder="admin@thoikhrus.com" value="<?= sanitize($_POST['email'] ?? '') ?>" required>
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 28px;">
                <label class="form-label">Password <span class="req">*</span></label>
                <div style="position: relative;">
                    <i class="fas fa-lock" style="position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--text-muted); font-size:14px;"></i>
                    <input type="password" name="password" id="passwordField" class="form-input" style="padding-left:42px; padding-right:42px;"
                           placeholder="Enter your password" required>
                    <button type="button" onclick="togglePwd()" style="position:absolute; right:14px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:14px;" id="togglePwdBtn">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">
                <i class="fas fa-sign-in-alt"></i> Sign In to Admin Panel
            </button>
        </form>

        <div style="text-align:center; margin-top:24px;">
            <a href="<?= BASE_URL ?>/index.php" style="color:var(--text-muted); font-size:13px;">
                <i class="fas fa-arrow-left"></i> Back to Public Site
            </a>
        </div>

        <div style="background:var(--bg-card2); border:1px solid var(--border); border-radius:8px; padding:14px; margin-top:24px; font-size:12px; color:var(--text-muted);">
            <i class="fas fa-info-circle" style="color:var(--green-dark);"></i>
            <strong style="color:var(--text-secondary);">Designed & Developed By ShitHappen.co.ltd</strong>
        </div>
    </div>
</div>

<script>
function togglePwd() {
    const f = document.getElementById('passwordField');
    const btn = document.getElementById('togglePwdBtn');
    if (f.type === 'password') {
        f.type = 'text';
        btn.innerHTML = '<i class="fas fa-eye-slash"></i>';
    } else {
        f.type = 'password';
        btn.innerHTML = '<i class="fas fa-eye"></i>';
    }
}
// Alert auto dismiss
document.querySelectorAll('.alert[data-auto-dismiss]').forEach(a => {
    setTimeout(() => { a.style.opacity='0'; setTimeout(()=>a.remove(),300); }, 4000);
});
</script>
</body>
</html>
