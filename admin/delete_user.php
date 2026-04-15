<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

protectAdminPage();

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Cek apakah admin mencoba menghapus dirinya sendiri
    if ($id == $_SESSION['admin_id']) {
        $_SESSION['error'] = 'Anda tidak dapat menghapus akun sendiri!';
        redirect(BASE_URL . '/admin/users.php');
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success'] = 'Pengguna berhasil dihapus!';
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Gagal menghapus pengguna: ' . $e->getMessage();
    }
}

redirect(BASE_URL . '/admin/users.php');
?>