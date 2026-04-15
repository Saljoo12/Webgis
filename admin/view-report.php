<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

protectAdminPage();

if (!isset($_GET['id'])) {
    header("Location: reports.php");
    exit;
}

$reportId = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM flood_reports WHERE id = ?");
$stmt->execute([$reportId]);
$report = $stmt->fetch();

if (!$report) {
    header("Location: reports.php?error=Laporan+tidak+ditemukan");
    exit;
}

// Count new reports for sidebar
$stmt = $pdo->query("SELECT COUNT(*) as new_reports FROM flood_reports WHERE status = 'pending'");
$new_reports = $stmt->fetch()['new_reports'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <style>
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.35rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-pending { background-color: #f3f4f6; color: #6b7280; }
        .badge-processed { background-color: #dbeafe; color: #1d4ed8; }
        .badge-resolved { background-color: #dcfce7; color: #166534; }
        .badge-low { background-color: #dbeafe; color: #1d4ed8; }
        .badge-medium { background-color: #fef3c7; color: #92400e; }
        .badge-high { background-color: #fee2e2; color: #991b1b; }
        #reportMap { height: 300px; z-index: 0; }
        .photo-container {
            max-height: 400px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .photo-container img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
    </style>
</head>
<body class="bg-gray-50">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="bg-blue-800 text-white w-64 flex-shrink-0">
            <div class="p-4 text-center border-b border-blue-700">
                <h1 class="text-xl font-bold">Flood Monitoring</h1>
                <p class="text-sm text-blue-200">Jakarta Timur</p>
            </div>
            <nav class="p-4">
                <ul class="space-y-2">
                    <li>
                        <a href="index.php" class="block px-4 py-2 rounded-md flex items-center hover:bg-blue-700">
                            <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="flood-areas.php" class="block px-4 py-2 rounded-md flex items-center hover:bg-blue-700">
                            <i class="fas fa-map-marked-alt mr-2"></i> Area Banjir
                        </a>
                    </li>
                    <li>
                        <a href="reports.php" class="block px-4 py-2 rounded-md flex items-center bg-blue-700">
                            <i class="fas fa-flag mr-2"></i> Laporan Banjir
                            <?php if ($new_reports > 0): ?>
                                <span class="ml-auto bg-red-500 text-white text-xs px-2 py-1 rounded-full">
                                    <?= $new_reports ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li>
                        <a href="users.php" class="block px-4 py-2 rounded-md flex items-center hover:bg-blue-700">
                            <i class="fas fa-users mr-2"></i> Pengguna
                        </a>
                    </li>
                    <li>
                        <a href="logout.php" class="block px-4 py-2 rounded-md flex items-center hover:bg-blue-700">
                            <i class="fas fa-sign-out-alt mr-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <!-- Header -->
            <header class="bg-white shadow-sm border-b border-gray-200">
                <div class="px-6 py-4 flex justify-between items-center">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-800">
                            <i class="fas fa-file-alt mr-2 text-blue-600"></i> Detail Laporan Banjir
                        </h1>
                        <a href="reports.php" class="text-sm text-blue-600 hover:text-blue-800 inline-flex items-center mt-1">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali ke daftar laporan
                        </a>
                    </div>
                    <div class="flex items-center space-x-4">
                        <span class="text-gray-600"><?= htmlspecialchars($_SESSION['admin_full_name']) ?></span>
                        <div class="h-8 w-8 rounded-full bg-blue-500 flex items-center justify-center text-white font-medium">
                            <?= strtoupper(substr($_SESSION['admin_username'], 0, 1)) ?>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content -->
            <main class="p-6">
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-6">
                        <!-- Informasi Pelapor -->
                        <div class="space-y-4">
                            <h2 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                <i class="fas fa-user mr-2 text-blue-600"></i> Informasi Pelapor
                            </h2>
                            <div>
                                <p class="text-sm text-gray-500">Nama Lengkap</p>
                                <p class="font-medium"><?= htmlspecialchars($report['user_name']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Email</p>
                                <p class="font-medium"><?= htmlspecialchars($report['user_email']) ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Nomor HP</p>
                                <p class="font-medium"><?= $report['phone'] ? htmlspecialchars($report['phone']) : '-' ?></p>
                            </div>
                        </div>

                        <!-- Detail Laporan -->
                        <div class="space-y-4">
                            <h2 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                <i class="fas fa-info-circle mr-2 text-blue-600"></i> Detail Laporan
                            </h2>
                            <div>
                                <p class="text-sm text-gray-500">Lokasi Banjir</p>
                                <p class="font-medium"><?= htmlspecialchars($report['location']) ?></p>
                                <?php if ($report['latitude'] && $report['longitude']): ?>
                                    <a href="https://maps.google.com/?q=<?= $report['latitude'] ?>,<?= $report['longitude'] ?>" 
                                       target="_blank" class="text-blue-600 text-sm hover:underline inline-flex items-center mt-1">
                                        <i class="fas fa-map-marker-alt mr-1"></i> Lihat di Google Maps
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Tinggi Banjir</p>
                                <span class="badge badge-<?= $report['flood_level'] ?>">
                                    <?= $report['flood_level'] === 'low' ? 'Rendah (10-30 cm)' : 
                                       ($report['flood_level'] === 'medium' ? 'Sedang (30-70 cm)' : 'Tinggi (>70 cm)') ?>
                                </span>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Status</p>
                                <span class="badge badge-<?= $report['status'] ?>">
                                    <?= $report['status'] === 'pending' ? 'Menunggu' : 
                                       ($report['status'] === 'processed' ? 'Diproses' : 'Selesai') ?>
                                </span>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Waktu Laporan</p>
                                <p class="font-medium"><?= date('d M Y H:i', strtotime($report['created_at'])) ?></p>
                            </div>
                        </div>

                        <!-- Deskripsi -->
                        <div class="md:col-span-2">
                            <h2 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                <i class="fas fa-align-left mr-2 text-blue-600"></i> Deskripsi
                            </h2>
                            <div class="bg-gray-50 p-4 rounded-md mt-2">
                                <p class="whitespace-pre-line"><?= htmlspecialchars($report['description']) ?></p>
                            </div>
                        </div>

                        <!-- Foto Kondisi -->
                        <?php if ($report['photo_path']): ?>
                        <div class="md:col-span-2">
                            <h2 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                <i class="fas fa-camera mr-2 text-blue-600"></i> Foto Kondisi
                            </h2>
                            <div class="photo-container border rounded-md overflow-hidden mt-2">
                                <img src="../<?= htmlspecialchars($report['photo_path']) ?>" 
                                     alt="Foto kondisi banjir">
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Peta Lokasi -->
                        <?php if ($report['latitude'] && $report['longitude']): ?>
                        <div class="md:col-span-2">
                            <h2 class="text-lg font-semibold text-gray-800 border-b pb-2">
                                <i class="fas fa-map mr-2 text-blue-600"></i> Peta Lokasi
                            </h2>
                            <div id="reportMap" class="rounded-md border border-gray-300 mt-2"></div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Action Buttons -->
                    <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex justify-between items-center">
                        <div class="text-sm text-gray-500">
                            ID Laporan: <?= $report['id'] ?>
                        </div>
                        <div class="flex space-x-3">
                            <select id="statusSelect" 
                                    class="border rounded-md px-3 py-1 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="pending" <?= $report['status'] === 'pending' ? 'selected' : '' ?>>Menunggu</option>
                                <option value="processed" <?= $report['status'] === 'processed' ? 'selected' : '' ?>>Diproses</option>
                                <option value="resolved" <?= $report['status'] === 'resolved' ? 'selected' : '' ?>>Selesai</option>
                            </select>
                            <button onclick="updateStatus(<?= $report['id'] ?>)" 
                                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-1 rounded-md">
                                Update Status
                            </button>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <?php if ($report['latitude'] && $report['longitude']): ?>
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script>
        // Initialize map
        const map = L.map('reportMap').setView([<?= $report['latitude'] ?>, <?= $report['longitude'] ?>], 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);
        
        // Add marker
        L.marker([<?= $report['latitude'] ?>, <?= $report['longitude'] ?>]).addTo(map)
            .bindPopup("<?= htmlspecialchars(addslashes($report['location'])) ?>")
            .openPopup();
    </script>
    <?php endif; ?>
    
    <script>
        function updateStatus(reportId) {
            const status = document.getElementById('statusSelect').value;
            if (confirm('Anda yakin ingin mengubah status laporan ini?')) {
                window.location.href = `reports.php?update_status=1&id=${reportId}&status=${status}`;
            }
        }
    </script>
</body>
</html>