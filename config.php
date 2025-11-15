<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'Digital Selling Product');
define('DB_USER', 'root');
define('DB_PASS', '');

// Site configuration
define('SITE_NAME', 'Digital Selling Product');
define('SITE_URL', 'http://localhost/Digital%20Selling%20product/');
//define('UPLOAD_PATH', 'uploads/');
define('UPLOAD_PATH', 'admin/uploads/');

define('ALLOWED_FILE_TYPES', ['png', 'jpg', 'jpeg', 'mp4', 'mp3', 'zip', 'pdf', 'doc', 'docx', 'txt']);
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50MB

// Start session
session_start();

// Database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Helper functions
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
