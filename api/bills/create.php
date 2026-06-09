<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['group_id']) || !isset($data['title']) || !isset($data['total_amount'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO bills (group_id, created_by, title, total_amount, split_type) VALUES (?, ?, ?, ?, 'equal')");
$result = $stmt->execute([$data['group_id'], $userId, $data['title'], $data['total_amount']]);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Bill created', 'bill_id' => $pdo->lastInsertId()]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to create bill']);
}
?>