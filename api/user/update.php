<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$updateFields = [];
$params = [];

if (isset($data['name']) && !empty($data['name'])) {
    $updateFields[] = "name = ?";
    $params[] = $data['name'];
}

if (isset($data['password']) && !empty($data['password'])) {
    $updateFields[] = "password = ?";
    $params[] = $data['password'];
}

if (empty($updateFields)) {
    echo json_encode(['success' => false, 'message' => 'No fields to update']);
    exit;
}

$params[] = $userId;
$sql = "UPDATE users SET " . implode(", ", $updateFields) . " WHERE id = ?";
$stmt = $pdo->prepare($sql);
$result = $stmt->execute($params);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
}
?>