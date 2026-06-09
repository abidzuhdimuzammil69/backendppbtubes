<?php
require_once '../../config/database.php';

header('Content-Type: application/json');

$idToken = $_POST['id_token'] ?? '';

if (empty($idToken)) {
    echo json_encode(['success' => false, 'message' => 'Token kosong']);
    exit;
}

$url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . $idToken;
$context = stream_context_create(["http" => ["ignore_errors" => true]]);
$response = file_get_contents($url, false, $context);
$userData = json_decode($response, true);

if (isset($userData['error'])) {
    echo json_encode(['success' => false, 'message' => 'Token tidak valid']);
    exit;
}

$email = $userData['email'];
$name = $userData['name'] ?? explode('@', $email)[0];

// Cek user existing
$stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE email = ?");
$stmt->execute([$email]);
$existingUser = $stmt->fetch();

if ($existingUser) {
    echo json_encode([
        'success' => true,
        'message' => 'Selamat datang kembali!',
        'user' => [
            'id' => $existingUser['id'],
            'name' => $existingUser['name'],
            'email' => $existingUser['email']
        ]
    ]);
} else {
    // User baru - password random karena login via Google
    $randomPassword = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    $result = $stmt->execute([$name, $email, $randomPassword]);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Akun baru berhasil didaftarkan!',
            'user' => [
                'id' => $pdo->lastInsertId(),
                'name' => $name,
                'email' => $email
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan user']);
    }
}
?>