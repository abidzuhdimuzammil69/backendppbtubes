<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['group_id']) || !isset($data['member_id'])) {
    echo json_encode(['success' => false, 'message' => 'Group ID and Member ID required']);
    exit;
}

$groupId = intval($data['group_id']);
$memberId = intval($data['member_id']);

// Cek apakah user yang login adalah admin grup
$stmt = $pdo->prepare("SELECT created_by, name FROM bill_groups WHERE id = ?");
$stmt->execute([$groupId]);
$group = $stmt->fetch();

if (!$group) {
    echo json_encode(['success' => false, 'message' => 'Group not found']);
    exit;
}

if ($group['created_by'] != $userId) {
    echo json_encode(['success' => false, 'message' => 'Only group admin can remove members']);
    exit;
}

// Cek apakah member ada dalam grup
$stmt = $pdo->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
$stmt->execute([$groupId, $memberId]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Member not found in this group']);
    exit;
}

// Jangan izinkan admin menghapus dirinya sendiri
if ($memberId == $userId) {
    echo json_encode(['success' => false, 'message' => 'Admin tidak bisa mengeluarkan diri sendiri dari grup']);
    exit;
}

// Hapus anggota dari grup
$stmt = $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
$result = $stmt->execute([$groupId, $memberId]);

if ($result) {
    // Dapatkan nama member untuk pesan notifikasi
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->execute([$memberId]);
    $member = $stmt->fetch();
    $memberName = $member ? $member['name'] : 'Anggota';
    
    // Buat notifikasi untuk anggota yang dikeluarkan
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, message) 
        VALUES (?, CONCAT('Anda telah dikeluarkan dari grup \"', ?, '\" oleh admin'))
    ");
    $stmt->execute([$memberId, $group['name']]);
    
    echo json_encode(['success' => true, 'message' => 'Member removed successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to remove member']);
}
?>