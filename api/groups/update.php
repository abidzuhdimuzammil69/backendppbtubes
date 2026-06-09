<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['group_id'])) {
    echo json_encode(['success' => false, 'message' => 'Group ID required']);
    exit;
}

$groupId = $data['group_id'];

// Cek apakah user adalah admin grup
$stmt = $pdo->prepare("SELECT created_by FROM bill_groups WHERE id = ?");
$stmt->execute([$groupId]);
$group = $stmt->fetch();

if (!$group) {
    echo json_encode(['success' => false, 'message' => 'Group not found']);
    exit;
}

if ($group['created_by'] != $userId) {
    echo json_encode(['success' => false, 'message' => 'Only group admin can update group']);
    exit;
}

$updateFields = [];
$params = [];

if (isset($data['name']) && !empty($data['name'])) {
    $updateFields[] = "name = ?";
    $params[] = $data['name'];
}

if (isset($data['description'])) {
    $updateFields[] = "description = ?";
    $params[] = $data['description'];
}

if (empty($updateFields)) {
    echo json_encode(['success' => false, 'message' => 'No fields to update']);
    exit;
}

$params[] = $groupId;
$sql = "UPDATE bill_groups SET " . implode(", ", $updateFields) . " WHERE id = ?";
$stmt = $pdo->prepare($sql);
$result = $stmt->execute($params);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Group updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update group']);
}
?>