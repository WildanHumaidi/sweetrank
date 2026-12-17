<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();

$conn = getConnection();
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $nama_toko = trim($_POST['nama_toko']);
    $alamat = trim($_POST['alamat']);
    $jam_buka = $_POST['jam_buka'];
    $jam_tutup = $_POST['jam_tutup'];

    $stmt = $conn->prepare("UPDATE pengaturan SET nama_toko=?, alamat=?, jam_buka=?, jam_tutup=? WHERE id=1");
    $stmt->bind_param("ssss", $nama_toko, $alamat, $jam_buka, $jam_tutup);
    $stmt->execute();
    $stmt->close();

    $message = 'Pengaturan toko berhasil diperbarui.';
    $messageType = 'success';
}

$pengaturan = $conn->query("SELECT * FROM pengaturan LIMIT 1")->fetch_assoc();
$activePage = 'pengaturan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Toko - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tabler-icons/2.47.0/iconfont/tabler-icons.min.css">
</head>
<body>
<div class="admin-wrapper">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <h1>Pengaturan Toko</h1>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="table-wrapper" style="padding:24px; max-width:520px;">
            <form method="POST">
                <?= csrfField() ?>
                <div class="form-group">
                    <label>Nama Toko</label>
                    <input type="text" name="nama_toko" class="form-control" value="<?= htmlspecialchars($pengaturan['nama_toko']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Alamat (Hubungan Kami)</label>
                    <textarea name="alamat" class="form-control" rows="3" required><?= htmlspecialchars($pengaturan['alamat']) ?></textarea>
                </div>
                <div class="form-group">
                    <label>Jam Buka</label>
                    <input type="time" name="jam_buka" class="form-control" value="<?= htmlspecialchars(substr($pengaturan['jam_buka'],0,5)) ?>" required>
                </div>
                <div class="form-group">
                    <label>Jam Tutup</label>
                    <input type="time" name="jam_tutup" class="form-control" value="<?= htmlspecialchars(substr($pengaturan['jam_tutup'],0,5)) ?>" required>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
