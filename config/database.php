<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-User-Id');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$host = 'localhost';
$dbname = 'splitbill_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Fungsi untuk mendapatkan user ID dari header X-User-Id
function getUserId() {
    // Debug: log semua header yang masuk (opsional, hapus jika sudah production)
    $headers = getallheaders();
    error_log("=== getUserId() called ===");
    error_log("All headers: " . print_r($headers, true));
    
    // Cara 1: Dari $_SERVER (paling umum)
    if (isset($_SERVER['HTTP_X_USER_ID'])) {
        $userId = intval($_SERVER['HTTP_X_USER_ID']);
        error_log("✅ User ID from HTTP_X_USER_ID: " . $userId);
        return $userId;
    }
    
    // Cara 2: Dari getallheaders() dengan case insensitive
    foreach ($headers as $key => $value) {
        if (strtolower($key) == 'x-user-id') {
            $userId = intval($value);
            error_log("✅ User ID from getallheaders(): " . $userId);
            return $userId;
        }
    }
    
    // Cara 3: Dari apache_request_headers() (alternatif)
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        foreach ($headers as $key => $value) {
            if (strtolower($key) == 'x-user-id') {
                $userId = intval($value);
                error_log("✅ User ID from apache_request_headers(): " . $userId);
                return $userId;
            }
        }
    }
    
    // Cara 4: Dari $_SERVER dengan format lain
    if (isset($_SERVER['HTTP_X_USERID'])) {
        $userId = intval($_SERVER['HTTP_X_USERID']);
        error_log("✅ User ID from HTTP_X_USERID: " . $userId);
        return $userId;
    }
    
    error_log("❌ No user ID found in headers");
    return null;
}
?>