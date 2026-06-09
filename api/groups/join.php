<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['group_id']) && !isset($data['invite_code'])) {
    echo json_encode(['success' => false, 'message' => 'Group ID or Invite Code required']);
    exit;
}

$pdo->beginTransaction();

try {
    $groupId = null;
    
    // If using invite code, find group by code
    if (isset($data['invite_code']) && !empty($data['invite_code'])) {
        $inviteCode = $data['invite_code'];
        
        // Check if group has invite_code column (if not, we'll use group_id directly)
        // For now, we'll assume invite_code is the group_id or a separate column
        // Let's check if group exists with that code
        $stmt = $pdo->prepare("SELECT id FROM bill_groups WHERE id = ? OR MD5(id) = ?");
        $stmt->execute([$inviteCode, $inviteCode]);
        $group = $stmt->fetch();
        
        if (!$group) {
            throw new Exception('Invalid invite code');
        }
        $groupId = $group['id'];
    } else if (isset($data['group_id'])) {
        $groupId = $data['group_id'];
    }
    
    // Check if group exists
    $stmt = $pdo->prepare("SELECT id, name FROM bill_groups WHERE id = ?");
    $stmt->execute([$groupId]);
    $group = $stmt->fetch();
    
    if (!$group) {
        throw new Exception('Group not found');
    }
    
    // Check if user is already a member
    $stmt = $pdo->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt->execute([$groupId, $userId]);
    if ($stmt->fetch()) {
        throw new Exception('You are already a member of this group');
    }
    
    // Add user to group
    $stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
    $stmt->execute([$groupId, $userId]);
    
    // Get user name for notification
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    // Notify group creator
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, message) 
        SELECT created_by, CONCAT(?, ' telah bergabung ke grup " . $group['name'] . "')
        FROM bill_groups WHERE id = ?
    ");
    $stmt->execute([$user['name'], $groupId]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Successfully joined group',
        'group' => [
            'id' => $group['id'],
            'name' => $group['name']
        ]
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>