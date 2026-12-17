<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

$error = '';
$sudahLogin = isLoggedIn();

if (!$sudahLogin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Bersihkan catatan lama sekali-sekali (murah, index-nya sudah ada)
    if (random_int(1, 20) === 1) {
        bersihkanLoginAttempts();
    }

    $kunci = cekLoginTerkunci($username);

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (!$kunci['boleh']) {
        $error = $kunci['alasan'] . ' Coba lagi dalam ' . formatSisaWaktu($kunci['sisa_detik']) . '.';
    } else {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT id, nama_lengkap, username, password FROM admin WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                // Migrasi otomatis kalau hash masih format lama / perlu rehash
                if (password_needs_rehash($admin['password'], PASSWORD_DEFAULT)) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $upd = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
                    $upd->bind_param("si", $hash, $admin['id']);
                    $upd->execute();
                    $upd->close();
                }
                catatLoginAttempt($username, true);
                resetLoginAttempts($username);

                session_regenerate_id(true);
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_nama'] = $admin['nama_lengkap'];
                $_SESSION['admin_username'] = $admin['username'];
                header('Location: admin/dashboard.php');
                exit;
            } else {
                catatLoginAttempt($username, false);
                $error = 'Username atau password salah.';
            }
        } else {
            catatLoginAttempt($username, false);
            $error = 'Username atau password salah.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - SweetRank</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-box">
            <h1>Login Admin</h1>
            <p class="subtitle">SweetRank &mdash; Sistem Rekomendasi Menu</p>

            <?php if ($sudahLogin): ?>
                <div class="alert alert-success">
                    Anda sudah login sebagai <strong><?= htmlspecialchars($_SESSION['admin_nama']) ?></strong>.
                </div>
                <a href="admin/dashboard.php" class="btn btn-primary btn-block" style="text-align:center; margin-bottom:10px;">
                    Masuk ke Dashboard
                </a>
                <a href="admin/logout.php" class="btn btn-outline btn-block" style="text-align:center;">
                    Logout (Ganti Akun)
                </a>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="form-control" required autofocus>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Masuk</button>
                </form>
            <?php endif; ?>

            <p style="text-align:center; font-size:13px; color:var(--text-light); margin-top:20px;">
                <a href="index.php">&larr; Kembali ke halaman pelanggan</a>
            </p>
        </div>
    </div>
</body>
</html>
