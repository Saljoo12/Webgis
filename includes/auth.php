<?php
require_once 'config.php';
require_once 'functions.php';

// Cek apakah admin sudah login
function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Proteksi halaman admin
function protectAdminPage() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        redirect(BASE_URL . '/admin/login.php');
    }
}

// Login admin
function loginAdmin($username, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_full_name'] = $admin['full_name'];
        return true;
    }
    
    return false;
}
?>