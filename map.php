<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Get all active flood areas with district and village data
$stmt = $pdo->query("SELECT fa.*, d.name as district_name, v.name as village_name 
                     FROM flood_areas fa
                     LEFT JOIN districts d ON fa.district_id = d.id
                     LEFT JOIN villages v ON fa.village_id = v.id
                     WHERE fa.status = 'active' 
                     ORDER BY fa.flood_level DESC, fa.reported_at DESC");
$flood_areas = $stmt->fetchAll();

// Get district and village data for filters
$districts = $pdo->query("SELECT * FROM districts ORDER BY name")->fetchAll();
$villages = $pdo->query("SELECT * FROM villages ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Peta Banjir - Jakarta Timur</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    
    <!-- Leaflet MarkerCluster -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css" />
    
    <!-- Custom CSS -->
    <style>
        #floodMap { 
            height: 70vh;
            width: 100%;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            z-index: 1;
        }
        
        /* Marker Styles */
        .custom-marker {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
            border: 2px solid white;
            transform: translate(-50%, -50%);
            transition: all 0.2s ease;
        }
        
        .custom-marker:hover {
            transform: translate(-50%, -50%) scale(1.1);
            z-index: 1000;
        }
        
        .marker-low { background-color: #3b82f6; }
        .marker-medium { background-color: #f59e0b; }
        .marker-high { background-color: #ef4444; }
        .marker-user { background-color: #8b5cf6; }
        
        /* Sidebar Styles */
        .sidebar {
            transition: all 0.3s ease;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            height: calc(100vh - 120px);
            overflow-y: auto;
        }
        
        .sidebar-toggle {
            position: absolute;
            right: -12px;
            top: 20px;
            background: white;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
            cursor: pointer;
            z-index: 10;
            transition: all 0.2s ease;
        }
        
        .sidebar-toggle:hover {
            transform: scale(1.1);
        }
        
        /* Card Styles */
        .info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(5px);
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
        }
        
        /* Animation */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        /* Scrollbar */
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 10px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #a0aec0;
        }
        
        /* Area item styles */
        .area-item {
            transition: all 0.2s ease;
            transform-origin: center top;
        }
        
        .area-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1) !important;
        }
        
        /* Map controls */
        .map-control {
            transition: all 0.2s ease;
            background: white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        .map-control:hover {
            transform: scale(1.1);
            background: #f8fafc;
        }
        
        /* Mobile menu styles */
        #mobile-menu {
            transition: all 0.3s ease;
            max-height: 0;
            overflow: hidden;
        }
        
        #mobile-menu.active {
            max-height: 500px;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            #floodMap {
                height: 60vh;
            }
            
            .sidebar {
                position: fixed;
                z-index: 1000;
                left: -100%;
                width: 85%;
                height: calc(100vh - 80px);
                top: 80px;
                border-radius: 0;
            }
            
            .sidebar.active {
                left: 0;
            }
            
            .sidebar-toggle {
                right: -14px;
                top: 50%;
                transform: translateY(-50%);
            }
            
            .sidebar-toggle.active {
                right: -14px;
            }
            
            .page-title {
                font-size: 1.5rem;
            }
            
            .page-subtitle {
                font-size: 0.9rem;
            }
        }
        
        /* Loading spinner */
        .loader {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #3b82f6;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            animation: spin 1s linear infinite;
            display: inline-block;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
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
                <nav class="hidden md:block">
                    <ul class="flex space-x-4">
                        <li><a href="index.php" class="hover:text-blue-300"><i class="fas fa-home mr-1"></i> Beranda</a></li>
                        <li><a href="tentang.php" class="hover:text-blue-300"><i class="fas fa-info-circle mr-1"></i> Tentang</a></li>
                        <li><a href="kontak.php" class="hover:text-blue-300"><i class="fas fa-envelope mr-1"></i> Kontak</a></li>
                    </ul>
                </nav>
                <button id="mobileMenuButton" class="md:hidden text-white">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
        
        <!-- Mobile Menu -->
        <div class="md:hidden bg-blue-700 px-4 py-2 hidden" id="mobile-menu">
            <ul class="space-y-2">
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
    </header>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-6">
        <!-- Page Header -->
        <div class="mb-6 md:mb-8 text-center">
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800 mb-2 page-title">Peta Wilayah Banjir Jakarta Timur</h1>
            <p class="text-gray-600 max-w-2xl mx-auto text-sm md:text-base page-subtitle">Pantau lokasi banjir secara real-time di wilayah Jakarta Timur</p>
        </div>
        
        <!-- Map and Sidebar Container -->
        <div class="relative flex flex-col lg:flex-row gap-4 md:gap-6">
            <!-- Sidebar - Filter and List -->
            <div id="sidebar" class="w-full lg:w-1/4 bg-white rounded-xl shadow-lg p-4 md:p-5 sidebar">
                <div class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-chevron-right text-gray-600"></i>
                </div>
                
                <h2 class="text-lg md:text-xl font-semibold mb-3 md:mb-4 flex items-center">
                    <i class="fas fa-filter text-blue-500 mr-2"></i> Filter & Daftar
                </h2>
                
                <!-- Filter Section -->
                <div class="mb-5 bg-gray-50 p-3 md:p-4 rounded-lg">
                    <h3 class="text-sm md:text-md font-medium mb-2 md:mb-3">Filter Lokasi</h3>
                    <form id="filterForm" class="space-y-2 md:space-y-3">
                        <div>
                            <label for="district" class="block text-xs md:text-sm font-medium text-gray-700 mb-1">Kecamatan</label>
                            <select id="district" name="district" class="w-full px-3 py-2 text-xs md:text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Semua Kecamatan</option>
                                <?php foreach ($districts as $district): ?>
                                    <option value="<?= $district['id'] ?>"><?= htmlspecialchars($district['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label for="village" class="block text-xs md:text-sm font-medium text-gray-700 mb-1">Kelurahan</label>
                            <select id="village" name="village" class="w-full px-3 py-2 text-xs md:text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Semua Kelurahan</option>
                                <?php foreach ($villages as $village): ?>
                                    <option value="<?= $village['id'] ?>" data-district="<?= $village['district_id'] ?>">
                                        <?= htmlspecialchars($village['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="flex space-x-2 md:space-x-3 pt-1 md:pt-2">
                            <button type="button" id="applyFilter" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-xs md:text-sm font-medium py-2 px-3 md:px-4 rounded-md transition duration-200 flex items-center justify-center">
                                <i class="fas fa-filter mr-1 md:mr-2"></i> Terapkan
                            </button>
                            <button type="button" id="resetFilter" class="bg-gray-200 hover:bg-gray-300 text-gray-800 text-xs md:text-sm font-medium py-2 px-3 md:px-4 rounded-md transition duration-200 flex items-center justify-center">
                                <i class="fas fa-redo mr-1 md:mr-2"></i> Reset
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Legend Section -->
                <div class="mb-5 bg-gray-50 p-3 md:p-4 rounded-lg">
                    <h3 class="text-sm md:text-md font-medium mb-2 md:mb-3">Legenda</h3>
                    <div class="space-y-1 md:space-y-2">
                        <div class="flex items-center">
                            <div class="w-4 h-4 rounded-full bg-red-500 mr-2"></div>
                            <span class="text-xs md:text-sm">Tinggi (>70 cm)</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-4 h-4 rounded-full bg-yellow-500 mr-2"></div>
                            <span class="text-xs md:text-sm">Sedang (30-70 cm)</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-4 h-4 rounded-full bg-blue-500 mr-2"></div>
                            <span class="text-xs md:text-sm">Rendah (10-30 cm)</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-4 h-4 rounded-full bg-purple-500 mr-2"></div>
                            <span class="text-xs md:text-sm">Lokasi Anda</span>
                        </div>
                    </div>
                </div>
                
                <!-- Area List -->
                <div>
                    <div class="flex justify-between items-center mb-2 md:mb-3">
                        <h3 class="text-sm md:text-md font-medium">Daftar Wilayah Banjir</h3>
                        <span id="areaCount" class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full">
                            <?= count($flood_areas) ?> lokasi
                        </span>
                    </div>
                    <div class="area-list custom-scrollbar max-h-64 md:max-h-96 overflow-y-auto" id="areaList">
                        <?php foreach ($flood_areas as $area): 
                            $level_color = [
                                'low' => 'bg-blue-100 text-blue-800',
                                'medium' => 'bg-yellow-100 text-yellow-800',
                                'high' => 'bg-red-100 text-red-800'
                            ];
                            $location_name = ($area['village_name'] ?? '') . ($area['district_name'] ? ', ' . $area['district_name'] : '');
                        ?>
                        <div class="area-item p-2 md:p-3 mb-2 bg-white rounded-lg shadow-sm hover:shadow-md transition duration-200 cursor-pointer border-l-4 border-blue-500" 
                             data-id="<?= $area['id'] ?>" 
                             data-lat="<?= $area['latitude'] ?>" 
                             data-lng="<?= $area['longitude'] ?>">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <h3 class="font-medium text-sm md:text-base text-gray-800"><?= htmlspecialchars($area['area_name']) ?></h3>
                                    <p class="text-xs text-gray-600 truncate"><?= $location_name ?></p>
                                    <div class="flex items-center mt-1 md:mt-2">
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $level_color[$area['flood_level']] ?> mr-2">
                                            <?= ucfirst($area['flood_level']) ?>
                                        </span>
                                        <span class="text-xs text-gray-500">
                                            <?= date('d M Y', strtotime($area['reported_at'])) ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs md:text-sm font-semibold text-gray-700"><?= $area['water_height'] ?? '0' ?> cm</p>
                                    <p class="text-xs text-gray-500">RT/RW: <?= $area['rt'] ?? '-' ?>/<?= $area['rw'] ?? '-' ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Map Container -->
            <div class="w-full lg:w-3/4 relative">
                <!-- Map Controls -->
                <div class="absolute top-4 right-4 z-10 flex flex-col space-y-2">
                    <button id="locateMe" class="map-control p-2 rounded-full hover:bg-gray-50" 
                            title="Lokasi Saya">
                        <i class="fas fa-location-arrow text-blue-600"></i>
                    </button>
                    <button id="zoomIn" class="map-control p-2 rounded-full hover:bg-gray-50" 
                            title="Zoom In">
                        <i class="fas fa-plus text-blue-600"></i>
                    </button>
                    <button id="zoomOut" class="map-control p-2 rounded-full hover:bg-gray-50" 
                            title="Zoom Out">
                        <i class="fas fa-minus text-blue-600"></i>
                    </button>
                    <button id="toggleSidebar" class="map-control p-2 rounded-full hover:bg-gray-50 lg:hidden" 
                            title="Toggle Sidebar">
                        <i class="fas fa-layer-group text-blue-600"></i>
                    </button>
                </div>
                
                <!-- Current Location Info -->
                <div id="locationInfo" class="absolute bottom-4 left-4 z-10 info-card p-3 hidden max-w-xs">
                    <div class="flex items-center">
                        <i class="fas fa-map-marker-alt text-purple-500 mr-2"></i>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium truncate" id="currentLocationName">Loading...</p>
                            <p class="text-xs text-gray-600 truncate" id="currentLocationCoords"></p>
                        </div>
                        <button id="closeLocationInfo" class="ml-2 text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Loading Indicator -->
                <div id="mapLoading" class="absolute inset-0 z-20 bg-white bg-opacity-70 flex items-center justify-center hidden">
                    <div class="loader"></div>
                </div>
                
                <!-- The Map -->
                <div id="floodMap"></div>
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
    <!-- Leaflet MarkerCluster -->
    <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
    <!-- Leaflet Fullscreen -->
    <script src="https://unpkg.com/leaflet.fullscreen@2.4.0/Control.FullScreen.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet.fullscreen@2.4.0/Control.FullScreen.css" />
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Mobile menu toggle
        const mobileMenuButton = document.getElementById('mobileMenuButton');
        const mobileMenu = document.getElementById('mobile-menu');
        
        mobileMenuButton.addEventListener('click', function() {
            mobileMenu.classList.toggle('hidden');
            mobileMenu.classList.toggle('active');
        });

        // Inisialisasi peta dengan view Jakarta Timur
        const map = L.map('floodMap', {
            fullscreenControl: true,
            fullscreenControlOptions: {
                position: 'topleft'
            }
        }).setView([-6.225, 106.9], 12);

        // Tambahkan base layer (OpenStreetMap)
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);
        
        // Cluster marker untuk area banjir
        let markers = L.markerClusterGroup({
            spiderfyOnMaxZoom: true,
            showCoverageOnHover: false,
            zoomToBoundsOnClick: true,
            maxClusterRadius: 40,
            animate: true
        });
        
        let currentMarkers = {};
        let userLocationMarker = null;
        let userLocationCircle = null;
        
        // Data banjir dari PHP
        const floodAreas = <?= json_encode($flood_areas) ?>;
        
        // Fungsi untuk membuat custom marker icon
        function createMarkerIcon(level) {
            let className = 'custom-marker ';
            if (level === 'high') className += 'marker-high pulse';
            else if (level === 'medium') className += 'marker-medium';
            else className += 'marker-low';
            
            return L.divIcon({
                className: className,
                iconSize: [40, 40],
                html: level === 'high' ? '<i class="fas fa-exclamation"></i>' : 
                      (level === 'medium' ? '<i class="fas fa-exclamation"></i>' : '<i class="fas fa-water"></i>')
            });
        }
        
        // Fungsi untuk menambahkan marker ke peta
        function addMarkers(filteredAreas) {
            // Tampilkan loading indicator
            document.getElementById('mapLoading').classList.remove('hidden');
            
            // Hapus marker yang ada
            map.removeLayer(markers);
            markers = L.markerClusterGroup({
                spiderfyOnMaxZoom: true,
                showCoverageOnHover: false,
                zoomToBoundsOnClick: true,
                maxClusterRadius: 40,
                animate: true
            });
            currentMarkers = {};
            
            // Tambahkan marker baru
            filteredAreas.forEach(area => {
                const marker = L.marker([area.latitude, area.longitude], {
                    icon: createMarkerIcon(area.flood_level),
                    areaId: area.id,
                    riseOnHover: true
                });
                
                const locationName = (area.village_name ? area.village_name + ', ' : '') + 
                                    (area.district_name ? area.district_name : 'Lokasi tidak diketahui');
                
                // Format popup content
                const popupContent = `
                    <div class="p-2" style="min-width: 250px;">
                        <h3 class="font-bold text-lg mb-1">${area.area_name}</h3>
                        <div class="flex items-center mb-2">
                            <span class="px-2 py-1 rounded-full text-xs font-semibold ${area.flood_level === 'high' ? 'bg-red-100 text-red-800' : 
                              (area.flood_level === 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800')}">
                                ${area.flood_level.charAt(0).toUpperCase() + area.flood_level.slice(1)}
                            </span>
                            <span class="text-xs text-gray-500 ml-2">
                                ${new Date(area.reported_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })}
                            </span>
                        </div>
                        <div class="text-sm">
                            <p><span class="font-medium">Lokasi:</span> ${locationName}</p>
                            <p><span class="font-medium">Alamat:</span> ${area.location || '-'}</p>
                            <p><span class="font-medium">RT/RW:</span> ${area.rt || '-'}/${area.rw || '-'}</p>
                            <p><span class="font-medium">Ketinggian Air:</span> ${area.water_height || '-'} cm</p>
                            <p><span class="font-medium">Terdampak:</span> ${area.affected_people || '-'} jiwa</p>
                            ${area.description ? '<p class="mt-1"><span class="font-medium">Deskripsi:</span> ' + area.description + '</p>' : ''}
                        </div>
                    </div>
                `;
                
                marker.bindPopup(popupContent);
                markers.addLayer(marker);
                currentMarkers[area.id] = marker;
                
                // Animasi saat marker ditambahkan
                setTimeout(() => {
                    if (currentMarkers[area.id]) {
                        currentMarkers[area.id]._icon.style.transform = 'translate(-50%, -50%) scale(1)';
                    }
                }, 100);
            });
            
            map.addLayer(markers);
            
            // Update count
            document.getElementById('areaCount').textContent = filteredAreas.length + ' lokasi';
            document.getElementById('areaCount').className = `bg-${filteredAreas.length > 0 ? 'blue' : 'gray'}-100 text-${filteredAreas.length > 0 ? 'blue' : 'gray'}-800 text-xs px-2 py-1 rounded-full`;
            
            // Fit bounds jika ada marker
            if (filteredAreas.length > 0) {
                map.fitBounds(markers.getBounds(), {padding: [50, 50]});
            }
            
            // Update daftar wilayah
            updateAreaList(filteredAreas);
            
            // Sembunyikan loading indicator
            setTimeout(() => {
                document.getElementById('mapLoading').classList.add('hidden');
            }, 300);
        }
        
        // Fungsi untuk mengupdate dropdown kelurahan
        function updateVillageDropdown(selectedDistrictId) {
            const villageSelect = document.getElementById('village');
            
            // Simpan opsi yang dipilih sebelumnya
            const previousValue = villageSelect.value;
            
            // Reset dropdown kelurahan
            villageSelect.innerHTML = '<option value="">Semua Kelurahan</option>';
            
            // Tambahkan semua kelurahan jika tidak ada kecamatan dipilih
            if (!selectedDistrictId) {
                // Rebuild the village dropdown with all options
                <?php foreach ($villages as $village): ?>
                    villageSelect.innerHTML += `<option value="<?= $village['id'] ?>" data-district="<?= $village['district_id'] ?>">
                                                <?= htmlspecialchars($village['name']) ?>
                                              </option>`;
                <?php endforeach; ?>
            } else {
                // Filter kelurahan berdasarkan kecamatan yang dipilih
                <?php foreach ($villages as $village): ?>
                    if (<?= $village['district_id'] ?> == selectedDistrictId) {
                        villageSelect.innerHTML += `<option value="<?= $village['id'] ?>" data-district="<?= $village['district_id'] ?>">
                                                    <?= htmlspecialchars($village['name']) ?>
                                                  </option>`;
                    }
                <?php endforeach; ?>
            }
            
            // Coba pertahankan nilai yang dipilih sebelumnya jika masih ada
            if (villageSelect.querySelector(`option[value="${previousValue}"]`)) {
                villageSelect.value = previousValue;
            }
        }
        
        // Fungsi untuk update daftar wilayah berdasarkan filter
        function updateAreaList(filteredAreas) {
            const areaList = document.getElementById('areaList');
            const areaItems = Array.from(areaList.querySelectorAll('.area-item'));
            
            areaItems.forEach(item => {
                const areaId = parseInt(item.getAttribute('data-id'));
                const isVisible = filteredAreas.some(area => area.id == areaId);
                item.style.display = isVisible ? 'block' : 'none';
            });
        }
        
        // Fungsi untuk memfilter data
        function filterData() {
            const districtId = document.getElementById('district').value;
            const villageId = document.getElementById('village').value;
            
            let filteredAreas = floodAreas;
            
            // Filter berdasarkan kecamatan jika dipilih
            if (districtId) {
                filteredAreas = filteredAreas.filter(area => area.district_id == districtId);
            }
            
            // Filter tambahan berdasarkan kelurahan jika dipilih
            if (villageId) {
                filteredAreas = filteredAreas.filter(area => area.village_id == villageId);
            }
            
            addMarkers(filteredAreas);
        }
        
        // Event listener untuk perubahan kecamatan
        document.getElementById('district').addEventListener('change', function() {
            const selectedDistrictId = this.value;
            updateVillageDropdown(selectedDistrictId);
            
            // Reset pilihan kelurahan
            document.getElementById('village').value = '';
            
            // Jika hanya kecamatan yang dipilih, langsung filter
            if (selectedDistrictId) {
                filterData();
            } else {
                // Jika tidak ada kecamatan dipilih, tampilkan semua
                addMarkers(floodAreas);
            }
        });
        
        // Event listener untuk perubahan kelurahan
        document.getElementById('village').addEventListener('change', function() {
            filterData();
        });
        
        // Event listener untuk tombol filter
        document.getElementById('applyFilter').addEventListener('click', filterData);
        
        // Event listener untuk tombol reset - UPDATED VERSION
        document.getElementById('resetFilter').addEventListener('click', function() {
            // Reset dropdown values
            document.getElementById('district').value = '';
            document.getElementById('village').value = '';
            
            // Rebuild the village dropdown with all options
            updateVillageDropdown('');
            
            // Reset the map to show all markers
            addMarkers(floodAreas);
        });
        
        // Event listener untuk klik item daftar wilayah
        document.querySelectorAll('.area-item').forEach(item => {
            item.addEventListener('click', function() {
                const lat = parseFloat(this.getAttribute('data-lat'));
                const lng = parseFloat(this.getAttribute('data-lng'));
                const areaId = parseInt(this.getAttribute('data-id'));
                
                // Highlight item yang dipilih
                document.querySelectorAll('.area-item').forEach(i => {
                    i.classList.remove('border-blue-500', 'border-l-4');
                    i.classList.add('border-gray-200');
                });
                this.classList.remove('border-gray-200');
                this.classList.add('border-blue-500', 'border-l-4');
                
                // Scroll ke item yang dipilih
                this.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                
                // Focus ke marker yang dipilih
                if (currentMarkers[areaId]) {
                    map.setView([lat, lng], 15);
                    currentMarkers[areaId].openPopup();
                }
            });
        });
        
        // Toggle sidebar di mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('active');
            
            const toggleIcon = document.getElementById('sidebarToggle');
            toggleIcon.innerHTML = sidebar.classList.contains('active') ? 
                '<i class="fas fa-chevron-left text-gray-600"></i>' : 
                '<i class="fas fa-chevron-right text-gray-600"></i>';
        }
        
        document.getElementById('sidebarToggle').addEventListener('click', toggleSidebar);
        document.getElementById('toggleSidebar').addEventListener('click', toggleSidebar);
        
        // Zoom controls
        document.getElementById('zoomIn').addEventListener('click', function() {
            map.zoomIn();
        });
        
        document.getElementById('zoomOut').addEventListener('click', function() {
            map.zoomOut();
        });
        
        // Close location info
        document.getElementById('closeLocationInfo').addEventListener('click', function() {
            document.getElementById('locationInfo').classList.add('hidden');
        });
        
        // Lokasi pengguna
        document.getElementById('locateMe').addEventListener('click', function() {
            if (navigator.geolocation) {
                // Tampilkan loading
                const locateBtn = document.getElementById('locateMe');
                const originalIcon = locateBtn.innerHTML;
                locateBtn.innerHTML = '<div class="loader" style="width: 16px; height: 16px; border-width: 2px;"></div>';
                
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        const accuracy = position.coords.accuracy;
                        
                        // Hapus marker lama jika ada
                        if (userLocationMarker) {
                            map.removeLayer(userLocationMarker);
                            map.removeLayer(userLocationCircle);
                        }
                        
                        // Tambahkan marker lokasi pengguna
                        userLocationMarker = L.marker([lat, lng], {
                            icon: L.divIcon({
                                className: 'custom-marker marker-user',
                                html: '<i class="fas fa-user"></i>',
                                iconSize: [40, 40]
                            }),
                            zIndexOffset: 1000
                        }).addTo(map);
                        
                        // Tambahkan circle untuk akurasi
                        userLocationCircle = L.circle([lat, lng], {
                            radius: accuracy,
                            color: '#8b5cf6',
                            fillColor: '#8b5cf6',
                            fillOpacity: 0.2
                        }).addTo(map);
                        
                        // Update info lokasi
                        document.getElementById('locationInfo').classList.remove('hidden');
                        document.getElementById('currentLocationCoords').textContent = 
                            `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
                        
                        // Dapatkan nama lokasi
                        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                            .then(response => response.json())
                            .then(data => {
                                if (data.display_name) {
                                    document.getElementById('currentLocationName').textContent = 
                                        data.display_name.split(',')[0];
                                }
                            })
                            .finally(() => {
                                // Kembalikan icon asli
                                locateBtn.innerHTML = originalIcon;
                            });
                        
                        // Zoom ke lokasi pengguna
                        map.setView([lat, lng], 15);
                    },
                    function(error) {
                        alert("Gagal mendapatkan lokasi: " + error.message);
                        // Kembalikan icon asli
                        locateBtn.innerHTML = originalIcon;
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000
                    }
                );
            } else {
                alert("Browser tidak mendukung geolokasi");
            }
        });
        
        // Tampilkan koordinat saat klik peta
        map.on('click', function(e) {
            const { lat, lng } = e.latlng;
            document.getElementById('locationInfo').classList.remove('hidden');
            document.getElementById('currentLocationCoords').textContent = 
                `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
            
            // Dapatkan nama lokasi
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                .then(response => response.json())
                .then(data => {
                    if (data.display_name) {
                        document.getElementById('currentLocationName').textContent = 
                            data.display_name.split(',')[0];
                    }
                });
        });
        
        // Inisialisasi pertama kali
        updateVillageDropdown('');
        addMarkers(floodAreas);
        
        // Handle window resize
        window.addEventListener('resize', function() {
            map.invalidateSize();
        });
    });
    </script>
</body>
</html>