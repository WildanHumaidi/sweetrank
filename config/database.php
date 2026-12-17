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

function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die('Koneksi database gagal: ' . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}