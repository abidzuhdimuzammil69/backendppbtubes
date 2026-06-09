<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT 
        bs.id as bill_split_id,
        b.id as bill_id,
        b.title,
        CAST(b.total_amount AS DECIMAL(15,2)) as total_amount,
        b.split_type,
        CAST(bs.amount AS DECIMAL(15,2)) as amount,
        bs.status,
        bg.name as group_name,
        u.name as created_by_name,
        b.created_at
    FROM bill_splits bs
    JOIN bills b ON bs.bill_id = b.id
    JOIN bill_groups bg ON b.group_id = bg.id
    JOIN users u ON b.created_by = u.id
    WHERE bs.user_id = ?
    ORDER BY b.created_at DESC
");
$stmt->execute([$userId]);
$bills = $stmt->fetchAll();

// Pastikan amount dan total_amount adalah angka
foreach ($bills as &$bill) {
    $bill['total_amount'] = floatval($bill['total_amount']);
    $bill['amount'] = floatval($bill['amount']);
}

echo json_encode(['success' => true, 'bills' => $bills]);
?>