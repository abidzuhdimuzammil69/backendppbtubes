<?php
require_once '../../config/database.php';

// Ambil user ID dari header
$userId = getUserId();

// Debug: tulis ke log error PHP
error_log("========== CREATE GROUP ==========");
error_log("User ID: " . ($userId ?? 'NULL'));

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized - User ID not found in header']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
error_log("Request data: " . print_r($data, true));

if (!isset($data['name']) || empty($data['name'])) {
    echo json_encode(['success' => false, 'message' => 'Group name required']);
    exit;
}

$name = $data['name'];
$description = $data['description'] ?? '';

$pdo->beginTransaction();

try {
    // Create group
    $stmt = $pdo->prepare("INSERT INTO bill_groups (name, description, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$name, $description, $userId]);
    $groupId = $pdo->lastInsertId();
    
    // Add creator as member
    $stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
    $stmt->execute([$groupId, $userId]);
    
    $pdo->commit();
    
    error_log("✅ Group created successfully. ID: " . $groupId);
    echo json_encode(['success' => true, 'message' => 'Group created successfully', 'group_id' => $groupId]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("❌ Failed to create group: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to create group: ' . $e->getMessage()]);
}
?>