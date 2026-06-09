<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$groupId = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;

if (!$groupId) {
    echo json_encode(['success' => false, 'message' => 'Group ID required']);
    exit;
}

// Check if user is member
$stmt = $pdo->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
$stmt->execute([$groupId, $userId]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'You are not a member of this group']);
    exit;
}

// Get group members with is_admin flag (PERBAIKI INI)
$stmt = $pdo->prepare("
    SELECT 
        u.id, 
        u.name, 
        u.email, 
        CASE WHEN bg.created_by = u.id THEN 1 ELSE 0 END as is_admin
    FROM group_members gm
    JOIN users u ON gm.user_id = u.id
    JOIN bill_groups bg ON gm.group_id = bg.id
    WHERE gm.group_id = ?
    ORDER BY is_admin DESC, u.name ASC
");
$stmt->execute([$groupId]);
$members = $stmt->fetchAll();

// Get bills in group
$stmt = $pdo->prepare("
    SELECT 
        b.id,
        b.title,
        CAST(b.total_amount AS DECIMAL(15,2)) as total_amount,
        b.split_type,
        b.created_at,
        u.name as created_by_name,
        COUNT(DISTINCT bs2.user_id) as member_count,
        COUNT(DISTINCT CASE WHEN bs2.status = 'paid' THEN bs2.user_id END) as paid_count
    FROM bills b
    JOIN users u ON b.created_by = u.id
    JOIN bill_splits bs2 ON b.id = bs2.bill_id
    WHERE b.group_id = ?
    GROUP BY b.id
    ORDER BY b.created_at DESC
");
$stmt->execute([$groupId]);
$bills = $stmt->fetchAll();

// Get splits for each bill
foreach ($bills as &$bill) {
    $bill['total_amount'] = floatval($bill['total_amount']);
    
    $stmt = $pdo->prepare("
        SELECT 
            bs.id, 
            bs.user_id, 
            u.name as user_name, 
            CAST(bs.amount AS DECIMAL(15,2)) as amount, 
            bs.status
        FROM bill_splits bs
        JOIN users u ON bs.user_id = u.id
        WHERE bs.bill_id = ?
    ");
    $stmt->execute([$bill['id']]);
    $splits = $stmt->fetchAll();
    
    foreach ($splits as &$split) {
        $split['amount'] = floatval($split['amount']);
    }
    
    $bill['splits'] = $splits;
}

// DEBUG: Cek apakah is_admin terkirim
error_log("Members data: " . print_r($members, true));

echo json_encode([
    'success' => true,
    'members' => $members,
    'bills' => $bills
]);
?>