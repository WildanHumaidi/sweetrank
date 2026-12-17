<?php
require_once __DIR__ . '/database.php';

session_start();

function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../login.php');
        exit;
    }
}

/**
 * Ambil (atau buat) token CSRF milik session ini.
 */
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Hidden input token CSRF untuk form.
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

/**
 * Tolak request kalau token tidak cocok. Dipakai semua aksi yang mengubah data.
 */
function requireCsrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        echo 'Sesi tidak valid atau token kedaluwarsa. Muat ulang halaman lalu coba lagi.';
        exit;
    }
}

// ============================================================
// Pembatasan percobaan login (rate limiting)
// ============================================================

/** Maksimal percobaan gagal per IP dalam jendela waktu. */
define('LOGIN_MAX_PER_IP', 10);
/** Maksimal percobaan gagal per username dalam jendela waktu. */
define('LOGIN_MAX_PER_USER', 5);
/** Jendela waktu pembatasan (menit). */
define('LOGIN_WINDOW_MINUTES', 15);

/**
 * Alamat IP klien.
 */
function clientIp() {
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Catat satu percobaan login ke tabel login_attempts.
 */
function catatLoginAttempt($username, $berhasil) {
    $conn = getConnection();
    $ip = clientIp();
    $username = (string)$username;
    $berhasil = $berhasil ? 1 : 0;

    $stmt = $conn->prepare("INSERT INTO login_attempts (ip_address, username, berhasil) VALUES (?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("ssi", $ip, $username, $berhasil);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Berapa sisa waktu tunggu (detik) sebelum boleh mencoba login lagi.
 * 0 berarti boleh mencoba sekarang.
 *
 * @return array ['boleh' => bool, 'sisa_detik' => int, 'alasan' => string]
 */
function cekLoginTerkunci($username) {
    $conn = getConnection();
    $ip = clientIp();
    // Pakai waktuDb() agar zona waktu MySQL yang berbeda tidak merusak hitungan
    $batas = waktuDb('-' . LOGIN_WINDOW_MINUTES . ' minutes');

    // Hitung gagal per IP
    $stmt = $conn->prepare("SELECT COUNT(*) AS n, MIN(attempted_at) AS pertama
                            FROM login_attempts
                            WHERE ip_address = ? AND berhasil = 0 AND attempted_at >= ?");
    $stmt->bind_param("ss", $ip, $batas);
    $stmt->execute();
    $rowIp = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Hitung gagal per username
    $stmt = $conn->prepare("SELECT COUNT(*) AS n, MIN(attempted_at) AS pertama
                            FROM login_attempts
                            WHERE username = ? AND berhasil = 0 AND attempted_at >= ?");
    $stmt->bind_param("ss", $username, $batas);
    $stmt->execute();
    $rowUser = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $nIp = (int)$rowIp['n'];
    $nUser = (int)$rowUser['n'];

    if ($nIp < LOGIN_MAX_PER_IP && $nUser < LOGIN_MAX_PER_USER) {
        return ['boleh' => true, 'sisa_detik' => 0, 'alasan' => ''];
    }

    // Waktu tunggu dihitung dari percobaan gagal paling awal di jendela ini
    $acuan = $nIp >= LOGIN_MAX_PER_IP ? $rowIp['pertama'] : $rowUser['pertama'];
    $bebas = strtotime($acuan) + (LOGIN_WINDOW_MINUTES * 60);
    $sisa = max(0, $bebas - time());

    $alasan = $nIp >= LOGIN_MAX_PER_IP
        ? 'Terlalu banyak percobaan login gagal dari jaringan ini.'
        : 'Terlalu banyak percobaan login gagal untuk akun ini.';

    return ['boleh' => false, 'sisa_detik' => $sisa, 'alasan' => $alasan];
}

/**
 * Hapus catatan percobaan gagal untuk IP + username setelah login berhasil,
 * supaya pengguna sah tidak terkena blokir.
 */
function resetLoginAttempts($username) {
    $conn = getConnection();
    $ip = clientIp();
    $stmt = $conn->prepare("DELETE FROM login_attempts WHERE ip_address = ? OR username = ?");
    if ($stmt) {
        $stmt->bind_param("ss", $ip, $username);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Bersihkan catatan percobaan login yang sudah kedaluwarsa.
 */
function bersihkanLoginAttempts() {
    $conn = getConnection();
    // Simpan juga waktu kedaluwarsa berbasis zona waktu MySQL
    $batas = waktuDb('-24 hours');
    $stmt = $conn->prepare("DELETE FROM login_attempts WHERE attempted_at < ?");
    if ($stmt) {
        $stmt->bind_param("s", $batas);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Format sisa detik jadi teks "X menit".
 */
function formatSisaWaktu($detik) {
    $menit = (int)ceil($detik / 60);
    if ($menit <= 1) {
        return 'kurang dari 1 menit';
    }
    return $menit . ' menit';
}
