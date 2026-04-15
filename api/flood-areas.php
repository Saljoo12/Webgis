<?php
header('Content-Type: application/json');
require_once '../includes/config.php';

try {
    $stmt = $pdo->query("SELECT * FROM flood_areas WHERE status = 'active'");
    $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($areas);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal mengambil data area banjir']);
}
?>