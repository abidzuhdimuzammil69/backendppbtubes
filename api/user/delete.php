<?php
require_once '../../config/database.php';

$userId = getUserId();
if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['password'])) {
    echo json_encode(['success' => false, 'message' => 'Password required to delete account']);
    exit;
}

// Verifikasi password
$stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user || $data['password'] != $user['password']) {
    echo json_encode(['success' => false, 'message' => 'Invalid password']);
    exit;
}

// Hapus user (cascade akan menghapus semua relasi)
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$result = $stmt->execute([$userId]);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Account deleted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete account']);
}
?>