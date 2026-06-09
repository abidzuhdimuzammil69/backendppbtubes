<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['bill_id'])) {
    echo json_encode(['success' => false, 'message' => 'Bill ID required']);
    exit;
}

$billId = $data['bill_id'];

// Cek apakah user adalah pembuat bill
$stmt = $pdo->prepare("SELECT created_by FROM bills WHERE id = ?");
$stmt->execute([$billId]);
$bill = $stmt->fetch();

if (!$bill) {
    echo json_encode(['success' => false, 'message' => 'Bill not found']);
    exit;
}

if ($bill['created_by'] != $userId) {
    echo json_encode(['success' => false, 'message' => 'Only bill creator can delete bill']);
    exit;
}

// Hapus bill (cascade akan menghapus bill_splits)
$stmt = $pdo->prepare("DELETE FROM bills WHERE id = ?");
$result = $stmt->execute([$billId]);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Bill deleted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete bill']);
}
?>