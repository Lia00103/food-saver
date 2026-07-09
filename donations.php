<?php
require_once 'config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // Daftar donasi tersedia (untuk Penerima), boleh difilter pencarian
    case 'list':
        requireRole('penerima');
        $q = trim($_GET['q'] ?? '');
        $sql = "SELECT d.*, u.nama AS nama_donatur
                FROM donations d JOIN users u ON d.donatur_id = u.id
                WHERE d.status != 'Selesai'";
        $params = [];
        if ($q !== '') {
            $sql .= " AND (d.nama_makanan LIKE ? OR u.nama LIKE ?)";
            $params[] = "%$q%";
            $params[] = "%$q%";
        }
        $sql .= " ORDER BY d.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Tandai apakah user ini sudah klaim tiap donasi
        $stmt2 = $pdo->prepare("SELECT donasi_id FROM claims WHERE penerima_id = ?");
        $stmt2->execute([$_SESSION['user_id']]);
        $claimedIds = array_column($stmt2->fetchAll(), 'donasi_id');
        foreach ($rows as &$r) {
            $r['sudah_diklaim'] = in_array($r['id'], $claimedIds);
            if ($r['foto']) $r['foto'] = UPLOAD_URL . $r['foto'];
        }
        respond(['success' => true, 'data' => $rows]);
        break;

    // Daftar donasi milik Donatur yang sedang login
    case 'list_mine':
        requireRole('donatur');
        $stmt = $pdo->prepare("SELECT * FROM donations WHERE donatur_id = ? ORDER BY created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            if ($r['foto']) $r['foto'] = UPLOAD_URL . $r['foto'];
        }
        respond(['success' => true, 'data' => $rows]);
        break;

    // Statistik untuk dashboard Donatur
    case 'stats':
        requireRole('donatur');
        $stmt = $pdo->prepare("SELECT status, COUNT(*) AS jumlah FROM donations WHERE donatur_id = ? GROUP BY status");
        $stmt->execute([$_SESSION['user_id']]);
        $rows = $stmt->fetchAll();
        $stats = ['total' => 0, 'Menunggu Klaim' => 0, 'Dalam Proses' => 0, 'Selesai' => 0];
        foreach ($rows as $r) {
            $stats[$r['status']] = (int)$r['jumlah'];
            $stats['total'] += (int)$r['jumlah'];
        }
        respond(['success' => true, 'data' => $stats]);
        break;

    // Tambah donasi baru (Donatur), mendukung upload foto
    case 'create':
        requireRole('donatur');
        try {
            $nama = sanitize($_POST['nama_makanan'] ?? '');
            $porsi = (int)($_POST['jumlah_porsi'] ?? 0);
            $waktu = $_POST['waktu_pengambilan'] ?? '';
            $alamat = sanitize($_POST['alamat_pengambilan'] ?? '');

            $errors = [];
            if (strlen($nama) < 3) $errors[] = 'Nama makanan minimal 3 karakter.';
            if ($porsi <= 0 || $porsi > 1000) $errors[] = 'Jumlah porsi harus antara 1-1000.';
            if (!$waktu || strtotime($waktu) === false) {
                $errors[] = 'Waktu pengambilan tidak valid.';
            } elseif (strtotime($waktu) < time()) {
                $errors[] = 'Waktu pengambilan tidak boleh di masa lalu.';
            }
            if (strlen($alamat) < 10) $errors[] = 'Alamat pengambilan wajib diisi lebih lengkap (minimal 10 karakter).';

            $fotoName = null;
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = 'Gagal mengunggah foto.';
                } elseif ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
                    $errors[] = 'Ukuran foto maksimal 5MB.';
                } else {
                    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                    if (!in_array($ext, $allowed, true)) {
                        $errors[] = 'Format foto harus jpg, jpeg, png, atau webp.';
                    }
                }
            }

            if ($errors) {
                respond(['success' => false, 'message' => implode(' ', $errors), 'errors' => $errors], 400);
            }

            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                $fotoName = uniqid('donasi_', true) . '.' . $ext;
                if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
                if (!move_uploaded_file($_FILES['foto']['tmp_name'], UPLOAD_DIR . $fotoName)) {
                    respond(['success' => false, 'message' => 'Gagal menyimpan foto ke server.'], 500);
                }
            }

            $jarak = round(mt_rand(5, 50) / 10, 1); // simulasi jarak dalam km

            $stmt = $pdo->prepare("INSERT INTO donations (donatur_id, nama_makanan, jumlah_porsi, waktu_pengambilan, alamat_pengambilan, foto, jarak)
                                    VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $nama, $porsi, $waktu, $alamat, $fotoName, $jarak]);

            respond(['success' => true, 'message' => 'Donasi berhasil dipublikasikan!', 'id' => $pdo->lastInsertId()]);
        } catch (PDOException $e) {
            respond(['success' => false, 'message' => 'Gagal menyimpan donasi ke database.'], 500);
        }
        break;

    // Hapus donasi (Donatur) — melengkapi CRUD: Create, Read, Update, Delete
    case 'delete':
        requireRole('donatur');
        try {
            $id = (int)($_POST['id'] ?? 0);

            $stmt = $pdo->prepare("SELECT * FROM donations WHERE id = ? AND donatur_id = ?");
            $stmt->execute([$id, $_SESSION['user_id']]);
            $donasi = $stmt->fetch();

            if (!$donasi) {
                respond(['success' => false, 'message' => 'Donasi tidak ditemukan atau bukan milik Anda.'], 404);
            }
            if ($donasi['status'] !== 'Menunggu Klaim') {
                respond(['success' => false, 'message' => 'Donasi yang sudah diklaim/selesai tidak bisa dihapus.'], 400);
            }

            $pdo->beginTransaction();
            $pdo->prepare("DELETE FROM claims WHERE donasi_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM donations WHERE id = ?")->execute([$id]);
            $pdo->commit();

            // Hapus file foto fisik jika ada
            if ($donasi['foto'] && file_exists(UPLOAD_DIR . $donasi['foto'])) {
                unlink(UPLOAD_DIR . $donasi['foto']);
            }

            respond(['success' => true, 'message' => 'Donasi berhasil dihapus.']);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            respond(['success' => false, 'message' => 'Gagal menghapus donasi.'], 500);
        }
        break;

    // Detail satu donasi
    case 'get':
        requireLogin();
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT d.*, u.nama AS nama_donatur FROM donations d JOIN users u ON d.donatur_id = u.id WHERE d.id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) respond(['success' => false, 'message' => 'Donasi tidak ditemukan.'], 404);
        if ($row['foto']) $row['foto'] = UPLOAD_URL . $row['foto'];
        respond(['success' => true, 'data' => $row]);
        break;

    default:
        respond(['success' => false, 'message' => 'Aksi tidak dikenali.'], 400);
}
