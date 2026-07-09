<?php
// ====================================================
// Konfigurasi Koneksi Database
// Sesuaikan DB_HOST, DB_NAME, DB_USER, DB_PASS dengan environment Anda (XAMPP/Laragon)
// ====================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'foodsaver_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Folder untuk menyimpan foto donasi yang diunggah
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', 'uploads/');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Koneksi database gagal: ' . $e->getMessage()]));
}

session_start();

header('Content-Type: application/json');

// Helper: kirim response JSON lalu berhenti
function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

// Helper: pastikan user sudah login
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        respond(['success' => false, 'message' => 'Anda harus login terlebih dahulu.'], 401);
    }
}

// Helper: pastikan role sesuai
function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        respond(['success' => false, 'message' => 'Akses ditolak untuk role ini.'], 403);
    }
}

// ====================================================
// Helper Validasi Input (untuk Error Handling)
// ====================================================
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePhone($phone) {
    // Format nomor telepon Indonesia: 08xxxxxxxxxx (10-15 digit)
    return preg_match('/^0[0-9]{9,14}$/', $phone) === 1;
}

function sanitize($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

// ====================================================
// Auto-login lewat Cookie "Ingat Saya"
// Dipanggil di awal setiap request supaya session bisa dipulihkan
// dari cookie remember-me kalau session sudah habis/browser ditutup.
// ====================================================
function tryAutoLoginFromCookie($pdo) {
    if (isset($_SESSION['user_id'])) return; // sudah login via session
    if (empty($_COOKIE['foodsaver_remember'])) return;

    $token = $_COOKIE['foodsaver_remember'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE remember_token = ? AND remember_expires > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
    } else {
        // Token tidak valid / kedaluwarsa -> hapus cookie
        setcookie('foodsaver_remember', '', time() - 3600, '/');
    }
}
tryAutoLoginFromCookie($pdo);
