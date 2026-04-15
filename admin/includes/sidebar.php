<?php defined('BASE_URL') or exit('No direct script access allowed'); ?>
<nav class="bg-blue-800 text-white w-64 px-4 py-8 flex-shrink-0">
    <div class="text-center mb-8">
        <h1 class="text-xl font-bold">Flood Monitoring</h1>
        <p class="text-sm text-blue-200">Jakarta Timur</p>
    </div>
    
    <ul class="space-y-2">
        <li>
            
            <a href="index.php" class="block px-4 py-2 rounded-md flex items-center <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'bg-blue-700' : 'hover:bg-blue-700' ?>">
                <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="flood-areas.php" class="block px-4 py-2 rounded-md flex items-center <?= basename($_SERVER['PHP_SELF']) === 'flood-areas.php' ? 'bg-blue-700' : 'hover:bg-blue-700' ?>">
                <i class="fas fa-map-marked-alt mr-2"></i> Area Banjir
            </a>
        </li>
        <a href="reports.php" class="block px-4 py-2 rounded-md flex items-center <?= basename($_SERVER['SCRIPT_NAME']) === 'reports.php' ? 'bg-blue-700' : 'hover:bg-blue-700' ?>">
        <i class="fas fa-flag mr-2"></i> Laporan Banjir
        <?php if ($new_reports > 0): ?>
            <span class="ml-auto bg-red-500 text-white text-xs px-2 py-1 rounded-full">
                <?= $new_reports ?>
            </span>
        <?php endif; ?>
    </a>
        <li>
            <a href="users.php" class="block px-4 py-2 rounded-md flex items-center <?= basename($_SERVER['PHP_SELF']) === 'users.php' ? 'bg-blue-700' : 'hover:bg-blue-700' ?>">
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