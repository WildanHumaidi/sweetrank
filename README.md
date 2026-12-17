# SweetRank

Sistem Penunjang Keputusan (SPK) rekomendasi menu **Donat & Bomboloni** menggunakan metode **SAW (Simple Additive Weighting)** berbasis web.

Stack: **PHP native (>= 8.0) + MySQL/MariaDB** + **Vanilla JS**. Tanpa framework, tanpa composer.

---

## 1. Cara Menjalankan

Aplikasi ini berjalan di PHP + MySQL apa pun. Instruksi di bawah mencakup **XAMPP** dan **Laragon**.

### 1a. XAMPP

1. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Copy seluruh folder project ini ke dalam `htdocs`, contoh `C:\xampp\htdocs\spk_donat`.
3. Buka `http://localhost/phpmyadmin` → tab **Import** → pilih `database.sql` → **Go**.
4. Akses `http://localhost/spk_donat/index.php`.

### 1b. Laragon

1. Clone project ke folder `www` Laragon (bisa langsung di situ, tidak perlu disalin ke subfolder):
   ```bash
   cd C:\laragon\www
   git clone https://github.com/WildanHumaidi/sweetrank.git
   cd sweetrank
   ```
2. **Start All** di Laragon (menjalankan Apache/Nginx + MySQL sekaligus).
3. Import database lewat salah satu cara:
   - **GUI:** menu **Database** di Laragon → buka HeidiSQL/phpMyAdmin → jalankan isi `database.sql`, atau
   - **Terminal** (paling cepat):
     ```bash
     mysql -u root < database.sql
     ```
4. Buka `http://localhost/sweetrank/` (Laragon otomatis membuat virtual host `sweetrank.test` kalau fitur auto-host aktif — dua-duanya bisa dipakai).

Catatan Laragon:
- Laragon default-nya memakai **root tanpa password**, sama seperti XAMPP, jadi tidak perlu membuat `.env`.
- Kalau versi MySQL Laragon berbeda, `database.sql` tetap bisa diimport apa adanya (tidak memakai fitur khusus XAMPP).
- Kalau folder hasil clone bukan bernama `sweetrank`, sesuaikan URL-nya dengan nama folder tersebut.

### Akses Aplikasi

- Halaman pelanggan: `/index.php`
- Halaman rekomendasi: `/rekomendasi.php`
- Login admin: `/login.php`

---

## 2. Akun Admin Default

```
Username : admin
Password : admin123
```

Password disimpan sebagai hash **bcrypt** (`password_hash`), bukan plaintext.
Ganti password sebelum dipakai di lingkungan nyata, misalnya lewat phpMyAdmin:

```php
<?php echo password_hash('password_baru', PASSWORD_DEFAULT); ?>
```

lalu update kolom `password` di tabel `admin` dengan hasil hash tersebut.

---

## 3. Struktur Folder

```
spk_donat/
├── database.sql             # Skema + data contoh (import ke phpMyAdmin)
├── index.php                # Katalog menu (pelanggan, tanpa login)
├── rekomendasi.php          # Ranking SAW (pelanggan, tanpa login)
├── login.php                # Login admin
├── .env.example             # Contoh konfigurasi kredensial DB
├── .gitignore
├── config/
│   ├── database.php         # Koneksi DB (membaca .env bila ada)
│   ├── auth.php             # Session, login guard, helper CSRF
│   └── saw.php              # Logika perhitungan SAW
├── admin/
│   ├── _sidebar.php         # Partial sidebar admin
│   ├── dashboard.php        # Statistik, menu terlaris, stok menipis
│   ├── menu.php             # CRUD menu
│   ├── transaksi.php        # Input & riwayat transaksi penjualan
│   ├── rekomendasi.php      # Tabel perhitungan SAW lengkap per periode
│   ├── laporan.php          # Cetak laporan bulanan (A4 / simpan PDF)
│   ├── pengaturan.php       # Data toko: nama, alamat, jam operasional
│   └── logout.php
├── assets/
│   ├── css/style.css
│   └── js/admin.js
└── uploads/                 # Gambar menu
```

---

## 4. Konfigurasi Database

Nilai default cocok untuk XAMPP (`localhost` / `root` / tanpa password).

Untuk kredensial berbeda, **jangan edit kode** — buat file `.env` di root project:

```bash
cp .env.example .env
```

```ini
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=db_spk_donat
```

`.env` sudah masuk `.gitignore` sehingga kredensial tidak ikut ter-commit.

---

## 5. Cara Kerja Metode SAW

Kriteria dan bobot (didefinisikan di `config/saw.php`, total bobot = 1,00):

| Kode | Kriteria              | Tipe    | Bobot |
|------|-----------------------|---------|-------|
| C1   | Jumlah Penjualan      | Benefit | 0,40  |
| C2   | Frekuensi Transaksi   | Benefit | 0,15  |
| C3   | Perputaran Stok       | Benefit | 0,20  |
| C4   | Harga                 | Cost    | 0,25  |

Definisi tiap kriteria:

- **C1** = `SUM(jumlah_terjual)` per menu pada periode terpilih
- **C2** = `COUNT(DISTINCT penjualan_id)` — berapa kali menu muncul di transaksi
- **C3** = `jumlah_terjual / (stok_akhir + jumlah_terjual) × 100%`
- **C4** = harga satuan menu

Langkah perhitungan:

1. Ambil data agregasi penjualan per menu untuk periode (bulan) yang dipilih.
2. Normalisasi:
   - benefit: `r_ij = x_ij / max(x_j)`
   - cost: `r_ij = min(x_j) / x_ij`
3. Nilai preferensi: `V_i = (0,40 × R1) + (0,15 × R2) + (0,20 × R3) + (0,25 × R4)`
4. Urutkan `V_i` dari terbesar → ranking #1, #2, dst.

Perhitungan hanya memakai transaksi pada bulan yang dipilih; bulan tanpa transaksi
akan mengembalikan hasil kosong (bukan memakai data bulan lain).

---

## 6. Fitur per Role

### Admin (setelah login)
- **Dashboard** — total penjualan, jumlah transaksi, menu aktif, jumlah stok rendah, tabel menu terlaris & stok menipis.
- **Kelola Menu** — tambah, edit (nama/harga/stok/stok minimum/status/favorit), hapus menu.
- **Transaksi Penjualan** — input transaksi multi-item; total dihitung otomatis dan stok berkurang. Penjualan melebihi stok ditolak.
- **Rekomendasi (SAW)** — tabel perhitungan lengkap (matriks keputusan, normalisasi R1–R4, nilai V, ranking) difilter per bulan. Hasil bisa disimpan ke tabel `hasil_saw` sebagai riwayat; menyimpan ulang periode yang sama akan memperbarui data lama (tidak menduplikasi).
- **Cetak Laporan** — pilih bulan & tahun, pratinjau laporan A4, lalu cetak atau simpan sebagai PDF lewat dialog print browser. Isi: rekap bulan, daftar menu (No/Menu/Kategori/Keterangan), rincian transaksi, kolom tanda tangan.
- **Pengaturan Toko** — nama toko, alamat, jam buka/tutup yang dipakai di halaman publik dan kop laporan.
- **Ganti Password** — ubah password sendiri dengan verifikasi password lama, minimal 8 karakter, dan konfirmasi ganda.

### Pelanggan (tanpa login)
- **Menu** — daftar menu donat & bomboloni, filter kategori, indikator stok, badge favorit.
- **Rekomendasi** — ranking menu berdasarkan SAW beserta skor. Jika bulan berjalan belum ada transaksi, otomatis memakai periode terakhir yang ada datanya (ditampilkan di halaman).

---

## 7. Catatan Keamanan

- Password admin disimpan dengan `password_hash()` (bcrypt) dan diverifikasi dengan `password_verify()`.
- Login dibatasi **rate limiting**: maksimal 5 percobaan gagal per username dan 10 per IP dalam 15 menit (tabel `login_attempts`). Catatan gagal dihapus setelah login berhasil.
- Semua form yang mengubah data memakai **token CSRF** (`config/auth.php`).
- Aksi hapus memakai **POST**, bukan link GET.
- Query yang menerima input memakai **prepared statement**.
- Output dinamis di-escape dengan `htmlspecialchars()`.
- Input transaksi divalidasi: tanggal harus tanggal yang benar-benar ada, jumlah tidak boleh melebihi stok.
- Halaman admin dilindungi `requireLogin()`.
- Zona waktu PHP disamakan dengan MySQL (`Asia/Jakarta`, bisa diubah lewat `APP_TIMEZONE` di `.env`) agar perbandingan waktu rate limit tidak meleset.

Catatan: aplikasi ini dirancang untuk pemakaian lokal/internal. Sebelum dipublikasikan
ke internet, tambahkan HTTPS dan ganti kredensial default.

---

## 8. Troubleshooting saat Pindah Komputer

| Gejala | Penyebab | Solusi |
|--------|----------|--------|
| `Koneksi database gagal: Unknown database 'db_spk_donat'` | `database.sql` belum diimport | Import ulang `database.sql` |
| `Access denied for user 'root'@'localhost'` | Laragon/MySQL lain memakai password root | Buat `.env` dari `.env.example` lalu isi `DB_PASS` |
| Halaman putih / 404 di Laragon | Folder bukan di `www`, atau nama folder beda | Pastikan project ada di `C:\laragon\www\<nama>` dan akses `http://localhost/<nama>/` |
| `Call to undefined function mysqli_connect` | Ekstensi `mysqli` belum aktif | Laragon: Menu → PHP → Extensions → centang `mysqli` |
| Data tidak muncul setelah ganti jam komputer | Zona waktu PHP vs MySQL beda | Sudah ditangani otomatis; kalau tetap aneh, set `APP_TIMEZONE` di `.env` |
| Login bilang "terlalu banyak percobaan" padahal baru coba | Catatan percobaan dari sesi lama | `DELETE FROM login_attempts;` lewat phpMyAdmin/HeidiSQL |

---

## 9. Pengembangan Lanjutan

- Fitur upload gambar menu langsung dari UI (kolom `gambar` dan folder `uploads/` sudah tersedia).
- Ekspor laporan ke Excel/CSV.
- Pencatatan riwayat perubahan stok (audit trail) untuk koreksi transaksi.