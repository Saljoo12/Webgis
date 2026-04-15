<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$berhasil = '';
$gagal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $nama = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $telepon = sanitize($_POST['phone']);
        $lokasi = sanitize($_POST['location']);
        $latitude = $_POST['latitude'] ?? null;
        $longitude = $_POST['longitude'] ?? null;
        $tinggi_banjir = sanitize($_POST['flood_level']);
        $deskripsi = sanitize($_POST['description']);
        $rt = sanitize($_POST['rt'] ?? '');
        $rw = sanitize($_POST['rw'] ?? '');
        $district_id = isset($_POST['district_id']) ? (int)$_POST['district_id'] : null;
        $village_id = isset($_POST['village_id']) ? (int)$_POST['village_id'] : null;
        
        // Handle file upload
        $foto_path = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $direktori_upload = 'uploads/reports/';
            if (!is_dir($direktori_upload)) {
                mkdir($direktori_upload, 0755, true);
            }
            
            $ekstensi_file = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $nama_file = uniqid('laporan_') . '.' . $ekstensi_file;
            $foto_path = $direktori_upload . $nama_file;
            
            move_uploaded_file($_FILES['photo']['tmp_name'], $foto_path);
        }

        $stmt = $pdo->prepare("INSERT INTO flood_reports 
                              (user_name, user_email, phone, location, latitude, longitude, 
                              flood_level, description, photo_path, rt, rw, district_id, village_id) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $nama, $email, $telepon, $lokasi, $latitude, $longitude, 
            $tinggi_banjir, $deskripsi, $foto_path, $rt, $rw, $district_id, $village_id
        ]);
        
        $berhasil = 'Laporan Anda berhasil dikirim! Tim kami akan segera menindaklanjuti.';
    } catch (PDOException $e) {
        $gagal = 'Maaf, gagal mengirim laporan: ' . $e->getMessage();
    }
}

// Get districts and villages for dropdowns
$districts = $pdo->query("SELECT * FROM districts ORDER BY name")->fetchAll();
$villages = $pdo->query("SELECT * FROM villages ORDER BY name")->fetchAll();

// Cek apakah menggunakan HTTPS
$is_secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Lapor Banjir - Jakarta Timur</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <!-- Tambahkan library untuk autocomplete -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
    <style>
        #petaLaporan { height: 300px; }
        .unggah-file {
            border: 2px dashed #ccc;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .unggah-file:hover {
            border-color: #3b82f6;
            background-color: #f8fafc;
        }
        .badge {
            display: inline-block;
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
        }
        .location-marker {
            background-color: #3b82f6;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            border: 3px solid white;
            box-shadow: 0 0 5px rgba(0,0,0,0.3);
        }
        /* Styling untuk autocomplete */
        .geocoder-control-input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-shadow: none;
        }
        /* Mobile menu button */
        .mobile-menu-button {
            display: none;
        }
        @media (max-width: 768px) {
            .mobile-menu-button {
                display: block;
            }
            .desktop-nav {
                display: none;
            }
            /* Adjust form layout for mobile */
            .form-grid {
                grid-template-columns: 1fr !important;
                gap: 1rem !important;
            }
            .address-fields {
                grid-template-columns: 1fr !important;
            }
        }
        /* Custom styles untuk status lokasi */
        .location-status {
            padding: 8px 12px;
            border-radius: 4px;
            margin-bottom: 10px;
            display: none;
        }
        .location-loading {
            background-color: #e6f7ff;
            border-left: 4px solid #1890ff;
            color: #1890ff;
        }
        .location-error {
            background-color: #fff2f0;
            border-left: 4px solid #ff4d4f;
            color: #ff4d4f;
        }
        .location-warning {
            background-color: #fffbe6;
            border-left: 4px solid #faad14;
            color: #faad14;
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
            <nav class="desktop-nav">
                <ul class="flex space-x-4">
                    <li><a href="index.php" class="text-white hover:text-blue-300"><i class="fas fa-home mr-1"></i> Beranda</a></li>
                    <li><a href="tentang.php" class="text-white hover:text-blue-300"><i class="fas fa-info-circle mr-1"></i> Tentang</a></li>
                    <li><a href="kontak.php" class="text-white hover:text-blue-300"><i class="fas fa-envelope mr-1"></i> Kontak</a></li>
                </ul>
            </nav>
            <button class="mobile-menu-button md:hidden text-white focus:outline-none" onclick="toggleMobileMenu()">
                <i class="fas fa-bars text-xl"></i>
            </button>
        </div>
    </div>
</header>

<!-- Mobile Menu -->
<div class="md:hidden hidden bg-blue-700 px-4 py-2" id="mobile-menu">
    <ul class="space-y-2">
        <li>
            <a href="index.php" class="block px-3 py-2 rounded-md text-white hover:bg-blue-600 transition-colors duration-200">
                <i class="fas fa-home mr-2"></i> Beranda
            </a>
        </li>
        <li>
            <a href="tentang.php" class="block px-3 py-2 rounded-md text-white hover:bg-blue-600 transition-colors duration-200">
                <i class="fas fa-info-circle mr-2"></i> Tentang
            </a>
        </li>
        <li>
            <a href="kontak.php" class="block px-3 py-2 rounded-md text-white hover:bg-blue-600 transition-colors duration-200">
                <i class="fas fa-envelope mr-2"></i> Kontak
            </a>
        </li>
    </ul>
</div>

    <main class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto bg-white rounded-lg shadow-md overflow-hidden">
            <div class="p-6">
                <h1 class="text-2xl font-bold text-gray-800 mb-6">Formulir Laporan Banjir</h1>
                
                <?php if (!$is_secure): ?>
                <div class="location-warning location-status mb-4">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <span>Website ini tidak menggunakan HTTPS. Beberapa browser mungkin memblokir akses lokasi pada koneksi tidak aman.</span>
                </div>
                <?php endif; ?>
                
                <div id="locationLoading" class="location-loading location-status">
                    <i class="fas fa-spinner fa-spin mr-2"></i>
                    <span>Mendeteksi lokasi Anda...</span>
                </div>
                
                <div id="locationError" class="location-error location-status">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <span id="errorMessage"></span>
                </div>
                
                <?php if ($berhasil): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded">
                        <i class="fas fa-check-circle mr-2"></i><?= $berhasil ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($gagal): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded">
                        <i class="fas fa-exclamation-circle mr-2"></i><?= $gagal ?>
                    </div>
                <?php endif; ?>
                
                <form action="" method="POST" enctype="multipart/form-data" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 form-grid">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap*</label>
                            <input type="text" id="name" name="name" required 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   placeholder="Masukkan nama lengkap Anda">
                        </div>
                        
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email*</label>
                            <input type="email" id="email" name="email" required 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   placeholder="contoh@email.com">
                        </div>
                        
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon</label>
                            <input type="tel" id="phone" name="phone" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   placeholder="081234567890">
                        </div>
                        
                        <div>
                            <label for="flood_level" class="block text-sm font-medium text-gray-700 mb-1">Ketinggian Air (cm)*</label>
                            <select id="flood_level" name="flood_level" required 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Pilih Ketinggian Air</option>
                                <option value="low">Rendah (10-30 cm)</option>
                                <option value="medium">Sedang (30-70 cm)</option>
                                <option value="high">Tinggi (>70 cm)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <label for="location" class="block text-sm font-medium text-gray-700 mb-1">Lokasi Banjir*</label>
                        <input type="text" id="location" name="location" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                               placeholder="Contoh: Jl. Contoh No. 123, Kelurahan Contoh">
                        <input type="hidden" id="latitude" name="latitude">
                        <input type="hidden" id="longitude" name="longitude">
                    </div>
                    
                    <!-- Tambahkan bagian RT/RW, Kecamatan, Kelurahan -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 address-fields">
                        <div>
                            <label for="district_id" class="block text-sm font-medium text-gray-700 mb-1">Kecamatan</label>
                            <select id="district_id" name="district_id" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Pilih Kecamatan</option>
                                <?php foreach ($districts as $district): ?>
                                    <option value="<?= $district['id'] ?>"><?= htmlspecialchars($district['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label for="village_id" class="block text-sm font-medium text-gray-700 mb-1">Kelurahan</label>
                            <select id="village_id" name="village_id" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Pilih Kelurahan</option>
                                <?php foreach ($villages as $village): ?>
                                    <option value="<?= $village['id'] ?>" data-district="<?= $village['district_id'] ?>">
                                        <?= htmlspecialchars($village['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label for="rt" class="block text-sm font-medium text-gray-700 mb-1">RT</label>
                            <input type="text" id="rt" name="rt" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   placeholder="Nomor RT">
                        </div>
                        
                        <div>
                            <label for="rw" class="block text-sm font-medium text-gray-700 mb-1">RW</label>
                            <input type="text" id="rw" name="rw" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   placeholder="Nomor RW">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tandai Lokasi di Peta</label>
                        <div id="petaLaporan" class="rounded-md border border-gray-300"></div>
                        <div class="flex justify-between mt-1">
                            <p class="text-xs text-gray-500">Ketik alamat atau klik peta untuk menandai lokasi</p>
                            <button type="button" id="btnLokasiSaya" class="text-xs text-blue-600 hover:text-blue-800">
                                <i class="fas fa-location-arrow mr-1"></i> Gunakan Lokasi Saya
                            </button>
                        </div>
                    </div>
                    
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Deskripsi Kondisi*</label>
                        <textarea id="description" name="description" rows="4" required 
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                  placeholder="Deskripsikan kondisi banjir secara detail (tinggi air, dampak, dll)"></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Unggah Foto (Opsional)</label>
                        <label for="photo" class="unggah-file block rounded-md">
                            <div class="flex flex-col items-center justify-center py-4">
                                <i class="fas fa-camera text-3xl text-gray-400 mb-2"></i>
                                <p class="text-sm text-gray-600">Klik untuk mengunggah foto kondisi banjir</p>
                                <p class="text-xs text-gray-500 mt-1">Format: JPG/PNG (maksimal 2MB)</p>
                            </div>
                            <input type="file" id="photo" name="photo" accept="image/*" class="hidden">
                        </label>
                        <div id="nama-file" class="text-sm text-gray-500 mt-1"></div>
                    </div>
                    
                    <div class="pt-4">
                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition duration-200">
                            <i class="fas fa-paper-plane mr-2"></i> Kirim Laporan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="mb-4 md:mb-0">
                    <h3 class="text-xl font-bold">Sistem Pemantauan Banjir</h3>
                    <p class="text-gray-400">Wilayah Jakarta Timur</p>
                </div>
                <div class="flex space-x-4">
                </div>
            </div>
            <div class="border-t border-gray-700 mt-6 pt-6 text-center text-gray-400 text-sm">
                <p>&copy; <?php echo date('Y'); ?> Sistem Pemantauan Banjir Jakarta Timur. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <!-- Tambahkan library untuk geocoding -->
    <script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
    
    <script>
        // Fungsi untuk toggle mobile menu
        function toggleMobileMenu() {
            const mobileMenu = document.getElementById('mobile-menu');
            if (mobileMenu.classList.contains('hidden')) {
                mobileMenu.classList.remove('hidden');
            } else {
                mobileMenu.classList.add('hidden');
            }
        }

        // Inisialisasi peta
        const peta = L.map('petaLaporan').setView([-6.225, 106.9], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(peta);

        // Tambahkan geocoder control
        const geocoder = L.Control.geocoder({
            defaultMarkGeocode: false,
            placeholder: 'Cari alamat...',
            errorMessage: 'Alamat tidak ditemukan',
            showResultIcons: true,
            collapsed: false,
            position: 'topright'
        }).addTo(peta);

        let penanda;
        let circleAccuracy;
        
        // Fungsi untuk update lokasi
        function updateLokasi(lat, lng, accuracy = null, alamat = '') {
            // Hapus marker dan circle yang ada
            if (penanda) peta.removeLayer(penanda);
            if (circleAccuracy) peta.removeLayer(circleAccuracy);
            
            // Tambahkan circle untuk akurasi (jika ada)
            if (accuracy) {
                circleAccuracy = L.circle([lat, lng], {
                    radius: accuracy,
                    color: '#3b82f6',
                    fillColor: '#3b82f6',
                    fillOpacity: 0.2
                }).addTo(peta);
            }
            
            // Buat marker baru
            penanda = L.marker([lat, lng], {
                icon: L.divIcon({
                    className: 'location-marker',
                    iconSize: [20, 20]
                })
            }).addTo(peta);
            
            // Update form
            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;
            
            // Jika ada alamat, update field lokasi
            if (alamat) {
                document.getElementById('location').value = alamat;
            }
            
            // Pusatkan peta
            peta.setView([lat, lng], 15);
            
            // Sembunyikan status loading
            hideLocationStatus();
        }

        // Fungsi untuk menampilkan status lokasi
        function showLocationStatus(type, message) {
            // Sembunyikan semua status terlebih dahulu
            hideLocationStatus();
            
            if (type === 'loading') {
                document.getElementById('locationLoading').style.display = 'block';
            } else if (type === 'error') {
                document.getElementById('locationError').style.display = 'block';
                document.getElementById('errorMessage').textContent = message;
            }
        }
        
        // Fungsi untuk menyembunyikan status lokasi
        function hideLocationStatus() {
            document.getElementById('locationLoading').style.display = 'none';
            document.getElementById('locationError').style.display = 'none';
        }

        // Event ketika hasil pencarian ditemukan
        geocoder.on('markgeocode', function(e) {
            const { center, name } = e.geocode;
            const { lat, lng } = center;
            
            // Update lokasi
            updateLokasi(lat, lng, null, name);
        });

        // Handler klik peta
        peta.on('click', function(e) {
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${e.latlng.lat}&lon=${e.latlng.lng}`)
                .then(response => response.json())
                .then(data => {
                    updateLokasi(e.latlng.lat, e.latlng.lng, null, data.display_name);
                })
                .catch(error => {
                    console.error('Error:', error);
                    updateLokasi(e.latlng.lat, e.latlng.lng);
                });
        });

        // Fallback: Dapatkan lokasi berdasarkan IP jika geolocation gagal
        function getLocationByIP() {
            showLocationStatus('loading', 'Mendeteksi lokasi melalui IP...');
            
            fetch('https://ipapi.co/json/')
                .then(response => response.json())
                .then(data => {
                    if (data.latitude && data.longitude) {
                        const address = `${data.city}, ${data.region}, ${data.country_name}`;
                        updateLokasi(data.latitude, data.longitude, null, address);
                    } else {
                        showLocationStatus('error', 'Tidak dapat mendeteksi lokasi melalui IP. Silakan masukkan lokasi secara manual.');
                    }
                })
                .catch(error => {
                    console.error('Error mendapatkan lokasi IP:', error);
                    showLocationStatus('error', 'Gagal mendapatkan lokasi melalui IP. Silakan masukkan lokasi secara manual.');
                });
        }

        // Deteksi lokasi otomatis
        document.getElementById('btnLokasiSaya').addEventListener('click', function() {
            if (navigator.geolocation) {
                // Tampilkan indikator loading
                const btn = this;
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mendeteksi...';
                btn.disabled = true;
                
                showLocationStatus('loading', 'Mendeteksi lokasi GPS...');
                
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        const accuracy = position.coords.accuracy;
                        
                        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                            .then(response => response.json())
                            .then(data => {
                                updateLokasi(lat, lng, accuracy, data.display_name);
                                btn.innerHTML = originalText;
                                btn.disabled = false;
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                updateLokasi(lat, lng, accuracy);
                                btn.innerHTML = originalText;
                                btn.disabled = false;
                            });
                    },
                    function(error) {
                        // Kembalikan tombol ke keadaan semula
                        btn.innerHTML = originalText;
                        btn.disabled = false;
                        
                        // Tampilkan pesan yang lebih informatif
                        let errorMessage = "Gagal mendapatkan lokasi: ";
                        switch(error.code) {
                            case error.PERMISSION_DENIED:
                                errorMessage += "Anda menolak permintaan lokasi. Silakan izinkan akses lokasi atau masukkan secara manual.";
                                break;
                            case error.POSITION_UNAVAILABLE:
                                errorMessage += "Informasi lokasi tidak tersedia. Mencoba mendeteksi melalui IP...";
                                // Coba dapatkan lokasi melalui IP sebagai fallback
                                getLocationByIP();
                                return;
                            case error.TIMEOUT:
                                errorMessage += "Permintaan lokasi timeout. Mencoba mendeteksi melalui IP...";
                                // Coba dapatkan lokasi melalui IP sebagai fallback
                                getLocationByIP();
                                return;
                            default:
                                errorMessage += error.message;
                        }
                        
                        showLocationStatus('error', errorMessage);
                        
                        console.error("Error GPS: ", error);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 30000, // Timeout 30 detik
                        maximumAge: 0
                    }
                );
            } else {
                // Browser tidak mendukung geolocation, coba dapatkan lokasi melalui IP
                showLocationStatus('error', 'Browser tidak mendukung geolocation. Mencoba mendeteksi melalui IP...');
                getLocationByIP();
            }
        });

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
                        
                        // Update lokasi
                        updateLokasi(lat, lng, null, data[0].display_name);
                    } else {
                        showLocationStatus('error', 'Alamat tidak ditemukan');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showLocationStatus('error', 'Terjadi kesalahan saat mencari alamat');
                });
        });

        // Tampilkan nama file yang diunggah
        document.getElementById('photo').addEventListener('change', function(e) {
            const namaFile = e.target.files[0]?.name || 'Belum ada file dipilih';
            document.getElementById('nama-file').textContent = 'File terpilih: ' + namaFile;
            
            // Validasi ukuran file
            const ukuranFile = e.target.files[0]?.size || 0;
            const ukuranMaksimal = 2 * 1024 * 1024; // 2MB
            if (ukuranFile > ukuranMaksimal) {
                showLocationStatus('error', 'Ukuran file terlalu besar! Maksimal 2MB');
                e.target.value = '';
                document.getElementById('nama-file').textContent = '';
            }
        });

        // Fungsi untuk mengupdate dropdown kelurahan berdasarkan kecamatan yang dipilih
        document.getElementById('district_id').addEventListener('change', function() {
            const selectedDistrictId = this.value;
            const villageSelect = document.getElementById('village_id');
            const allVillageOptions = Array.from(villageSelect.querySelectorAll('option[data-district]'));
            
            // Reset dropdown kelurahan
            villageSelect.innerHTML = '<option value="">Pilih Kelurahan</option>';
            
            // Tampilkan semua kelurahan jika tidak ada kecamatan dipilih
            if (!selectedDistrictId) {
                allVillageOptions.forEach(option => {
                    villageSelect.appendChild(option.cloneNode(true));
                });
                return;
            }
            
            // Filter kelurahan berdasarkan kecamatan yang dipilih
            allVillageOptions.forEach(option => {
                if (option.getAttribute('data-district') == selectedDistrictId) {
                    villageSelect.appendChild(option.cloneNode(true));
                }
            });
        });

        // Coba deteksi lokasi otomatis saat halaman dimuat (untuk mobile)
        window.addEventListener('load', function() {
            if (/Mobi|Android/i.test(navigator.userAgent)) {
                // Tunggu sebentar sebelum meminta lokasi
                setTimeout(() => {
                    document.getElementById('btnLokasiSaya').click();
                }, 1000);
            }
            
            // Tampilkan peringatan jika tidak menggunakan HTTPS
            <?php if (!$is_secure): ?>
            document.querySelector('.location-warning').style.display = 'block';
            <?php endif; ?>
        });
    </script>
</body>
</html>