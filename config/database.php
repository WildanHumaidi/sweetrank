<?php
// Konfigurasi koneksi database.
//
// Untuk pengembangan lokal (XAMPP) nilai default di bawah sudah cukup.
// Untuk mesin lain / server, buat file .env di root project (lihat .env.example)
// agar kredensial tidak ikut ter-commit.

// Samakan zona waktu PHP dengan MySQL (XAMPP memakai waktu lokal sistem).
// Tanpa ini perbandingan waktu PHP vs TIMESTAMP MySQL bisa meleset berjam-jam.
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Jakarta');

/**
 * Baca file .env sederhana (KEY=VALUE per baris) tanpa dependency composer.
 * Baris kosong dan baris berawalan # diabaikan.
 */
function loadEnv($path) {
    if (!is_readable($path)) {
        return;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        // buang tanda kutip pembungkus kalau ada
        if (strlen($value) > 1 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
            $value = substr($value, 1, -1);
        }
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

loadEnv(__DIR__ . '/../.env');

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_NAME', getenv('DB_NAME') ?: 'db_spk_donat');

// Selisih jam (menit) antara zona waktu PHP dan zona waktu MySQL.
// Dipakai untuk menyamakan perbandingan waktu di query rate limiting.
$GLOBALS['DB_TZ_OFFSET_MENIT'] = null;

function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die('Koneksi database gagal: ' . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');

    // MySQL bisa memakai zona waktu berbeda dari PHP (mis. MySQL 'SYSTEM'
    // sedangkan PHP 'Asia/Jakarta'). Hitung selisihnya sekali per koneksi
    // supaya batas waktu di query rate limiting tetap akurat.
    if ($GLOBALS['DB_TZ_OFFSET_MENIT'] === null) {
        $hasil = $conn->query("SELECT TIMESTAMPDIFF(MINUTE, NOW(), UTC_TIMESTAMP()) AS selisih");
        if ($hasil && ($row = $hasil->fetch_assoc())) {
            // selisih = UTC - MySQL; offset MySQL terhadap UTC adalah kebalikannya
            $offsetMysqlMenit = -(int)$row['selisih'];
            $offsetPhpMenit = (int)round((new DateTime('now'))->getOffset() / 60);
            $GLOBALS['DB_TZ_OFFSET_MENIT'] = $offsetPhpMenit - $offsetMysqlMenit;
        } else {
            $GLOBALS['DB_TZ_OFFSET_MENIT'] = 0;
        }
    }

    return $conn;
}

/**
 * Ubah waktu acuan PHP (default: sekarang) menjadi string DATETIME
 * yang sejajar dengan zona waktu MySQL. Dipakai di perbandingan
 * kolom TIMESTAMP/DATETIME pada tabel login_attempts.
 *
 * @param string $modifier Modifier strtotime, mis. '-15 minutes'
 */
function waktuDb($modifier = 'now') {
    $ts = strtotime($modifier);
    $offset = $GLOBALS['DB_TZ_OFFSET_MENIT'];
    if ($offset === null) {
        getConnection();
        $offset = $GLOBALS['DB_TZ_OFFSET_MENIT'];
    }
    // offset = (offset PHP) - (offset MySQL). Kurangi agar waktu PHP
    // dinyatakan dalam zona waktu yang dipakai MySQL.
    return date('Y-m-d H:i:s', $ts - ((int)$offset * 60));
}