<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

protectAdminPage();

// Inisialisasi variabel untuk menghindari undefined variable
$new_reports = 0;

// Hitung laporan baru untuk sidebar
$stmt = $pdo->query("SELECT COUNT(*) as new_reports FROM flood_reports WHERE status = 'pending'");
if ($stmt) {
    $result = $stmt->fetch();
    $new_reports = $result['new_reports'] ?? 0;
}

// Handle delete action
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Prevent self-deletion
    if ($id == $_SESSION['admin_id']) {
        $_SESSION['error'] = 'Anda tidak dapat menghapus akun sendiri!';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = 'Pengguna berhasil dihapus!';
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Gagal menghapus pengguna: ' . $e->getMessage();
        }
    }
    header("Location: users.php");
    exit;
}

// Ambil data pengguna
$users = [];
try {
    $stmt = $pdo->query("SELECT * FROM admins ORDER BY created_at DESC");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error'] = 'Gagal mengambil data pengguna: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - Flood Monitoring</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="flex-1 overflow-y-auto">
            <header class="bg-white shadow-sm px-6 py-4">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-semibold text-gray-800">Manajemen Pengguna</h2>
                    <div class="flex items-center space-x-4">
                        <span class="text-gray-600"><?= htmlspecialchars($_SESSION['admin_full_name'] ?? 'Admin'); ?></span>
                        <div class="h-8 w-8 rounded-full bg-blue-500 flex items-center justify-center text-white">
                            <?= strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1)); ?>
                        </div>
                    </div>
                </div>
            </header>
            
            <main class="p-6">
                <?php 
                // Tampilkan pesan sukses/error jika ada
                if (isset($_SESSION['success'])) {
                    echo '<div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded">';
                    echo '<i class="fas fa-check-circle mr-2"></i>' . htmlspecialchars($_SESSION['success']);
                    echo '</div>';
                    unset($_SESSION['success']);
                }
                
                if (isset($_SESSION['error'])) {
                    echo '<div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded">';
                    echo '<i class="fas fa-exclamation-circle mr-2"></i>' . htmlspecialchars($_SESSION['error']);
                    echo '</div>';
                    unset($_SESSION['error']);
                }
                ?>
                
                <div class="mb-6 flex justify-between items-center">
                    <h3 class="text-lg font-semibold">Daftar Pengguna Admin</h3>
                    <a href="add_user.php" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                        <i class="fas fa-plus mr-2"></i> Tambah Pengguna
                    </a>
                </div>
                
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <?php if (empty($users)): ?>
                        <div class="p-8 text-center text-gray-500">
                            <i class="fas fa-users text-4xl mb-4 text-gray-300"></i>
                            <p class="text-lg">Belum ada data pengguna</p>
                        </div>
                    <?php else: ?>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Username</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Lengkap</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal Dibuat</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="h-8 w-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-800 mr-3">
                                                <?= strtoupper(substr($user['username'] ?? '', 0, 1)); ?>
                                            </div>
                                            <?= htmlspecialchars($user['username'] ?? ''); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?= htmlspecialchars($user['full_name'] ?? ''); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= isset($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : ''; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="edit_user.php?id=<?= $user['id'] ?? ''; ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                                            <i class="fas fa-edit mr-1"></i> Edit
                                        </a>
                                        <a href="users.php?delete=<?= $user['id'] ?? ''; ?>" class="text-red-600 hover:text-red-900" 
                                           onclick="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?')">
                                           <i class="fas fa-trash-alt mr-1"></i> Hapus
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
</body>
</html>