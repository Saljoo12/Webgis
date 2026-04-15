<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$stmt = $pdo->query("SELECT COUNT(*) as new_reports FROM flood_reports WHERE status = 'pending'");
$result = $stmt->fetch();

echo json_encode([
    'new_reports' => $result['new_reports']
]);
?>