<?php
require_once '../../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['name']) || !isset($data['email']) || !isset($data['password'])) {
    echo json_encode(['success' => false, 'message' => 'Name, email and password required']);
    exit;
}

$name = $data['name'];
$email = $data['email'];
$password = $data['password'];

// Cek email sudah terdaftar
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Email already registered']);
    exit;
}

// Simpan user (password plain text sesuai data dummy)
$stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$result = $stmt->execute([$name, $email, $password]);

if ($result) {
    echo json_encode([
        'success' => true,
        'message' => 'Registration successful',
        'user_id' => $pdo->lastInsertId()
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Registration failed']);
}
?>