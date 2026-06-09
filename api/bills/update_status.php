<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['bill_split_id']) || !isset($data['status'])) {
    echo json_encode(['success' => false, 'message' => 'Bill split ID and status required']);
    exit;
}

$billSplitId = intval($data['bill_split_id']);
$newStatus = $data['status'];

// Validasi status
if (!in_array($newStatus, ['pending', 'paid'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status value']);
    exit;
}

// Cek apakah user adalah admin (pembuat bill)
$stmt = $pdo->prepare("
    SELECT 
        b.created_by as admin_id,
        bs.user_id as member_id,
        b.title,
        bs.amount,
        u.name as member_name
    FROM bill_splits bs
    JOIN bills b ON bs.bill_id = b.id
    JOIN users u ON bs.user_id = u.id
    WHERE bs.id = ?
");
$stmt->execute([$billSplitId]);
$billSplit = $stmt->fetch();

if (!$billSplit) {
    echo json_encode(['success' => false, 'message' => 'Bill split not found']);
    exit;
}

// Cek apakah user yang login adalah pembuat bill (admin)
if ($billSplit['admin_id'] != $userId) {
    echo json_encode(['success' => false, 'message' => 'Only bill creator (admin) can update status']);
    exit;
}

// Update status
$stmt = $pdo->prepare("
    UPDATE bill_splits 
    SET status = ?,
        paid_at = CASE WHEN ? = 'paid' THEN NOW() ELSE NULL END,
        confirmed_at = CASE WHEN ? = 'paid' THEN NOW() ELSE NULL END
    WHERE id = ?
");
$result = $stmt->execute([$newStatus, $newStatus, $newStatus, $billSplitId]);

if ($result) {
    // Buat notifikasi untuk anggota
    if ($newStatus == 'paid') {
        $message = "✅ Admin telah mengkonfirmasi pembayaran tagihan \"{$billSplit['title']}\" Anda sebesar Rp " . number_format($billSplit['amount'], 0, ',', '.');
    } else {
        $message = "⚠️ Admin membatalkan konfirmasi pembayaran tagihan \"{$billSplit['title']}\" Anda sebesar Rp " . number_format($billSplit['amount'], 0, ',', '.');
    }
    
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->execute([$billSplit['member_id'], $message]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Status updated successfully',
        'new_status' => $newStatus
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update status']);
}
?>