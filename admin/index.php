<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

protectAdminPage();

// Hitung total area banjir
$stmt = $pdo->query("SELECT COUNT(*) as total FROM flood_areas");
$total_areas = $stmt->fetch()['total'];

// Hitung area banjir aktif
$stmt = $pdo->query("SELECT COUNT(*) as active FROM flood_areas WHERE status = 'active'");
$active_areas = $stmt->fetch()['active'];

// Hitung area banjir level tinggi
$stmt = $pdo->query("SELECT COUNT(*) as high FROM flood_areas WHERE flood_level = 'high'");
$high_areas = $stmt->fetch()['high'];

// Hitung laporan baru (status pending)
$stmt = $pdo->query("SELECT COUNT(*) as new_reports FROM flood_reports WHERE status = 'pending'");
$new_reports = $stmt->fetch()['new_reports'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Flood Monitoring Jakarta Timur</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
</head>
<body class="bg-gray-100">
    <!-- Wrapper -->
    <div class="flex h-screen">
        <!-- Include Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <header class="bg-white shadow-sm px-6 py-4">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-semibold text-gray-800">Admin Dashboard</h2>
                    <div class="flex items-center space-x-4">
                        <!-- Notifikasi Laporan Baru di Header -->
                        <a href="reports.php" class="relative text-gray-600 hover:text-gray-900">
                            <i class="fas fa-flag"></i>
                            <?php if ($new_reports > 0): ?>
                                <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">
                                    <?= $new_reports ?>
                                    <i class="fas fa-exclamation text-xs absolute"></i>
                                </span>
                            <?php endif; ?>
                        </a>
                        <span class="text-gray-600"><?= htmlspecialchars($_SESSION['admin_full_name']) ?></span>
                        <div class="h-8 w-8 rounded-full bg-blue-500 flex items-center justify-center text-white">
                            <?= strtoupper(substr($_SESSION['admin_username'], 0, 1)) ?>
                        </div>
                    </div>
                </div>
            </header>
            
            <main class="p-6">
                <?php flash('login_success'); ?>
                
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <!-- Total Area Banjir -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-gray-500 uppercase text-sm font-medium">Total Area Banjir</h3>
                                <p class="text-3xl font-bold mt-2"><?= $total_areas ?></p>
                            </div>
                            <div class="bg-blue-100 p-3 rounded-full">
                                <i class="fas fa-map-marked-alt text-blue-500 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Area Aktif -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-gray-500 uppercase text-sm font-medium">Area Aktif</h3>
                                <p class="text-3xl font-bold mt-2"><?= $active_areas ?></p>
                            </div>
                            <div class="bg-green-100 p-3 rounded-full">
                                <i class="fas fa-check-circle text-green-500 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Level Tinggi -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-gray-500 uppercase text-sm font-medium">Level Tinggi</h3>
                                <p class="text-3xl font-bold mt-2"><?= $high_areas ?></p>
                            </div>
                            <div class="bg-red-100 p-3 rounded-full">
                                <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Peta -->
                <div class="bg-white rounded-lg shadow p-6 mb-8">
                    <h3 class="text-lg font-semibold mb-4">Peta Area Banjir</h3>
                    <div id="adminMap" class="h-96 rounded-md border border-gray-200"></div>
                </div>
                
                <!-- Laporan Baru -->
                <div class="bg-white rounded-lg shadow p-6 mb-8">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-gray-500 uppercase text-sm font-medium">Laporan Baru</h3>
                            <p class="text-3xl font-bold mt-2"><?= $new_reports ?></p>
                            <a href="reports.php" class="text-blue-600 text-sm hover:underline mt-1 inline-block">Lihat Semua</a>
                        </div>
                        <div class="bg-purple-100 p-3 rounded-full">
                            <?php if ($new_reports > 0): ?>
                                <i class="fas fa-exclamation-circle text-purple-500 text-xl"></i>
                            <?php else: ?>
                                <i class="fas fa-flag text-purple-500 text-xl"></i>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Area Banjir Terbaru -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold mb-4">Area Banjir Terbaru</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Area</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Level</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dilaporkan</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php
                                $stmt = $pdo->query("SELECT * FROM flood_areas ORDER BY reported_at DESC LIMIT 5");
                                while ($row = $stmt->fetch()):
                                    $level_color = [
                                        'low' => 'bg-blue-100 text-blue-800',
                                        'medium' => 'bg-yellow-100 text-yellow-800',
                                        'high' => 'bg-red-100 text-red-800'
                                    ];
                                    $status_color = $row['status'] == 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800';
                                ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($row['area_name']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $level_color[$row['flood_level']] ?>">
                                            <?= ucfirst($row['flood_level']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $status_color ?>">
                                            <?= ucfirst($row['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= date('d M Y', strtotime($row['reported_at'])) ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    
    <script>
        // Inisialisasi peta
        document.addEventListener('DOMContentLoaded', function() {
            const map = L.map('adminMap').setView([-6.225, 106.9], 12);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            
            // Tambahkan marker untuk area banjir
            fetch('../api/flood-areas.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    data.forEach(area => {
                        const marker = L.marker([area.latitude, area.longitude]).addTo(map);
                        
                        let levelColor;
                        if (area.flood_level === 'high') levelColor = 'red';
                        else if (area.flood_level === 'medium') levelColor = 'orange';
                        else levelColor = 'blue';
                        
                        marker.setIcon(
                            L.divIcon({
                                className: 'flood-marker',
                                html: `<div class="marker-pin ${levelColor}"></div>`,
                                iconSize: [30, 42],
                                iconAnchor: [15, 42]
                            })
                        );
                        
                        marker.bindPopup(`
                            <div class="p-2">
                                <strong class="text-lg">${area.area_name}</strong><br>
                                <span class="text-sm">Level: ${area.flood_level}</span><br>
                                <span class="text-sm">Status: ${area.status}</span><br>
                                <a href="flood-areas.php?edit=${area.id}" class="text-blue-500 hover:underline">Edit</a>
                            </div>
                        `);
                    });
                })
                .catch(error => {
                    console.error('Error loading flood areas:', error);
                });
        });
    </script>
    
    <style>
        .marker-pin {
            width: 30px;
            height: 30px;
            border-radius: 50% 50% 50% 0;
            background: #c30b82;
            position: absolute;
            transform: rotate(-45deg);
            left: 50%;
            top: 50%;
            margin: -15px 0 0 -15px;
        }
        
        .marker-pin.red { background: #e74c3c; }
        .marker-pin.orange { background: #f39c12; }
        .marker-pin.blue { background: #3498db; }
        
        .leaflet-popup-content {
            margin: 8px 12px;
        }
    </style>
</body>
</html>