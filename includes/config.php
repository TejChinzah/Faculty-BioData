<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Change to your MySQL username
define('DB_PASS', '');            // Change to your MySQL password
define('DB_NAME', 'mzu_faculty_db');

define('SITE_NAME', 'MZU Faculty Information System');
define('SITE_SHORT', 'MZU FIS');
define('INSTITUTE_NAME', 'Mizoram University');
define('BASE_URL', 'http://localhost/mzu_faculty'); // Change to your URL
define('UPLOAD_PATH', __DIR__ . '/../uploads/photos/');
define('UPLOAD_URL', BASE_URL . '/uploads/photos/');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
}

session_start();

function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function uploadPhoto($file, $faculty_id) {
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($file['type'], $allowed)) return false;
    if ($file['size'] > 2 * 1024 * 1024) return false;
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'faculty_' . $faculty_id . '_' . time() . '.' . $ext;
    $dest = UPLOAD_PATH . $filename;
    
    if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
    if (move_uploaded_file($file['tmp_name'], $dest)) return $filename;
    return false;
}
?>
