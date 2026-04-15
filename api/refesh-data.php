<?php
header('Content-Type: application/json');
require_once '../includes/config.php';

try {
    // Gunakan prepared statement
    $stmt = $pdo->prepare("SELECT 
        MAX(updated_at) as last_update,
        COUNT(*) as total_areas,
        SUM(CASE WHEN flood_level = 'high' THEN 1 ELSE 0 END) as high_areas
    FROM flood_areas");
    
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result) {
        throw new Exception("No data found");
    }
    
    $last_update = strtotime($result['last_update']);
    $current_time = time();
    $is_updated = ($last_update > ($current_time - 300)); // 5 menit
    
    // Tambahkan header CORS
    header('Access-Control-Allow-Origin: *');
    echo json_encode([
        'success' => true,
        'updated' => $is_updated,
        'last_update' => $result['last_update'],
        'current_time' => date('Y-m-d H:i:s', $current_time),
        'total_areas' => (int)$result['total_areas'],
        'high_areas' => (int)$result['high_areas'],
        'next_check' => date('Y-m-d H:i:s', $current_time + 300) // Waktu check berikutnya
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error',
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Application error',
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>