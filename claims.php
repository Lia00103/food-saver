<?php
require_once 'config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // Penerima mengajukan klaim atas sebuah donasi
    case 'create':
        requireRole('penerima');
        $donasiId = (int)($_POST['donasi_id'] ?? 0);

        $stmt = $pdo->prepare("SELECT * FROM donations WHERE id = ?");
        $stmt->execute([$donasiId]);
        $donasi = $stmt->fetch();
        if (!$donasi || $donasi['status'] !== 'Menunggu Klaim') {
            respond(['success' => false, 'message' => 'Donasi tidak tersedia untuk diklaim.'], 400);
        }

        $stmt = $pdo->prepare("SELECT id FROM claims WHERE donasi_id = ? AND penerima_id = ?");
        $stmt->execute([$donasiId, $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            respond(['success' => false, 'message' => 'Anda sudah mengklaim donasi ini.'], 409);
        }

        $stmt = $pdo->prepare("INSERT INTO claims (donasi_id, penerima_id) VALUES (?, ?)");
        $stmt->execute([$donasiId, $_SESSION['user_id']]);

        respond(['success' => true, 'message' => 'Klaim berhasil diajukan! Menunggu persetujuan Donatur.']);
        break;

    // Donatur melihat semua klaim yang masuk untuk donasinya
    case 'list':
        requireRole('donatur');
        $donasiId = (int)($_GET['donasi_id'] ?? 0);

        // Pastikan donasi ini milik donatur yang login
        $stmt = $pdo->prepare("SELECT id FROM donations WHERE id = ? AND donatur_id = ?");
        $stmt->execute([$donasiId, $_SESSION['user_id']]);
        if (!$stmt->fetch()) {
            respond(['success' => false, 'message' => 'Donasi tidak ditemukan.'], 404);
        }

        $stmt = $pdo->prepare("SELECT c.*, u.nama AS nama_penerima
                                FROM claims c JOIN users u ON c.penerima_id = u.id
                                WHERE c.donasi_id = ? ORDER BY c.tanggal_klaim ASC");
        $stmt->execute([$donasiId]);
        respond(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    // Donatur menerima klaim
    case 'accept':
        requireRole('donatur');
        $claimId = (int)($_POST['id'] ?? 0);

        $stmt = $pdo->prepare("SELECT c.*, d.donatur_id FROM claims c JOIN donations d ON c.donasi_id = d.id WHERE c.id = ?");
        $stmt->execute([$claimId]);
        $claim = $stmt->fetch();
        if (!$claim || $claim['donatur_id'] != $_SESSION['user_id'] || $claim['status'] !== 'menunggu') {
            respond(['success' => false, 'message' => 'Klaim tidak valid.'], 400);
        }

        $pdo->beginTransaction();
        $pdo->prepare("UPDATE claims SET status = 'diterima' WHERE id = ?")->execute([$claimId]);
        $pdo->prepare("UPDATE donations SET status = 'Dalam Proses' WHERE id = ?")->execute([$claim['donasi_id']]);
        $pdo->commit();

        respond(['success' => true, 'message' => 'Klaim diterima.']);
        break;

    // Donatur menolak klaim
    case 'reject':
        requireRole('donatur');
        $claimId = (int)($_POST['id'] ?? 0);

        $stmt = $pdo->prepare("SELECT c.*, d.donatur_id FROM claims c JOIN donations d ON c.donasi_id = d.id WHERE c.id = ?");
        $stmt->execute([$claimId]);
        $claim = $stmt->fetch();
        if (!$claim || $claim['donatur_id'] != $_SESSION['user_id'] || $claim['status'] !== 'menunggu') {
            respond(['success' => false, 'message' => 'Klaim tidak valid.'], 400);
        }

        $pdo->prepare("UPDATE claims SET status = 'ditolak' WHERE id = ?")->execute([$claimId]);
        respond(['success' => true, 'message' => 'Klaim ditolak.']);
        break;

    // Riwayat klaim milik Penerima yang login
    case 'my':
        requireRole('penerima');
        $stmt = $pdo->prepare("SELECT c.*, d.nama_makanan, d.status AS status_donasi
                                FROM claims c JOIN donations d ON c.donasi_id = d.id
                                WHERE c.penerima_id = ? ORDER BY c.tanggal_klaim DESC");
        $stmt->execute([$_SESSION['user_id']]);
        respond(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    default:
        respond(['success' => false, 'message' => 'Aksi tidak dikenali.'], 400);
}
