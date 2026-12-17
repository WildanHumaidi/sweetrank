<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();

$conn = getConnection();
$message = '';
$messageType = '';

// Ambil data admin yang sedang login
$stmt = $conn->prepare("SELECT id, nama_lengkap, username, password FROM admin WHERE id = ?");
$stmt->bind_param("i", $_SESSION['admin_id']);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$admin) {
    // Sesi menunjuk admin yang sudah tidak ada
    session_unset();
    session_destroy();
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();

    $passwordLama = $_POST['password_lama'] ?? '';
    $passwordBaru = $_POST['password_baru'] ?? '';
    $passwordUlang = $_POST['password_ulang'] ?? '';

    if ($passwordLama === '' || $passwordBaru === '' || $passwordUlang === '') {
        $message = 'Semua kolom wajib diisi.';
        $messageType = 'danger';
    } elseif (!password_verify($passwordLama, $admin['password'])) {
        $message = 'Password lama tidak sesuai.';
        $messageType = 'danger';
    } elseif ($passwordBaru !== $passwordUlang) {
        $message = 'Konfirmasi password baru tidak cocok.';
        $messageType = 'danger';
    } elseif (strlen($passwordBaru) < 8) {
        $message = 'Password baru minimal 8 karakter.';
        $messageType = 'danger';
    } elseif ($passwordBaru === $passwordLama) {
        $message = 'Password baru harus berbeda dari password lama.';
        $messageType = 'danger';
    } else {
        $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
        $upd->bind_param("si", $hash, $admin['id']);

        if ($upd->execute()) {
            $message = 'Password berhasil diubah. Gunakan password baru pada login berikutnya.';
            $messageType = 'success';
            // Jaga agar password_needs_rehash di login tidak memakai hash lama
            $admin['password'] = $hash;
        } else {
            $message = 'Gagal mengubah password. Silakan coba lagi.';
            $messageType = 'danger';
        }
        $upd->close();
    }
}

$activePage = 'password';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password - SweetRank</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tabler-icons/2.47.0/iconfont/tabler-icons.min.css">
</head>
<body>
<div class="admin-wrapper">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <h1>Ganti Password</h1>
            <div class="user-info">
                Login sebagai <strong><?= htmlspecialchars($admin['nama_lengkap']) ?></strong>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <i class="ti <?= $messageType === 'success' ? 'ti-circle-check' : 'ti-alert-circle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="table-wrapper" style="padding:24px; max-width:480px;">
            <form method="POST" autocomplete="off">
                <?= csrfField() ?>

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" class="form-control"
                           value="<?= htmlspecialchars($admin['username']) ?>" disabled>
                </div>

                <div class="form-group">
                    <label>Password Lama</label>
                    <input type="password" name="password_lama" class="form-control" required autofocus>
                </div>

                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password_baru" class="form-control" minlength="8" required>
                    <small style="color:var(--text-light); font-size:12px;">Minimal 8 karakter.</small>
                </div>

                <div class="form-group">
                    <label>Ulangi Password Baru</label>
                    <input type="password" name="password_ulang" class="form-control" minlength="8" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="ti ti-device-floppy"></i> Simpan Password Baru
                </button>
            </form>
        </div>
    </div>
</div>
</body>
</html>