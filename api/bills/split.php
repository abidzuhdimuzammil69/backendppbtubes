<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['group_id']) || !isset($data['title']) || !isset($data['total_amount']) || !isset($data['members'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$groupId = intval($data['group_id']);
$title = $data['title'];
$totalAmount = floatval($data['total_amount']);
$splitType = $data['split_type'] ?? 'equal';
$members = $data['members'];

$pdo->beginTransaction();

try {
    // Create bill
    $stmt = $pdo->prepare("INSERT INTO bills (group_id, created_by, title, total_amount, split_type) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$groupId, $userId, $title, $totalAmount, $splitType]);
    $billId = $pdo->lastInsertId();
    
    // Insert bill splits
    $stmt = $pdo->prepare("INSERT INTO bill_splits (bill_id, user_id, amount, status) VALUES (?, ?, ?, 'pending')");
    foreach ($members as $member) {
        $amount = floatval($member['amount']);
        $stmt->execute([$billId, intval($member['user_id']), $amount]);
    }
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Bill created successfully', 'bill_id' => $billId]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Failed to create bill: ' . $e->getMessage()]);
}
?>