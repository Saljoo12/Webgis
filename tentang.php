<?php require_once 'includes/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang - Sistem Pemantauan Banjir Jakarta Timur</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
        }
        .feature-card {
            transition: all 0.3s ease;
            border-left: 4px solid #3b82f6;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        .developer-card {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            transition: all 0.3s ease;
        }
        .developer-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .flood-illustration {
            background-image: url('logo_banjir.png');
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
            min-height: 300px;
        }
        .timeline {
            position: relative;
            padding-left: 50px;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 20px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #3b82f6;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 30px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -38px;
            top: 5px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #3b82f6;
            border: 4px solid #bfdbfe;
        }
        .stats-card {
            transition: all 0.3s ease;
        }
        .stats-card:hover {
            transform: scale(1.05);
        }
        .animate-float {
            animation: float 3s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        /* Mobile menu styles */
        #mobile-menu-btn {
            display: none;
        }
        @media (max-width: 768px) {
            #mobile-menu-btn {
                display: block;
            }
            nav ul {
                display: none;
            }
            #mobile-menu {
                display: none;
            }
            #mobile-menu.active {
                display: block;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-blue-800 text-white shadow-md">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold">Sistem Pemantauan Banjir</h1>
                    <p class="text-blue-200 text-sm">Wilayah Jakarta Timur</p>
                </div>
                <button id="mobile-menu-btn" class="md:hidden text-white focus:outline-none">
                    <i class="fas fa-bars text-2xl"></i>
                </button>
                <nav class="hidden md:block">
                    <ul class="flex space-x-4">
                        <li><a href="index.php" class="hover:text-blue-300"><i class="fas fa-home mr-1"></i> Beranda</a></li>
                        <li><a href="tentang.php" class="hover:text-blue-300"><i class="fas fa-info-circle mr-1"></i> Tentang</a></li>
                        <li><a href="kontak.php" class="hover:text-blue-300"><i class="fas fa-envelope mr-1"></i> Kontak</a></li>
                    </ul>
                </nav>
            </div>
        </div>
        
        <!-- Mobile Menu -->
        <div class="md:hidden hidden bg-blue-700 px-4 py-2" id="mobile-menu">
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
    
    <!-- Hero Section -->
    <section class="gradient-bg text-white py-12 md:py-20">
        <div class="container mx-auto px-4 text-center">
            <h1 class="text-3xl md:text-5xl font-bold mb-6">Tentang Sistem Pemantauan Banjir</h1>
            <p class="text-lg md:text-2xl max-w-3xl mx-auto mb-8">Solusi modern berbasis geografis untuk mitigasi bencana banjir di Jakarta Timur</p>
            <div class="animate-float inline-block">
            </div>
        </div>
    </section>
    
    <!-- Main Content -->
    <main class="container mx-auto px-4 py-8 md:py-12">
        <div class="max-w-6xl mx-auto">
            <!-- About System Section -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8 md:mb-16">
                <div class="md:flex">
                    <div class="md:w-1/2 p-6 md:p-12 bg-blue-50">
                        <h2 class="text-xl md:text-2xl font-bold text-blue-800 mb-4">Sistem Pemantauan Banjir Digital</h2>
                        <p class="text-gray-700 mb-6 text-sm md:text-base">Website ini dikembangkan sebagai solusi inovatif untuk memantau dan melaporkan kondisi banjir secara real-time di wilayah Jakarta Timur. Sistem ini membantu warga, pemerintah daerah, dan tim penanggulangan bencana dalam mengambil keputusan cepat saat terjadi bencana banjir.</p>
                        
                        <div class="grid grid-cols-2 gap-4 mb-6">
                            <div class="stats-card bg-white p-4 rounded-lg shadow-sm text-center">
                                <div class="text-blue-600 text-2xl md:text-3xl mb-2">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <h3 class="font-semibold text-sm md:text-base">10 Kecamatan</h3>
                                <p class="text-xs md:text-sm text-gray-600">Cakupan Wilayah</p>
                            </div>
                            <div class="stats-card bg-white p-4 rounded-lg shadow-sm text-center">
                                <div class="text-blue-600 text-2xl md:text-3xl mb-2">
                                    <i class="fas fa-home"></i>
                                </div>
                                <h3 class="font-semibold text-sm md:text-base">62 Kelurahan</h3>
                                <p class="text-xs md:text-sm text-gray-600">Area Pemantauan</p>
                            </div>
                        </div>
                        
                        <div class="flex items-center bg-blue-100 p-3 rounded-lg">
                            <div class="bg-blue-600 text-white p-2 rounded-full mr-3 md:mr-4">
                                <i class="fas fa-lightbulb"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-sm md:text-base">Visi Kami</h3>
                                <p class="text-xs md:text-sm text-gray-700">Pemantauan dampak banjir di wilayah jakarta timur yang akurat dan responsif</p>
                            </div>
                        </div>
                    </div>
                    <div class="md:w-1/2 flood-illustration min-h-64 md:min-h-full">
                        <!-- Ilustrasi banjir akan muncul sebagai background -->
                    </div>
                </div>
            </div>
            
            <!-- Features Section -->
            <div class="mb-8 md:mb-16">
                <h2 class="text-xl md:text-2xl font-bold text-center text-gray-800 mb-2">Fitur Unggulan Sistem</h2>
                <p class="text-gray-600 text-center max-w-2xl mx-auto mb-6 md:mb-8 text-sm md:text-base">Platform kami dilengkapi dengan berbagai fitur canggih untuk pemantauan banjir yang efektif</p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
                    <div class="feature-card bg-white p-4 md:p-6 rounded-lg shadow-sm">
                        <div class="text-blue-600 mb-3 md:mb-4">
                            <i class="fas fa-map-marked-alt text-2xl md:text-3xl"></i>
                        </div>
                        <h3 class="text-lg md:text-xl font-semibold mb-2">Pemetaan Real-time</h3>
                        <p class="text-gray-600 text-sm md:text-base">Pantau lokasi banjir secara langsung dengan peta interaktif yang selalu diperbarui setiap data banjir yang masuk.</p>
                    </div>
                    
                    <div class="feature-card bg-white p-4 md:p-6 rounded-lg shadow-sm">
                        <div class="text-blue-600 mb-3 md:mb-4">
                            <i class="fas fa-chart-line text-2xl md:text-3xl"></i>
                        </div>
                        <h3 class="text-lg md:text-xl font-semibold mb-2">Klasifikasi Cerdas</h3>
                        <p class="text-gray-600 text-sm md:text-base">Sistem otomatis mengklasifikasikan banjir menjadi 3 level: rendah (10-30cm), sedang (30-70cm), dan tinggi (>70cm).</p>
                    </div>
                    
                    <div class="feature-card bg-white p-4 md:p-6 rounded-lg shadow-sm">
                        <div class="text-blue-600 mb-3 md:mb-4">
                            <i class="fas fa-bell text-2xl md:text-3xl"></i>
                        </div>
                        <h3 class="text-lg md:text-xl font-semibold mb-2">Pelaporan Cepat</h3>
                        <p class="text-gray-600 text-sm md:text-base">Warga dapat melaporkan kondisi banjir langsung melalui platform dengan mudah, dilengkapi foto dan lokasi GPS.</p>
                    </div>
                    
                    <div class="feature-card bg-white p-4 md:p-6 rounded-lg shadow-sm">
                        <div class="text-blue-600 mb-3 md:mb-4">
                            <i class="fas fa-filter text-2xl md:text-3xl"></i>
                        </div>
                        <h3 class="text-lg md:text-xl font-semibold mb-2">Filter Canggih</h3>
                        <p class="text-gray-600 text-sm md:text-base">Temukan informasi banjir berdasarkan kecamatan dan kelurahan</p>
                    </div>
                    
                    <div class="feature-card bg-white p-4 md:p-6 rounded-lg shadow-sm">
                        <div class="text-blue-600 mb-3 md:mb-4">
                            <i class="fas fa-database text-2xl md:text-3xl"></i>
                        </div>
                        <h3 class="text-lg md:text-xl font-semibold mb-2">Data Historis</h3>
                        <p class="text-gray-600 text-sm md:text-base">Rekam jejak data banjir untuk analisis pola dan perencanaan mitigasi jangka panjang.</p>
                    </div>
                </div>
            </div>
            
            <!-- Technology Stack -->
            <div class="mb-8 md:mb-16 bg-white p-6 md:p-8 rounded-xl shadow-lg">
                <h2 class="text-xl md:text-2xl font-bold text-center text-gray-800 mb-6 md:mb-8">Teknologi yang Digunakan</h2>
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6 text-center">
                    <div class="p-3 md:p-4">
                        <div class="bg-blue-50 p-4 md:p-6 rounded-full inline-block mb-2 md:mb-3">
                            <i class="fab fa-php text-3xl md:text-4xl text-blue-600"></i>
                        </div>
                        <h3 class="font-semibold text-sm md:text-base">PHP</h3>
                        <p class="text-xs md:text-sm text-gray-600">Backend Processing</p>
                    </div>
                    
                    <div class="p-3 md:p-4">
                        <div class="bg-blue-50 p-4 md:p-6 rounded-full inline-block mb-2 md:mb-3">
                            <i class="fab fa-js text-3xl md:text-4xl text-yellow-500"></i>
                        </div>
                        <h3 class="font-semibold text-sm md:text-base">JavaScript</h3>
                        <p class="text-xs md:text-sm text-gray-600">Frontend Interactivity</p>
                    </div>
                    
                    <div class="p-3 md:p-4">
                        <div class="bg-blue-50 p-4 md:p-6 rounded-full inline-block mb-2 md:mb-3">
                            <i class="fas fa-database text-3xl md:text-4xl text-blue-400"></i>
                        </div>
                        <h3 class="font-semibold text-sm md:text-base">MySQL</h3>
                        <p class="text-xs md:text-sm text-gray-600">Database System</p>
                    </div>
                    
                    <div class="p-3 md:p-4">
                        <div class="bg-blue-50 p-4 md:p-6 rounded-full inline-block mb-2 md:mb-3">
                            <i class="fas fa-map text-3xl md:text-4xl text-green-600"></i>
                        </div>
                        <h3 class="font-semibold text-sm md:text-base">Leaflet.js</h3>
                        <p class="text-xs md:text-sm text-gray-600">Mapping Library</p>
                    </div>
                    
                    <div class="p-3 md:p-4">
                        <div class="bg-blue-50 p-4 md:p-6 rounded-full inline-block mb-2 md:mb-3">
                            <i class="fab fa-css3-alt text-3xl md:text-4xl text-blue-500"></i>
                        </div>
                        <h3 class="font-semibold text-sm md:text-base">Tailwind CSS</h3>
                        <p class="text-xs md:text-sm text-gray-600">UI Framework</p>
                    </div>
                    
                    <div class="p-3 md:p-4">
                        <div class="bg-blue-50 p-4 md:p-6 rounded-full inline-block mb-2 md:mb-3">
                            <i class="fab fa-github text-3xl md:text-4xl text-gray-800"></i>
                        </div>
                        <h3 class="font-semibold text-sm md:text-base">GitHub</h3>
                        <p class="text-xs md:text-sm text-gray-600">Version Control</p>
                    </div>
                    
                    <div class="p-3 md:p-4">
                        <div class="bg-blue-50 p-4 md:p-6 rounded-full inline-block mb-2 md:mb-3">
                            <i class="fas fa-server text-3xl md:text-4xl text-purple-600"></i>
                        </div>
                        <h3 class="font-semibold text-sm md:text-base">Apache</h3>
                        <p class="text-xs md:text-sm text-gray-600">Web Server</p>
                    </div>
                    
                    <div class="p-3 md:p-4">
                        <div class="bg-blue-50 p-4 md:p-6 rounded-full inline-block mb-2 md:mb-3">
                            <i class="fas fa-cloud text-3xl md:text-4xl text-blue-300"></i>
                        </div>
                        <h3 class="font-semibold text-sm md:text-base">OpenStreetMap</h3>
                        <p class="text-xs md:text-sm text-gray-600">Map Data</p>
                    </div>
                </div>
            </div>
            
            <!-- Developers Section -->
            <div class="mb-8 md:mb-16">
                <h2 class="text-xl md:text-2xl font-bold text-center text-gray-800 mb-2">Tim Pengembang</h2>
                <p class="text-gray-600 text-center max-w-2xl mx-auto mb-6 md:mb-8 text-sm md:text-base">Dibangun dengan dedikasi oleh tim yang berkomitmen untuk mitigasi bencana</p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
                    <div class="developer-card p-4 md:p-6 rounded-lg border border-gray-200">
                        <div class="flex items-center mb-3 md:mb-4">
                            <div class="bg-blue-100 text-blue-800 w-10 h-10 md:w-12 md:h-12 rounded-full flex items-center justify-center mr-3 md:mr-4">
                                <i class="fas fa-user text-lg md:text-xl"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-base md:text-lg">Faizal Sal Sabila</h3>
                                <p class="text-xs md:text-sm text-gray-600">Pengembang</p>
                            </div>
                        </div>
                        <p class="text-gray-600 text-xs md:text-sm mb-3 md:mb-4">Bertanggung jawab atas arsitektur sistem, pengembangan backend, dan integrasi peta.</p>
                        <div class="flex space-x-2 md:space-x-3">
                            <a href="https://github.com/Saljoo12" target="_blank" class="text-blue-600 hover:text-blue-800" title="GitHub">
                                <i class="fab fa-github"></i>
                            </a>
                        </div>
                    </div>
                    
                    <div class="developer-card p-4 md:p-6 rounded-lg border border-gray-200">
                        <div class="flex items-center mb-3 md:mb-4">
                            <div class="bg-blue-100 text-blue-800 w-10 h-10 md:w-12 md:h-12 rounded-full flex items-center justify-center mr-3 md:mr-4">
                                <i class="fas fa-users text-lg md:text-xl"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-base md:text-lg">Tim Respon Banjir</h3>
                                <p class="text-xs md:text-sm text-gray-600">Pengumpulan Data</p>
                            </div>
                        </div>
                        <p class="text-gray-600 text-xs md:text-sm mb-3 md:mb-4">Berkontribusi dalam pengumpulan data lapangan dan validasi laporan.</p>
                        <div class="flex space-x-2 md:space-x-3">
                            <a href="#" class="text-blue-600 hover:text-blue-800" title="Website">
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- CTA Section -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-xl p-6 md:p-12 text-center text-white">
                <h2 class="text-xl md:text-3xl font-bold mb-3 md:mb-4">Siap Menggunakan Sistem Kami?</h2>
                <p class="mb-4 md:mb-6 max-w-2xl mx-auto text-blue-100 text-sm md:text-base">Bergabunglah dengan warga Jakarta Timur yang telah menggunakan sistem ini untuk memantau dan melaporkan kondisi banjir.</p>
                <div class="flex flex-col sm:flex-row justify-center gap-3 md:gap-4">
                    <a href="map.php" class="bg-white text-blue-800 font-semibold px-4 py-2 md:px-6 md:py-3 rounded-lg hover:bg-blue-100 transition duration-300 shadow-lg text-sm md:text-base">
                        <i class="fas fa-map-marked-alt mr-2"></i> Lihat Peta Banjir
                    </a>
                    <a href="kontak.php" class="bg-transparent border-2 border-white text-white font-semibold px-4 py-2 md:px-6 md:py-3 rounded-lg hover:bg-white hover:text-blue-800 transition duration-300 shadow-lg text-sm md:text-base">
                        <i class="fas fa-exclamation-triangle mr-2"></i> Laporkan Banjir
                    </a>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-6 md:py-8">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="mb-4 md:mb-0">
                    <h3 class="text-lg md:text-xl font-bold">Sistem Pemantauan Banjir</h3>
                    <p class="text-gray-400 text-sm md:text-base">Wilayah Jakarta Timur</p>
                </div>
                <div class="flex space-x-4">
                </div>
            </div>
            <div class="border-t border-gray-700 mt-4 md:mt-6 pt-4 md:pt-6 text-center text-gray-400 text-xs md:text-sm">
                <p>&copy; <?php echo date('Y'); ?> Sistem Pemantauan Banjir Jakarta Timur. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
        document.getElementById('mobile-menu-btn').addEventListener('click', function() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
            menu.classList.toggle('active');
        });
    </script>
</body>
</html>