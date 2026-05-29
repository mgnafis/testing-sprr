<?php
session_start();
header('Content-Type: application/json');

require_once '../../config/database.php';
$db = Database::getInstance();
$pdo = $db->getConnection();

$stmt = $pdo->query("SELECT COUNT(*) as currently_taking FROM exam_sessions WHERE status = 'ongoing'");
$data = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'currently_taking' => $data['currently_taking'] ?? 0
]);
