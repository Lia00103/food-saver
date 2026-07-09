<?php
require_once 'config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // -------------------------------------------------
    case 'register':
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        $role = $_POST['role'] ?? '';

        if (!$nama || !$email || !$password || !$role) {
            respond(['success' => false, 'message' => 'Harap isi semua field wajib.'], 400);
        }
        if ($password !== $confirm) {
            respond(['success' => false, 'message' => 'Konfirmasi kata sandi tidak cocok.'], 400);
        }
        if (strlen($password) < 6) {
            respond(['success' => false, 'message' => 'Kata sandi minimal 6 karakter.'], 400);
        }
        if (!in_array($role, ['donatur', 'penerima'])) {
            respond(['success' => false, 'message' => 'Role tidak valid.'], 400);
        }

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            respond(['success' => false, 'message' => 'Email sudah terdaftar.'], 409);
        }

        $usahaNama = $usahaJenis = $usahaAlamat = $usahaTelp = null;
        if ($role === 'donatur') {
            $usahaNama = trim($_POST['usaha_nama'] ?? '');
            $usahaJenis = trim($_POST['usaha_jenis'] ?? '');
            $usahaAlamat = trim($_POST['usaha_alamat'] ?? '');
            $usahaTelp = trim($_POST['usaha_telp'] ?? '');
            if (!$usahaNama || !$usahaJenis || !$usahaAlamat || !$usahaTelp) {
                respond(['success' => false, 'message' => 'Harap isi semua data usaha.'], 400);
            }
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role, usaha_nama, usaha_jenis, usaha_alamat, usaha_telp)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nama, $email, $hash, $role, $usahaNama, $usahaJenis, $usahaAlamat, $usahaTelp]);

        respond(['success' => true, 'message' => 'Pendaftaran berhasil! Silakan login.']);
        break;

    // -------------------------------------------------
    case 'login':
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            respond(['success' => false, 'message' => 'Email atau kata sandi salah.'], 401);
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        unset($user['password']);

        respond(['success' => true, 'user' => $user]);
        break;

    // -------------------------------------------------
    case 'logout':
        session_unset();
        session_destroy();
        respond(['success' => true]);
        break;

    // -------------------------------------------------
    case 'me':
        if (!isset($_SESSION['user_id'])) {
            respond(['success' => true, 'user' => null]);
        }
        $stmt = $pdo->prepare("SELECT id, nama, email, role, usaha_nama, usaha_jenis, usaha_alamat, usaha_telp FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        respond(['success' => true, 'user' => $user]);
        break;

    default:
        respond(['success' => false, 'message' => 'Aksi tidak dikenali..'], 400);
}
