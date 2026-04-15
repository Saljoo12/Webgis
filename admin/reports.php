<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

protectAdminPage();

// Export to Excel
if (isset($_GET['export_excel'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="laporan_banjir_'.date('Y-m-d').'.xls"');
    
    $stmt = $pdo->query("SELECT * FROM flood_reports ORDER BY created_at DESC");
    $reports = $stmt->fetchAll();
    
    echo "<table border='1'>";
    echo "<tr>
            <th>Nama Pelapor</th>
            <th>Email</th>
            <th>Telepon</th>
            <th>Lokasi</th>
            <th>Tinggi Banjir</th>
            <th>Status</th>
            <th>Tanggal Laporan</th>
          </tr>";
    
    foreach ($reports as $report) {
        echo "<tr>";
        echo "<td>".htmlspecialchars($report['user_name'])."</td>";
        echo "<td>".htmlspecialchars($report['user_email'])."</td>";
        echo "<td>".htmlspecialchars($report['phone'])."</td>";
        echo "<td>".htmlspecialchars($report['location'])."</td>";
        echo "<td>".ucfirst($report['flood_level'])."</td>";
        echo "<td>".ucfirst($report['status'])."</td>";
        echo "<td>".date('d/m/Y H:i', strtotime($report['created_at']))."</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    exit();
}

// Hapus laporan
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        // Hapus foto terkait jika ada
        $stmt = $pdo->prepare("SELECT photo_path FROM flood_reports WHERE id = ?");
        $stmt->execute([$id]);
        $report = $stmt->fetch();
        
        if ($report && $report['photo_path']) {
            $file_path = '../' . $report['photo_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        // Hapus dari database
        $stmt = $pdo->prepare("DELETE FROM flood_reports WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success'] = 'Laporan berhasil dihapus!';
        header("Location: reports.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Gagal menghapus laporan: ' . $e->getMessage();
        header("Location: reports.php");
        exit;
    }
}

// Count new reports for sidebar
$stmt = $pdo->query("SELECT COUNT(*) as new_reports FROM flood_reports WHERE status = 'pending'");
$new_reports = $stmt->fetch()['new_reports'];

// Get reports data with pagination
$per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

$stmt = $pdo->query("SELECT COUNT(*) FROM flood_reports");
$total_reports = $stmt->fetchColumn();
$total_pages = ceil($total_reports / $per_page);

$stmt = $pdo->prepare("SELECT * FROM flood_reports ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$reports = $stmt->fetchAll();

// Update status
if (isset($_GET['update_status'])) {
    $id = (int)$_GET['id'];
    $status = sanitize($_GET['status']);
    
    // Update status laporan
    $stmt = $pdo->prepare("UPDATE flood_reports SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    
    // Jika status diubah menjadi 'resolved', update flood_areas
    if ($status === 'resolved') {
        // Ambil data laporan
        $stmt = $pdo->prepare("SELECT location, latitude, longitude, flood_level FROM flood_reports WHERE id = ?");
        $stmt->execute([$id]);
        $report = $stmt->fetch();
        
        if ($report) {
            // Cek apakah area sudah ada
            $stmt = $pdo->prepare("SELECT id FROM flood_areas WHERE latitude = ? AND longitude = ?");
            $stmt->execute([$report['latitude'], $report['longitude']]);
            $existing_area = $stmt->fetch();
            
            if ($existing_area) {
                // Update area yang ada
                $stmt = $pdo->prepare("UPDATE flood_areas SET flood_level = ?, status = 'active', reported_at = NOW() WHERE id = ?");
                $stmt->execute([$report['flood_level'], $existing_area['id']]);
            } else {
                // Tambahkan area baru
                $stmt = $pdo->prepare("INSERT INTO flood_areas (area_name, location, latitude, longitude, flood_level, status, reported_at) VALUES (?, ?, ?, ?, ?, 'active', NOW())");
                $area_name = "Laporan #" . $id;
                $stmt->execute([$area_name, $report['location'], $report['latitude'], $report['longitude'], $report['flood_level']]);
            }
        }
    }
    
    $_SESSION['success'] = 'Status laporan berhasil diperbarui';
    header("Location: reports.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Laporan Banjir - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Library untuk PDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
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
        .pagination .active {
            background-color: #3b82f6;
            color: white;
        }
        .table-header {
            background-color: #f8fafc;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            padding: 0.75rem 1.5rem;
            text-align: left;
        }
        .table-cell {
            padding: 1rem 1.5rem;
            vertical-align: middle;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .table-header { background-color: #f8fafc !important; }
        }
    </style>
</head>
<body class="bg-gray-50">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="bg-blue-800 text-white w-64 flex-shrink-0 no-print">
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
            <header class="bg-white shadow-sm border-b border-gray-200 no-print">
                <div class="px-6 py-4 flex justify-between items-center">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-800">
                            <i class="fas fa-flag mr-2 text-blue-600"></i> Manajemen Laporan Banjir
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
                <!-- Success Message -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded flex items-center no-print">
                        <i class="fas fa-check-circle mr-2"></i>
                        <span><?= htmlspecialchars($_SESSION['success']) ?></span>
                        <?php unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Error Message -->
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded flex items-center no-print">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <span><?= htmlspecialchars($_SESSION['error']) ?></span>
                        <?php unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Action Buttons -->
                <div class="flex justify-between items-center mb-6 no-print">
                    <h3 class="text-lg font-semibold">Daftar Laporan Banjir</h3>
                    <div class="flex space-x-3">
                        <a href="?export_excel=1" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md inline-flex items-center">
                            <i class="fas fa-file-excel mr-2"></i> Export Excel
                        </a>
                        <button onclick="generatePDF()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-md inline-flex items-center">
                            <i class="fas fa-file-pdf mr-2"></i> Export PDF
                        </button>
                    </div>
                </div>
                
                <!-- Reports Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden" id="pdfContent">
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead>
                                <tr>
                                    <th class="table-header w-1/6">PELAPOR</th>
                                    <th class="table-header w-2/6">LOKASI</th>
                                    <th class="table-header w-1/6">TINGGI BANJIR</th>
                                    <th class="table-header w-1/6">STATUS</th>
                                    <th class="table-header w-1/6">TANGGAL</th>
                                    <th class="table-header w-1/6 no-print">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($reports)): ?>
                                    <tr>
                                        <td colspan="6" class="py-8 text-center text-gray-500">
                                            <i class="fas fa-inbox text-4xl mb-2 text-gray-300"></i>
                                            <p class="text-lg">Tidak ada data laporan</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($reports as $report): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="table-cell">
                                            <div class="font-medium text-gray-900"><?= htmlspecialchars($report['user_name']) ?></div>
                                            <div class="text-sm text-gray-500"><?= htmlspecialchars($report['user_email']) ?></div>
                                        </td>
                                        <td class="table-cell">
                                            <div class="text-gray-900"><?= htmlspecialchars($report['location']) ?></div>
                                            <?php if ($report['latitude'] && $report['longitude']): ?>
                                                <a href="https://maps.google.com/?q=<?= $report['latitude'] ?>,<?= $report['longitude'] ?>" 
                                                   target="_blank" class="text-blue-600 text-xs hover:underline inline-flex items-center mt-1 no-print">
                                                    <i class="fas fa-map-marker-alt mr-1"></i> Lihat di Peta
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td class="table-cell">
                                            <span class="badge badge-<?= $report['flood_level'] ?>">
                                                <?= $report['flood_level'] === 'low' ? 'Rendah (10-30 cm)' : 
                                                   ($report['flood_level'] === 'medium' ? 'Sedang (30-70 cm)' : 'Tinggi (>70 cm)') ?>
                                            </span>
                                        </td>
                                        <td class="table-cell">
                                            <span class="badge badge-<?= $report['status'] ?>">
                                                <?= $report['status'] === 'pending' ? 'Menunggu' : 
                                                   ($report['status'] === 'processed' ? 'Diproses' : 'Selesai') ?>
                                            </span>
                                        </td>
                                        <td class="table-cell text-sm text-gray-600">
                                            <?= date('d M Y H:i', strtotime($report['created_at'])) ?>
                                        </td>
                                        <td class="table-cell no-print">
                                            <div class="flex items-center space-x-3">
                                                <a href="view-report.php?id=<?= $report['id'] ?>" 
                                                   class="text-blue-600 hover:text-blue-800 inline-flex items-center"
                                                   title="Lihat detail">
                                                   <i class="fas fa-eye mr-1"></i> Detail
                                                </a>
                                                <select onchange="updateStatus(this, <?= $report['id'] ?>)" 
                                                        class="text-xs border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-blue-500">
                                                    <option value="pending" <?= $report['status'] === 'pending' ? 'selected' : '' ?>>Menunggu</option>
                                                    <option value="processed" <?= $report['status'] === 'processed' ? 'selected' : '' ?>>Diproses</option>
                                                    <option value="resolved" <?= $report['status'] === 'resolved' ? 'selected' : '' ?>>Selesai</option>
                                                </select>
                                                <a href="reports.php?delete=<?= $report['id'] ?>" 
                                                   class="text-red-600 hover:text-red-800 inline-flex items-center"
                                                   title="Hapus laporan"
                                                   onclick="return confirm('Apakah Anda yakin ingin menghapus laporan ini?')">
                                                   <i class="fas fa-trash-alt mr-1"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex items-center justify-between no-print">
                        <div class="text-sm text-gray-500">
                            Menampilkan <?= count($reports) ?> dari <?= $total_reports ?> laporan
                        </div>
                        <div class="flex space-x-1 pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?= $page - 1 ?>" class="px-3 py-1 border rounded-md hover:bg-gray-100">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?page=<?= $i ?>" class="px-3 py-1 border rounded-md <?= $i === $page ? 'active' : 'hover:bg-gray-100' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?= $page + 1 ?>" class="px-3 py-1 border rounded-md hover:bg-gray-100">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script>
        function updateStatus(selectElement, reportId) {
            const status = selectElement.value;
            if (confirm('Anda yakin ingin mengubah status laporan ini?')) {
                window.location.href = `reports.php?update_status=1&id=${reportId}&status=${status}`;
            } else {
                // Reset to original value if cancelled
                selectElement.value = selectElement.getAttribute('data-original-value');
            }
        }

        // Set original values for all select elements
        document.querySelectorAll('select').forEach(select => {
            select.setAttribute('data-original-value', select.value);
        });

        // Generate PDF
        function generatePDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF('p', 'pt', 'a4');
            const pdfContent = document.getElementById('pdfContent');
            
            // Add title
            doc.setFontSize(18);
            doc.text('LAPORAN BANJIR JAKARTA TIMUR', 40, 40);
            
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
                doc.save(`laporan_banjir_${new Date().toISOString().slice(0,10)}.pdf`);
            });
        }
    </script>

    <!-- Load jsPDF library -->
    <script>
        window.jsPDF = window.jspdf.jsPDF;
    </script>
</body>
</html>