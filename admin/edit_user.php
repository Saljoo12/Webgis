<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

protectAdminPage();

// Hitung laporan baru untuk sidebar
$stmt = $pdo->query("SELECT COUNT(*) as new_reports FROM flood_reports WHERE status = 'pending'");
$new_reports = $stmt->fetch()['new_reports'];

// Ambil data pengguna yang akan diedit
$user = null;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $_SESSION['error'] = 'Pengguna tidak ditemukan!';
        redirect(BASE_URL . '/admin/users.php');
    }
}

// Proses form edit pengguna
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int)$_POST['id'];
    $username = sanitize($_POST['username']);
    $full_name = sanitize($_POST['full_name']);
    $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;
    
    try {
        if ($password) {
            $stmt = $pdo->prepare("UPDATE admins SET username = ?, full_name = ?, password = ? WHERE id = ?");
            $stmt->execute([$username, $full_name, $password, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE admins SET username = ?, full_name = ? WHERE id = ?");
            $stmt->execute([$username, $full_name, $id]);
        }
        
        $_SESSION['success'] = 'Data pengguna berhasil diperbarui!';
        redirect(BASE_URL . '/admin/users.php');
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Gagal memperbarui pengguna: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pengguna - Flood Monitoring</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="flex-1 overflow-y-auto">
            <header class="bg-white shadow-sm px-6 py-4">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-semibold text-gray-800">Edit Pengguna Admin</h2>
                    <div class="flex items-center space-x-4">
                        <span class="text-gray-600"><?= htmlspecialchars($_SESSION['admin_full_name'] ?? 'Admin'); ?></span>
                        <div class="h-8 w-8 rounded-full bg-blue-500 flex items-center justify-center text-white">
                            <?= strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1)); ?>
                        </div>
                    </div>
                </div>
            </header>
            
            <main class="p-6">
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded">
                        <?= htmlspecialchars($_SESSION['error']); ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <form action="" method="POST">
                        <input type="hidden" name="id" value="<?= $user['id'] ?>">
                        
                        <div class="grid grid-cols-1 gap-6">
                            <div>
                                <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username*</label>
                                <input type="text" id="username" name="username" required 
                                       value="<?= htmlspecialchars($user['username']) ?>"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="full_name" class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap*</label>
                                <input type="text" id="full_name" name="full_name" required 
                                       value="<?= htmlspecialchars($user['full_name']) ?>"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password (Kosongkan jika tidak ingin mengubah)</label>
                                <input type="password" id="password" name="password" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        
                        <div class="mt-6">
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                <i class="fas fa-save mr-2"></i> Simpan Perubahan
                            </button>
                            <a href="users.php" class="ml-2 px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                                Batal
                            </a>
                        </div>
                    </form>
                </div>
            </main>
        </div>
    </div>
</body>
</html>