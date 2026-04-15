<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Get last update time from flood_areas table (including deleted records)
$stmt = $pdo->query("SELECT MAX(updated_at) as last_update FROM flood_areas WHERE status = 'active'");
$last_update = $stmt->fetch()['last_update'];

// Calculate time difference in human-readable format
function timeAgo($datetime) {
    if (!$datetime) return 'Data belum pernah diperbarui';
    
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'tahun',
        'm' => 'bulan',
        'w' => 'minggu',
        'd' => 'hari',
        'h' => 'jam',
        'i' => 'menit',
        's' => 'detik',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v;
        } else {
            unset($string[$k]);
        }
    }
    
    if (empty($string)) return 'baru saja diperbarui';
    
    $string = array_slice($string, 0, 1);
    return 'Diperbarui ' . current($string) . ' yang lalu';
}

$last_updated_text = timeAgo($last_update);

// Ambil data area banjir aktif
$stmt = $pdo->query("SELECT COUNT(*) as total FROM flood_areas WHERE status = 'active'");
$active_areas = $stmt->fetch()['total'];

// Ambil area banjir level tinggi
$stmt = $pdo->query("SELECT COUNT(*) as high FROM flood_areas WHERE flood_level = 'high' AND status = 'active'");
$high_areas = $stmt->fetch()['high'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pemantauan Banjir - Jakarta Timur</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Custom CSS for mobile improvements */
        @media (max-width: 768px) {
            .mobile-menu-button {
                display: block;
            }
            .desktop-menu {
                display: none;
            }
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            .tips-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            .emergency-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            .hero-section h2 {
                font-size: 1.5rem;
            }
            .hero-section p {
                font-size: 1rem;
            }
            .hero-button {
                padding: 0.75rem 1.5rem;
                font-size: 0.9rem;
            }
        }
        
        /* Animation for mobile menu */
        .mobile-menu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
        }
        .mobile-menu.open {
            max-height: 500px;
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Header -->
    <header class="bg-blue-800 text-white shadow-md">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold">Sistem Pemantauan Banjir</h1>
                    <p class="text-blue-200 text-sm">Wilayah Jakarta Timur</p>
                </div>
                
                <!-- Desktop Menu -->
                <nav class="desktop-menu hidden md:block">
                    <ul class="flex space-x-4">
                        <li><a href="index.php" class="hover:text-blue-300"><i class="fas fa-home mr-1"></i> Beranda</a></li>
                        <li><a href="tentang.php" class="hover:text-blue-300"><i class="fas fa-info-circle mr-1"></i> Tentang</a></li>
                        <li><a href="kontak.php" class="hover:text-blue-300"><i class="fas fa-envelope mr-1"></i> Kontak</a></li>
                    </ul>
                </nav>
                
                <!-- Mobile Menu Button -->
                <button class="mobile-menu-button md:hidden text-white focus:outline-none" onclick="toggleMobileMenu()">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
            
            <!-- Mobile Menu -->
            <div class="mobile-menu md:hidden bg-blue-700 mt-2 rounded-md">
                <ul class="space-y-2 py-2 px-4">
                    <li>
                        <a href="index.php" class="block px-3 py-2 rounded-md hover:bg-blue-600 transition-colors duration-200">
                            <i class="fas fa-home mr-2"></i> Beranda
                        </a>
                    </li>
                    <li>
                        <a href="tentang.php" class="block px-3 py-2 rounded-md hover:bg-blue-600 transition-colors duration-200">
                            <i class="fas fa-info-circle mr-2"></i> Tentang
                        </a>
                    </li>
                    <li>
                        <a href="kontak.php" class="block px-3 py-2 rounded-md hover:bg-blue-600 transition-colors duration-200">
                            <i class="fas fa-envelope mr-2"></i> Kontak
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="bg-blue-700 text-white py-12 md:py-16">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-2xl md:text-3xl font-bold mb-4">Pantau Wilayah Banjir di Jakarta Timur</h2>
            <p class="text-base md:text-xl mb-8 max-w-2xl mx-auto">Sistem informasi geografis untuk memantau dan mengidentifikasi wilayah rawan banjir secara real-time.</p>
            <a href="map.php" class="inline-block bg-white text-blue-800 font-semibold px-6 py-3 rounded-lg hover:bg-blue-100 transition duration-300 hero-button">
                Lihat Peta Banjir <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </section>
    
    <!-- Stats Section -->
    <section class="py-8 md:py-12">
        <div class="container mx-auto px-4">
            <div class="grid stats-grid md:grid-cols-3 gap-4 md:gap-8">
                <div class="bg-white rounded-lg shadow-md p-4 md:p-6 text-center">
                    <div class="text-blue-600 mb-2 md:mb-4">
                        <i class="fas fa-map-marked-alt text-3xl md:text-4xl"></i>
                    </div>
                    <h3 class="text-lg md:text-xl font-semibold mb-1 md:mb-2">Area Banjir Aktif</h3>
                    <p class="text-2xl md:text-3xl font-bold"><?php echo $active_areas; ?></p>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-4 md:p-6 text-center">
                    <div class="text-red-600 mb-2 md:mb-4">
                        <i class="fas fa-exclamation-triangle text-3xl md:text-4xl"></i>
                    </div>
                    <h3 class="text-lg md:text-xl font-semibold mb-1 md:mb-2">Level Tinggi</h3>
                    <p class="text-2xl md:text-3xl font-bold"><?php echo $high_areas; ?></p>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6 text-center">
    <div class="text-green-600 mb-4">
        <i class="fas fa-info-circle text-4xl"></i>
    </div>
    <h3 class="text-xl font-semibold mb-2">Update Terakhir</h3>
    <p class="text-lg mb-1"><?php echo $last_updated_text; ?></p>
    <p class="text-sm text-gray-500"><?php echo date('d M Y H:i', strtotime($last_update)); ?></p>
        </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Emergency Contacts -->
    <section id="emergency" class="py-12 md:py-16 bg-gradient-to-r from-blue-800 to-blue-600 text-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-8 md:mb-12">
                <h2 class="text-2xl md:text-3xl font-bold mb-4">Kontak Darurat</h2>
                <p class="text-blue-200 max-w-2xl mx-auto text-sm md:text-base">Hubungi nomor berikut jika membutuhkan bantuan darurat</p>
            </div>
            
            <div class="grid emergency-grid md:grid-cols-3 gap-4 md:gap-8">
                <div class="glass-card bg-white/10 rounded-xl p-4 md:p-6 text-center">
                    <div class="text-white mb-3 md:mb-4 mx-auto w-12 h-12 md:w-16 md:h-16 bg-white/20 rounded-full flex items-center justify-center">
                        <i class="fas fa-phone-alt text-xl md:text-2xl"></i>
                    </div>
                    <h3 class="text-lg md:text-xl font-semibold mb-1 md:mb-2">Call Center</h3>
                    <p class="text-xl md:text-2xl font-bold mb-1 md:mb-2">112</p>
                    <p class="text-blue-200 text-sm md:text-base">Nomor darurat</p>
                </div>
                
                <div class="glass-card bg-white/10 rounded-xl p-4 md:p-6 text-center">
                    <div class="text-white mb-3 md:mb-4 mx-auto w-12 h-12 md:w-16 md:h-16 bg-white/20 rounded-full flex items-center justify-center">
                        <i class="fas fa-ambulance text-xl md:text-2xl"></i>
                    </div>
                    <h3 class="text-lg md:text-xl font-semibold mb-1 md:mb-2">BPBD Jakarta</h3>
                    <p class="text-xl md:text-2xl font-bold mb-1 md:mb-2">(021) 1234</p>
                    <p class="text-blue-200 text-sm md:text-base">Badan Penanggulangan Bencana</p>
                </div>
                
                <!-- Bagian Rumah Sakit yang bisa diklik -->
                <div class="glass-card bg-white/10 rounded-xl p-4 md:p-6 text-center cursor-pointer hover:bg-white/20 transition-colors duration-300" 
                     onclick="showHospitalModal()">
                    <div class="text-white mb-3 md:mb-4 mx-auto w-12 h-12 md:w-16 md:h-16 bg-white/20 rounded-full flex items-center justify-center">
                        <i class="fas fa-hospital text-xl md:text-2xl"></i>
                    </div>
                    <h3 class="text-lg md:text-xl font-semibold mb-1 md:mb-2">Rumah Sakit</h3>
                    <p class="text-xl md:text-2xl font-bold mb-1 md:mb-2">21</p>
                    <p class="text-blue-200 text-sm md:text-base">Layanan ambulans</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal untuk menampilkan daftar rumah sakit -->
    <div id="hospitalModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-md mx-4 max-h-[80vh] overflow-y-auto">
            <div class="flex justify-between items-center bg-blue-600 text-white p-4 rounded-t-lg">
                <h3 class="text-lg md:text-xl font-semibold">Daftar Rumah Sakit di Jakarta Timur</h3>
                <button onclick="closeHospitalModal()" class="text-white hover:text-gray-200">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="p-4">
                <?php
                // Ambil data rumah sakit dari database
                $stmt = $pdo->query("SELECT * FROM hospitals ORDER BY name ASC");
                $hospitals = $stmt->fetchAll();
                
                if (count($hospitals) > 0): ?>
                    <div class="space-y-4">
                        <?php foreach ($hospitals as $hospital): ?>
                            <div class="border-b border-gray-200 pb-4 last:border-0 last:pb-0">
                                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-2">
                                    <div>
                                        <h4 class="font-semibold text-base md:text-lg"><?= htmlspecialchars($hospital['name']) ?></h4>
                                        <p class="text-gray-600 text-sm md:text-base"><?= htmlspecialchars($hospital['address']) ?></p>
                                    </div>
                                    <div class="w-full md:w-auto">
                                        <a href="tel:<?= htmlspecialchars($hospital['phone']) ?>" 
                                           class="inline-block bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm md:text-base hover:bg-blue-200 transition-colors">
                                            <i class="fas fa-phone-alt mr-1 md:mr-2"></i>
                                            <?= htmlspecialchars($hospital['phone']) ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 text-center py-8">Tidak ada data rumah sakit tersedia.</p>
                <?php endif; ?>
            </div>
            <div class="bg-gray-100 px-4 py-3 rounded-b-lg flex justify-end">
                <button onclick="closeHospitalModal()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- Tips Section -->
    <section class="py-12 md:py-16 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-8 md:mb-12">
                <h2 class="text-2xl md:text-3xl font-bold text-gray-800 mb-4">Tips Menghadapi Banjir</h2>
                <p class="text-gray-600 max-w-2xl mx-auto text-sm md:text-base">Langkah-langkah yang dapat dilakukan sebelum, saat, dan setelah banjir</p>
            </div>
            
            <div class="grid tips-grid md:grid-cols-3 gap-4 md:gap-8">
                <div class="bg-white rounded-xl shadow-lg overflow-hidden transform transition-all hover:scale-[1.02]">
                    <div class="bg-blue-600 text-white p-4">
                        <h3 class="text-lg md:text-xl font-semibold flex items-center">
                            <i class="fas fa-clock mr-2"></i> Sebelum Banjir
                        </h3>
                    </div>
                    <div class="p-4 md:p-6">
                        <ul class="space-y-2 md:space-y-3 text-gray-700 text-sm md:text-base">
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mt-1 mr-2"></i>
                                <span>Pantau informasi cuaca dan peringatan banjir</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mt-1 mr-2"></i>
                                <span>Siapkan tas darurat berisi dokumen penting, obat-obatan, dan kebutuhan dasar</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mt-1 mr-2"></i>
                                <span>Amankan barang-barang berharga di tempat yang tinggi</span>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-lg overflow-hidden transform transition-all hover:scale-[1.02]">
                    <div class="bg-orange-500 text-white p-4">
                        <h3 class="text-lg md:text-xl font-semibold flex items-center">
                            <i class="fas fa-exclamation-triangle mr-2"></i> Saat Banjir
                        </h3>
                    </div>
                    <div class="p-4 md:p-6">
                        <ul class="space-y-2 md:space-y-3 text-gray-700 text-sm md:text-base">
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mt-1 mr-2"></i>
                                <span>Matikan aliran listrik dan gas sebelum air masuk rumah</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mt-1 mr-2"></i>
                                <span>Hindari berjalan di air banjir yang bergerak cepat</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mt-1 mr-2"></i>
                                <span>Segera evakuasi ke tempat yang lebih tinggi jika diperlukan</span>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-lg overflow-hidden transform transition-all hover:scale-[1.02]">
                    <div class="bg-green-600 text-white p-4">
                        <h3 class="text-lg md:text-xl font-semibold flex items-center">
                            <i class="fas fa-check-circle mr-2"></i> Setelah Banjir
                        </h3>
                    </div>
                    <div class="p-4 md:p-6">
                        <ul class="space-y-2 md:space-y-3 text-gray-700 text-sm md:text-base">
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mt-1 mr-2"></i>
                                <span>Hati-hati saat kembali ke rumah, periksa kerusakan struktural</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mt-1 mr-2"></i>
                                <span>Bersihkan dan disinfeksi area yang terkena banjir</span>
                            </li>
                            <li class="flex items-start">
                                <i class="fas fa-check-circle text-green-500 mt-1 mr-2"></i>
                                <span>Laporkan kerusakan infrastruktur ke pihak berwenang</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="mb-4 md:mb-0">
                    <h3 class="text-lg md:text-xl font-bold">Sistem Pemantauan Banjir</h3>
                    <p class="text-gray-400 text-sm md:text-base">Wilayah Jakarta Timur</p>
                </div>
                <div class="flex space-x-4">
                    <!-- Social media links can be added here -->
                </div>
            </div>
            <div class="border-t border-gray-700 mt-6 pt-6 text-center text-gray-400 text-sm">
                <p>&copy; <?php echo date('Y'); ?> Sistem Pemantauan Banjir Jakarta Timur. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Fungsi untuk toggle mobile menu
        function toggleMobileMenu() {
            const menu = document.querySelector('.mobile-menu');
            menu.classList.toggle('open');
        }
        
        // Fungsi untuk menampilkan modal rumah sakit
        function showHospitalModal() {
            document.getElementById('hospitalModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden'; // Mencegah scroll saat modal terbuka
        }
        
        // Fungsi untuk menutup modal rumah sakit
        function closeHospitalModal() {
            document.getElementById('hospitalModal').classList.add('hidden');
            document.body.style.overflow = 'auto'; // Mengembalikan scroll
        }
        
        // Tutup modal ketika mengklik di luar konten modal
        document.getElementById('hospitalModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeHospitalModal();
            }
        });
    </script>
            </div>
        </div>
    </footer>
</body>
</html>