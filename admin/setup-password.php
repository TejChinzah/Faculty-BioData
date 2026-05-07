<?php
/**
 * URL: http://localhost/mzu_faculty/admin/setup-password.php
 */
require_once __DIR__ . '/../includes/config.php';

$newHash = password_hash('password', PASSWORD_BCRYPT);
$stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE email = 'admin@thoikhrus.com'");
$stmt->execute([$newHash]);

if ($stmt->rowCount() > 0) {
    echo '<div style="font-family:monospace; padding:30px; background:#060d0b; color:#00c853;">';
    echo '<h2>✅ Password set successfully!</h2>';
    echo '<p>Admin email: admin@thoikhrus.com</p>';
    echo '<p>Admin password: password</p>';
    echo '<p style="color:#f44336; margin-top:20px;">⚠️ DELETE THIS FILE NOW: admin/setup-password.php</p>';
    echo '<a href="login.php" style="color:#00c853;">→ Go to Admin Login</a>';
    echo '</div>';
} else {
    echo '<p style="color:red;">No rows updated. Check that admin@thoikhrus.com exists in the admins table.</p>';
}
?>
