<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['bill_split_id'])) {
    echo json_encode(['success' => false, 'message' => 'Bill split ID required']);
    exit;
}

$billSplitId = $data['bill_split_id'];

// Check if bill split exists and belongs to user
$stmt = $pdo->prepare("
    SELECT bs.*, b.title, b.created_by 
    FROM bill_splits bs
    JOIN bills b ON bs.bill_id = b.id
    WHERE bs.id = ? AND bs.user_id = ? AND bs.status = 'pending'
");
$stmt->execute([$billSplitId, $userId]);
$billSplit = $stmt->fetch();

if (!$billSplit) {
    echo json_encode(['success' => false, 'message' => 'Bill split not found or already paid']);
    exit;
}

// Update status
$stmt = $pdo->prepare("
    UPDATE bill_splits 
    SET status = 'paid', paid_at = NOW(), confirmed_at = NOW() 
    WHERE id = ?
");
$result = $stmt->execute([$billSplitId]);

if ($result) {
    // Notify bill creator
    $notifStmt = $pdo->prepare("
        INSERT INTO notifications (user_id, message) 
        VALUES (?, CONCAT('Pembayaran untuk \"', ?, '\" sebesar Rp', FORMAT(?, 0), ' telah dikonfirmasi'))
    ");
    $notifStmt->execute([$billSplit['created_by'], $billSplit['title'], $billSplit['amount']]);
    
    echo json_encode(['success' => true, 'message' => 'Payment confirmed']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to confirm payment']);
}
?>