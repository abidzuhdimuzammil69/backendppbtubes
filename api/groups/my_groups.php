<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get all groups where user is a member
$stmt = $pdo->prepare("
    SELECT 
        bg.id, 
        bg.name, 
        bg.description, 
        bg.created_by,
        bg.created_at,
        COUNT(DISTINCT gm2.user_id) as member_count,
        CASE WHEN bg.created_by = ? THEN 1 ELSE 0 END as is_admin
    FROM bill_groups bg
    JOIN group_members gm ON bg.id = gm.group_id
    LEFT JOIN group_members gm2 ON bg.id = gm2.group_id
    WHERE gm.user_id = ?
    GROUP BY bg.id
    ORDER BY bg.created_at DESC
");
$stmt->execute([$userId, $userId]);
$groups = $stmt->fetchAll();

echo json_encode(['success' => true, 'groups' => $groups]);
?>