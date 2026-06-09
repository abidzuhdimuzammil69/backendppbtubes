<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Total debt (user owes others)
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(CAST(amount AS DECIMAL(15,2))), 0) as total_debt
    FROM bill_splits bs
    WHERE bs.user_id = ? AND bs.status = 'pending'
");
$stmt->execute([$userId]);
$totalDebt = floatval($stmt->fetch()['total_debt']);

// Total credit (others owe user)
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(CAST(bs.amount AS DECIMAL(15,2))), 0) as total_credit
    FROM bill_splits bs
    JOIN bills b ON bs.bill_id = b.id
    WHERE b.created_by = ? AND bs.user_id != ? AND bs.status = 'pending'
");
$stmt->execute([$userId, $userId]);
$totalCredit = floatval($stmt->fetch()['total_credit']);

// Recent transactions
$stmt = $pdo->prepare("
    SELECT 
        b.title,
        bg.name as group_name,
        CAST(bs.amount AS DECIMAL(15,2)) as amount,
        CASE 
            WHEN bs.user_id = ? AND bs.status = 'pending' THEN 'debt'
            WHEN b.created_by = ? AND bs.user_id != ? AND bs.status = 'pending' THEN 'credit'
            ELSE 'settled'
        END as type,
        b.created_at
    FROM bill_splits bs
    JOIN bills b ON bs.bill_id = b.id
    JOIN bill_groups bg ON b.group_id = bg.id
    WHERE bs.user_id = ? OR b.created_by = ?
    ORDER BY b.created_at DESC
    LIMIT 10
");
$stmt->execute([$userId, $userId, $userId, $userId, $userId]);
$transactions = $stmt->fetchAll();

// Pastikan amount adalah angka
foreach ($transactions as &$transaction) {
    $transaction['amount'] = floatval($transaction['amount']);
}

echo json_encode([
    'success' => true,
    'total_debt' => $totalDebt,
    'total_credit' => $totalCredit,
    'transactions' => $transactions
]);
?>