<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get all transactions (both debt and credit)
$stmt = $pdo->prepare("
    SELECT 
        'debt' as type,
        b.title,
        bg.name as group_name,
        bs.amount,
        bs.status,
        bs.paid_at as transaction_date,
        u.name as other_party
    FROM bill_splits bs
    JOIN bills b ON bs.bill_id = b.id
    JOIN bill_groups bg ON b.group_id = bg.id
    JOIN users u ON b.created_by = u.id
    WHERE bs.user_id = ?
    
    UNION ALL
    
    SELECT 
        'credit' as type,
        b.title,
        bg.name as group_name,
        bs.amount,
        bs.status,
        bs.paid_at as transaction_date,
        u.name as other_party
    FROM bill_splits bs
    JOIN bills b ON bs.bill_id = b.id
    JOIN bill_groups bg ON b.group_id = bg.id
    JOIN users u ON bs.user_id = u.id
    WHERE b.created_by = ? AND bs.user_id != ?
    
    ORDER BY transaction_date DESC
    LIMIT 50
");
$stmt->execute([$userId, $userId, $userId]);
$history = $stmt->fetchAll();

echo json_encode(['success' => true, 'history' => $history]);
?>