<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Change Password';
$breadcrumbs = [['label'=>'Admin','url'=>'dashboard.php'],['label'=>'Change Password']];

$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();

    if (!password_verify($current, $admin['password'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        $pdo->prepare("UPDATE admins SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
        $success = 'Password changed successfully!';
    }
}
?>
<?php include __DIR__ . '/admin-header.php'; ?>

<div style="max-width:480px; margin:0 auto;">
    <?php if ($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= sanitize($success) ?></div><?php endif; ?>

    <div class="form-card">
        <div class="form-card-header"><i class="fas fa-key"></i><h3>Change Password</h3></div>
        <div class="form-body">
            <form method="POST">
                <div class="form-group" style="margin-bottom:18px;">
                    <label class="form-label">Current Password <span class="req">*</span></label>
                    <input type="password" name="current_password" class="form-input" placeholder="Enter current password" required>
                </div>
                <div class="form-group" style="margin-bottom:18px;">
                    <label class="form-label">New Password <span class="req">*</span></label>
                    <input type="password" name="new_password" class="form-input" placeholder="Minimum 6 characters" required>
                </div>
                <div class="form-group" style="margin-bottom:28px;">
                    <label class="form-label">Confirm New Password <span class="req">*</span></label>
                    <input type="password" name="confirm_password" class="form-input" placeholder="Repeat new password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    <i class="fas fa-save"></i> Update Password
                </button>
            </form>
        </div>
    </div>

    <div style="text-align:center; margin-top:16px;">
        <a href="dashboard.php" class="btn btn-ghost btn-sm"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>
</div>

<?php include __DIR__ . '/admin-footer.php'; ?>
