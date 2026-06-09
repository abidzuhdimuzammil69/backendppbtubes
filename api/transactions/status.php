<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get payments made by user (piutang)
$stmt = $pdo->prepare("
    SELECT 
        bs.id,
        b.title,
        bs.amount,
        bs.status,
        bs.paid_at,
        u.name as to_user,
        CASE WHEN bs.status = 'paid' THEN 1 ELSE 0 END as is_completed
    FROM bill_splits bs
    JOIN bills b ON bs.bill_id = b.id
    JOIN users u ON b.created_by = u.id
    WHERE bs.user_id = ?
    ORDER BY bs.paid_at DESC
");
$stmt->execute([$userId]);
$payments = $stmt->fetchAll();

echo json_encode(['success' => true, 'payments' => $payments]);
?>