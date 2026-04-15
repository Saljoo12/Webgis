<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

protectAdminPage();

// Inisialisasi variabel
$new_reports = 0;

// Hitung laporan baru
$stmt = $pdo->query("SELECT COUNT(*) as new_reports FROM flood_reports WHERE status = 'pending'");
if ($stmt) {
    $result = $stmt->fetch();
    $new_reports = $result['new_reports'] ?? 0;
}

// Export to Excel
if (isset($_GET['export_excel'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="daftar_area_banjir_'.date('Y-m-d').'.xls"');
    
    $stmt = $pdo->query("SELECT 
        fa.area_name, 
        fa.flood_level, 
        fa.water_height, 
        fa.status, 
        fa.rt, 
        fa.rw, 
        fa.affected_people, 
        fa.affected_families,
        d.name as district_name,
        v.name as village_name,
        fa.reported_at
    FROM flood_areas fa
    LEFT JOIN districts d ON fa.district_id = d.id
    LEFT JOIN villages v ON fa.village_id = v.id
    ORDER BY fa.reported_at DESC");
    $areas = $stmt->fetchAll();
    
    echo "<table border='1'>";
    echo "<tr>
            <th>Nama Area</th>
            <th>Level Banjir</th>
            <th>Ketinggian Air (cm)</th>
            <th>Status</th>
            <th>RT/RW</th>
            <th>Terdampak (Jiwa)</th>
            <th>Terdampak (KK)</th>
            <th>Kecamatan</th>
            <th>Kelurahan</th>
            <th>Tanggal Dilaporkan</th>
          </tr>";
    
    foreach ($areas as $area) {
        echo "<tr>";
        echo "<td>".htmlspecialchars($area['area_name'])."</td>";
        echo "<td>".ucfirst($area['flood_level'])."</td>";
        echo "<td>".$area['water_height']."</td>";
        echo "<td>".ucfirst($area['status'])."</td>";
        echo "<td>".($area['rt'] ? $area['rt'] : '-')."/".($area['rw'] ? $area['rw'] : '-')."</td>";
        echo "<td>".$area['affected_people']."</td>";
        echo "<td>".$area['affected_families']."</td>";
        echo "<td>".($area['district_name'] ? htmlspecialchars($area['district_name']) : '-')."</td>";
        echo "<td>".($area['village_name'] ? htmlspecialchars($area['village_name']) : '-')."</td>";
        echo "<td>".date('d/m/Y H:i', strtotime($area['reported_at']))."</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    exit();
}

// Tambah/Edit area banjir
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $area_name = isset($_POST['area_name']) ? sanitize($_POST['area_name']) : '';
    $description = isset($_POST['description']) ? sanitize($_POST['description']) : '';
    $location = isset($_POST['location']) ? sanitize($_POST['location']) : '';
    $latitude = isset($_POST['latitude']) ? (float)$_POST['latitude'] : 0;
    $longitude = isset($_POST['longitude']) ? (float)$_POST['longitude'] : 0;
    $water_height = isset($_POST['water_height']) ? (float)$_POST['water_height'] : 0;
    $status = isset($_POST['status']) ? sanitize($_POST['status']) : 'active';
    $rt = isset($_POST['rt']) ? sanitize($_POST['rt']) : '';
    $rw = isset($_POST['rw']) ? sanitize($_POST['rw']) : '';
    $affected_people = isset($_POST['affected_people']) ? (int)$_POST['affected_people'] : 0;
    $affected_families = isset($_POST['affected_families']) ? (int)$_POST['affected_families'] : 0;
    $district_id = isset($_POST['district_id']) ? (int)$_POST['district_id'] : null;
    $village_id = isset($_POST['village_id']) ? (int)$_POST['village_id'] : null;
    
    // Determine flood level based on water height
    $flood_level = 'low';
    if ($water_height > 70) {
        $flood_level = 'high';
    } elseif ($water_height > 30) {
        $flood_level = 'medium';
    }

    try {
        if ($id > 0) {
            // Update existing record
            $stmt = $pdo->prepare("UPDATE flood_areas SET 
                area_name = ?, description = ?, location = ?, latitude = ?, longitude = ?, 
                flood_level = ?, status = ?, rt = ?, rw = ?, 
                water_height = ?, affected_people = ?, affected_families = ?,
                district_id = ?, village_id = ? 
                WHERE id = ?");
            $stmt->execute([
                $area_name, $description, $location, $latitude, $longitude, 
                $flood_level, $status, $rt, $rw,
                $water_height, $affected_people, $affected_families,
                $district_id, $village_id,
                $id
            ]);
            $_SESSION['success'] = 'Area banjir berhasil diperbarui!';
        } else {
            // Insert new record
            $stmt = $pdo->prepare("INSERT INTO flood_areas 
                (area_name, description, location, latitude, longitude, flood_level, 
                status, rt, rw, water_height, affected_people, affected_families,
                district_id, village_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $area_name, $description, $location, $latitude, $longitude, 
                $flood_level, $status, $rt, $rw,
                $water_height, $affected_people, $affected_families,
                $district_id, $village_id
            ]);
            $_SESSION['success'] = 'Area banjir baru berhasil ditambahkan!';
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Terjadi kesalahan: ' . $e->getMessage();
    }
    
    redirect(BASE_URL . '/admin/flood-areas.php');
}

// Hapus area banjir
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM flood_areas WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = 'Area banjir berhasil dihapus!';
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Gagal menghapus: ' . $e->getMessage();
    }
    redirect(BASE_URL . '/admin/flood-areas.php');
}

// Ambil data untuk edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    try {
        $stmt = $pdo->prepare("SELECT * FROM flood_areas WHERE id = ?");
        $stmt->execute([$id]);
        $edit_data = $stmt->fetch();
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Gagal mengambil data: ' . $e->getMessage();
    }
}

// Ambil semua area banjir dengan data kecamatan dan kelurahan
$flood_areas = [];
try {
    $stmt = $pdo->query("SELECT fa.*, d.name as district_name, v.name as village_name 
                         FROM flood_areas fa
                         LEFT JOIN districts d ON fa.district_id = d.id
                         LEFT JOIN villages v ON fa.village_id = v.id
                         ORDER BY fa.reported_at DESC");
    $flood_areas = $stmt->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error'] = 'Gagal mengambil data area: ' . $e->getMessage();
}

// Ambil data kecamatan dan kelurahan untuk form
$districts = $pdo->query("SELECT * FROM districts ORDER BY name")->fetchAll();
$villages = $pdo->query("SELECT * FROM villages ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Area Banjir - Flood Monitoring</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <!-- Tambahkan library untuk autocomplete -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
    <!-- Library untuk PDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        #locationMap { 
            height: 400px; 
            border-radius: 0.375rem; 
            border: 1px solid #e5e7eb; 
            margin-bottom: 1rem;
        }
        .geocoder-control-input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-shadow: none;
        }
        .location-info {
            background-color: #f8fafc;
            padding: 0.5rem;
            border-radius: 0.375rem;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .table-header { background-color: #f8fafc !important; }
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <?php include 'includes/sidebar.php'; ?>
        
        <div class="flex-1 overflow-y-auto">
            <header class="bg-white shadow-sm px-6 py-4">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-semibold text-gray-800">Kelola Area Banjir</h2>
                    <div class="flex items-center space-x-4">
                        <span class="text-gray-600"><?= htmlspecialchars($_SESSION['admin_full_name'] ?? ''); ?></span>
                        <div class="h-8 w-8 rounded-full bg-blue-500 flex items-center justify-center text-white">
                            <?= strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1)); ?>
                        </div>
                    </div>
                </div>
            </header>
            
            <main class="p-6">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded">
                        <?= htmlspecialchars($_SESSION['success']); ?>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded">
                        <?= htmlspecialchars($_SESSION['error']); ?>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
                <div class="bg-white rounded-lg shadow p-6 mb-8">
                    <h3 class="text-lg font-semibold mb-4"><?= $edit_data ? 'Edit' : 'Tambah'; ?> Area Banjir</h3>
                    
                    <form action="" method="POST">
                        <input type="hidden" name="id" value="<?= $edit_data['id'] ?? ''; ?>">
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="md:col-span-3">
                                <label for="area_name" class="block text-sm font-medium text-gray-700 mb-1">Alamat*</label>
                                <input type="text" id="area_name" name="area_name" required 
                                       value="<?= htmlspecialchars($edit_data['area_name'] ?? ''); ?>"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                       placeholder="Alamat lokasi banjir">
                            </div>
                            
                            <div>
                                <label for="water_height" class="block text-sm font-medium text-gray-700 mb-1">Ketinggian Air (cm)*</label>
                                <input type="number" id="water_height" name="water_height" required 
                                       value="<?= $edit_data['water_height'] ?? '' ?>" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                       placeholder="Masukkan ketinggian air dalam cm">
                                <p class="text-xs text-gray-500 mt-1">Tinggi banjir akan ditentukan otomatis</p>
                            </div>
                            
                            <div>
                                <label for="rt" class="block text-sm font-medium text-gray-700 mb-1">Terdampak (RT)</label>
                                <input type="text" id="rt" name="rt" value="<?= $edit_data['rt'] ?? '' ?>" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="rw" class="block text-sm font-medium text-gray-700 mb-1">Terdampak (RW)</label>
                                <input type="text" id="rw" name="rw" value="<?= $edit_data['rw'] ?? '' ?>" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="affected_people" class="block text-sm font-medium text-gray-700 mb-1">Terdampak (Jiwa)</label>
                                <input type="number" id="affected_people" name="affected_people" value="<?= $edit_data['affected_people'] ?? '' ?>" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="affected_families" class="block text-sm font-medium text-gray-700 mb-1">Terdampak (Kartu Keluarga)</label>
                                <input type="number" id="affected_families" name="affected_families" value="<?= $edit_data['affected_families'] ?? '' ?>" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label for="district_id" class="block text-sm font-medium text-gray-700 mb-1">Kecamatan</label>
                                <select id="district_id" name="district_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Pilih Kecamatan</option>
                                    <?php foreach ($districts as $district): ?>
                                        <option value="<?= $district['id'] ?>" <?= isset($edit_data['district_id']) && $edit_data['district_id'] == $district['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($district['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label for="village_id" class="block text-sm font-medium text-gray-700 mb-1">Kelurahan</label>
                                <select id="village_id" name="village_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Pilih Kelurahan</option>
                                    <?php foreach ($villages as $village): ?>
                                        <option value="<?= $village['id'] ?>" 
                                                data-district="<?= $village['district_id'] ?>"
                                                <?= isset($edit_data['village_id']) && $edit_data['village_id'] == $village['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($village['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status*</label>
                                <select id="status" name="status" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="active" <?= ($edit_data['status'] ?? 'active') == 'active' ? 'selected' : ''; ?>>Aktif</option>
                                    <option value="inactive" <?= ($edit_data['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Tidak Aktif</option>
                                </select>
                            </div>
                            
                            <div class="md:col-span-3">
                                <label for="location" class="block text-sm font-medium text-gray-700 mb-1">Lokasi Banjir*</label>
                                <input type="text" id="location" name="location" required 
                                       value="<?= htmlspecialchars($edit_data['location'] ?? ''); ?>"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 mb-2"
                                       placeholder="Cari alamat (contoh: Jalan, Kecamatan, Kelurahan)">
                                <input type="hidden" id="latitude" name="latitude" value="<?= $edit_data['latitude'] ?? '-6.225'; ?>">
                                <input type="hidden" id="longitude" name="longitude" value="<?= $edit_data['longitude'] ?? '106.9'; ?>">
                                <div id="locationMap"></div>
                                <div class="location-info">
                                    <p>Koordinat: <span id="coordInfo"><?= $edit_data['latitude'] ?? '-' ?>, <?= $edit_data['longitude'] ?? '-' ?></span></p>
                                    <p>Ketik alamat atau klik peta untuk memilih lokasi</p>
                                </div>
                            </div>
                            
                            <div class="md:col-span-3">
                                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                                <textarea id="description" name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"><?= htmlspecialchars($edit_data['description'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="mt-6">
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                <i class="fas fa-save mr-2"></i> Simpan
                            </button>
                            <?php if ($edit_data): ?>
                                <a href="flood-areas.php" class="ml-2 px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                                    Batal
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold">Daftar Area Banjir</h3>
                        <div class="flex space-x-3 no-print">
                            <a href="?export_excel=1" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md inline-flex items-center">
                                <i class="fas fa-file-excel mr-2"></i> Export Excel
                            </a>
                            <button onclick="generatePDF()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-md inline-flex items-center">
                                <i class="fas fa-file-pdf mr-2"></i> Export PDF
                            </button>
                        </div>
                    </div>
                    
                    <?php if (empty($flood_areas)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-map-marked-alt text-4xl mb-2 text-gray-300"></i>
                            <p>Belum ada data area banjir</p>
                        </div>
                    <?php else: ?>
                        <div id="pdfContent">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Area</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Level</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ketinggian Air</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lokasi</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">RT/RW</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Terdampak</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php foreach ($flood_areas as $area): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?= htmlspecialchars($area['area_name']) ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php
                                                $level_color = [
                                                    'low' => 'bg-blue-100 text-blue-800',
                                                    'medium' => 'bg-yellow-100 text-yellow-800', 
                                                    'high' => 'bg-red-100 text-red-800'
                                                ];
                                                $level = $area['flood_level'] ?? '';
                                                ?>
                                                <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $level_color[$level] ?? ''; ?>">
                                                    <?= ucfirst($level); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?= $area['water_height'] ?? '0' ?> cm
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php
                                                $status_color = ($area['status'] ?? '') == 'active' 
                                                    ? 'bg-green-100 text-green-800' 
                                                    : 'bg-gray-100 text-gray-800';
                                                ?>
                                                <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $status_color; ?>">
                                                    <?= ucfirst($area['status'] ?? ''); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-500">
                                                <?= htmlspecialchars($area['village_name'] ?? '') ?><?= $area['district_name'] ? ', ' . htmlspecialchars($area['district_name']) : '' ?>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-500">
                                                <?= $area['rt'] ?? '-' ?>/<?= $area['rw'] ?? '-' ?>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-500">
                                                <?= $area['affected_people'] ?? '-' ?> jiwa (<?= $area['affected_families'] ?? '-' ?> KK)
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium no-print">
                                                <a href="flood-areas.php?edit=<?= $area['id'] ?? ''; ?>" class="text-blue-600 hover:text-blue-900 mr-3">Edit</a>
                                                <a href="flood-areas.php?delete=<?= $area['id'] ?? ''; ?>" class="text-red-600 hover:text-red-900" onclick="return confirm('Hapus area ini?')">Hapus</a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <!-- Tambahkan library untuk geocoding -->
    <script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
    <script>
        // Load jsPDF library
        window.jsPDF = window.jspdf.jsPDF;

        function generatePDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF('p', 'pt', 'a4');
            const pdfContent = document.getElementById('pdfContent');
            
            // Add title
            doc.setFontSize(18);
            doc.text('DAFTAR AREA BANJIR JAKARTA TIMUR', 40, 40);
            
            // Add date
            doc.setFontSize(12);
            doc.text(`Tanggal: ${new Date().toLocaleDateString()}`, 40, 60);
            
            // Generate table from HTML
            html2canvas(pdfContent, {
                scale: 2,
                logging: false,
                useCORS: true,
                windowHeight: pdfContent.scrollHeight
            }).then(canvas => {
                const imgData = canvas.toDataURL('image/png');
                const imgWidth = doc.internal.pageSize.getWidth() - 40;
                const imgHeight = (canvas.height * imgWidth) / canvas.width;
                
                doc.addImage(imgData, 'PNG', 20, 80, imgWidth, imgHeight);
                doc.save(`daftar_area_banjir_${new Date().toISOString().slice(0,10)}.pdf`);
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Inisialisasi peta
            const map = L.map('locationMap').setView([-6.225, 106.9], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            // Tambahkan geocoder control
            const geocoder = L.Control.geocoder({
                defaultMarkGeocode: false,
                placeholder: 'Cari alamat...',
                errorMessage: 'Alamat tidak ditemukan',
                showResultIcons: true,
                collapsed: false,
                position: 'topright'
            }).addTo(map);

            // Inisialisasi marker
            let marker;
            <?php if (isset($edit_data) && $edit_data): ?>
                marker = L.marker([<?= $edit_data['latitude'] ?? -6.225; ?>, <?= $edit_data['longitude'] ?? 106.9; ?>], {
                    draggable: true
                }).addTo(map);
                map.setView([<?= $edit_data['latitude'] ?? -6.225; ?>, <?= $edit_data['longitude'] ?? 106.9; ?>], 15);
                document.getElementById('coordInfo').textContent = 
                    <?= $edit_data['latitude'] ?? -6.225; ?> + ', ' + <?= $edit_data['longitude'] ?? 106.9; ?>;
            <?php else: ?>
                marker = L.marker([-6.225, 106.9], { draggable: true }).addTo(map);
            <?php endif; ?>

            // Fungsi untuk mengupdate lokasi
            function updateLocation(lat, lng, address = null) {
                document.getElementById('latitude').value = lat;
                document.getElementById('longitude').value = lng;
                document.getElementById('coordInfo').textContent = lat + ', ' + lng;
                
                if (address) {
                    document.getElementById('location').value = address;
                } else {
                    // Jika tidak ada alamat yang diberikan, lakukan reverse geocoding
                    getAddressFromLatLng(lat, lng);
                }
            }

            // Fungsi untuk mendapatkan alamat dari koordinat
            function getAddressFromLatLng(lat, lng) {
                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.display_name) {
                            document.getElementById('location').value = data.display_name;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                    });
            }

            // Event ketika hasil pencarian ditemukan
            geocoder.on('markgeocode', function(e) {
                const { center, name } = e.geocode;
                const { lat, lng } = center;
                
                // Pindahkan marker ke lokasi yang ditemukan
                if (marker) {
                    map.removeLayer(marker);
                }
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                map.setView([lat, lng], 15);
                
                // Update form
                updateLocation(lat, lng, name);
            });

            // Event klik pada peta
            map.on('click', function(e) {
                const { lat, lng } = e.latlng;
                
                // Pindahkan marker ke lokasi yang diklik
                if (marker) {
                    map.removeLayer(marker);
                }
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                
                // Update form
                updateLocation(lat, lng);
            });

            // Event ketika marker digeser
            if (marker) {
                marker.on('dragend', function(e) {
                    const { lat, lng } = e.target.getLatLng();
                    updateLocation(lat, lng);
                });
            }

            // Event untuk input alamat manual
            document.getElementById('location').addEventListener('change', function() {
                const address = this.value;
                if (address.trim() === '') return;
                
                // Lakukan geocoding untuk alamat yang dimasukkan
                fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}&limit=1`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.length > 0) {
                            const lat = parseFloat(data[0].lat);
                            const lng = parseFloat(data[0].lon);
                            
                            // Pindahkan marker ke lokasi yang ditemukan
                            if (marker) {
                                map.removeLayer(marker);
                            }
                            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                            map.setView([lat, lng], 15);
                            
                            // Update form
                            updateLocation(lat, lng, data[0].display_name);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                    });
            });

            // Fungsi untuk mengupdate dropdown kelurahan berdasarkan kecamatan yang dipilih
            function updateVillageDropdown(selectedDistrictId) {
                const villageSelect = document.getElementById('village_id');
                const allVillageOptions = Array.from(villageSelect.querySelectorAll('option[data-district]'));
                
                // Reset dropdown kelurahan kecuali yang sudah dipilih
                const currentValue = villageSelect.value;
                villageSelect.innerHTML = '<option value="">Pilih Kelurahan</option>';
                
                // Tampilkan semua kelurahan jika tidak ada kecamatan dipilih
                if (!selectedDistrictId) {
                    allVillageOptions.forEach(option => {
                        villageSelect.appendChild(option.cloneNode(true));
                    });
                } else {
                    // Filter kelurahan berdasarkan kecamatan yang dipilih
                    allVillageOptions.forEach(option => {
                        if (option.getAttribute('data-district') == selectedDistrictId) {
                            villageSelect.appendChild(option.cloneNode(true));
                        }
                    });
                }
                
                // Kembalikan nilai yang dipilih sebelumnya jika masih valid
                if (currentValue && villageSelect.querySelector(`option[value="${currentValue}"]`)) {
                    villageSelect.value = currentValue;
                }
            }

            // Event listener untuk perubahan kecamatan
            document.getElementById('district_id').addEventListener('change', function() {
                const selectedDistrictId = this.value;
                updateVillageDropdown(selectedDistrictId);
            });

            // Inisialisasi dropdown kelurahan berdasarkan data edit
            <?php if (isset($edit_data) && $edit_data): ?>
                const editDistrictId = <?= $edit_data['district_id'] ?? 'null' ?>;
                if (editDistrictId) {
                    document.getElementById('district_id').value = editDistrictId;
                    updateVillageDropdown(editDistrictId);
                }
            <?php endif; ?>
        });
    </script>
</body>
</html>