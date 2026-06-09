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
    echo json_encode(['success' => false, 'message' => 'Only group admin can delete group']);
    exit;
}

// Hapus grup (cascade akan menghapus member, bills, bill_splits)
$stmt = $pdo->prepare("DELETE FROM bill_groups WHERE id = ?");
$result = $stmt->execute([$groupId]);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Group deleted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete group']);
}
?>