<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['group_id']) || !isset($data['email'])) {
    echo json_encode(['success' => false, 'message' => 'Group ID and email required']);
    exit;
}

$groupId = $data['group_id'];
$email = $data['email'];

// Cek apakah user yang login adalah admin grup
$stmt = $pdo->prepare("SELECT created_by, name FROM bill_groups WHERE id = ?");
$stmt->execute([$groupId]);
$group = $stmt->fetch();

if (!$group) {
    echo json_encode(['success' => false, 'message' => 'Group not found']);
    exit;
}

if ($group['created_by'] != $userId) {
    echo json_encode(['success' => false, 'message' => 'Only group admin can add members']);
    exit;
}

// Cari user berdasarkan email
$stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE email = ?");
$stmt->execute([$email]);
$newMember = $stmt->fetch();

if (!$newMember) {
    echo json_encode(['success' => false, 'message' => 'User not found with that email']);
    exit;
}

// Cek apakah sudah menjadi anggota
$stmt = $pdo->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
$stmt->execute([$groupId, $newMember['id']]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'User is already a member of this group']);
    exit;
}

// Tambahkan anggota
$stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
$result = $stmt->execute([$groupId, $newMember['id']]);

if ($result) {
    // Buat notifikasi untuk anggota baru
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, message) 
        VALUES (?, CONCAT('Anda ditambahkan ke grup \"', ?, '\" oleh admin'))
    ");
    $stmt->execute([$newMember['id'], $group['name']]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Member added successfully',
        'member' => [
            'id' => $newMember['id'],
            'name' => $newMember['name'],
            'email' => $newMember['email']
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to add member']);
}
?>