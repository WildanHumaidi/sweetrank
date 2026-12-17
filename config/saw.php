<?php
require_once __DIR__ . '/database.php';

/**
 * Hitung rekomendasi menu menggunakan metode SAW (Simple Additive Weighting)
 *
 * Kriteria:
 *  C1 = Jumlah Penjualan    (benefit, bobot 0.40) -> total unit terjual
 *  C2 = Frekuensi Transaksi (benefit, bobot 0.15) -> berapa kali muncul di transaksi
 *  C3 = Perputaran Stok     (benefit, bobot 0.20) -> jumlah terjual / stok awal (makin tinggi makin baik)
 *  C4 = Harga               (cost,    bobot 0.25) -> makin murah makin baik
 *
 * Normalisasi:
 *  benefit -> r_ij = x_ij / max(x_j)
 *  cost    -> r_ij = min(x_j) / x_ij
 *
 * Nilai preferensi: V_i = sum(w_j * r_ij)
 *
 * @param string $periode Format 'YYYY-MM' (wajib diisi)
 * @return array daftar menu dengan skor & ranking, terurut dari tertinggi
 */
function hitungSAW($periode) {
    $conn = getConnection();

    // Bobot tetap sesuai spesifikasi
    $bobot = [
        'C1' => 0.40,
        'C2' => 0.15,
        'C3' => 0.20,
        'C4' => 0.25,
    ];

    // Ubah periode 'YYYY-MM' jadi rentang tanggal agar bisa pakai index
    if (!preg_match('/^(\d{4})-(\d{2})$/', $periode, $m)) {
        return [];
    }
    $awal  = sprintf('%04d-%02d-01', $m[1], $m[2]);
    $akhir = date('Y-m-d', strtotime($awal . ' +1 month'));

    // Tidak ada transaksi di periode ini -> tidak ada yang bisa diranking
    $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM penjualan WHERE tanggal_penjualan >= ? AND tanggal_penjualan < ?");
    $stmt->bind_param("ss", $awal, $akhir);
    $stmt->execute();
    $jumlahTransaksi = (int)$stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();

    if ($jumlahTransaksi === 0) {
        return [];
    }

    // Ambil data agregasi per menu untuk periode tertentu.
    // Filter periode HARUS di join detail_penjualan, bukan di join penjualan,
    // supaya detail bulan lain tidak ikut terjumlah.
    $sql = "
        SELECT
            m.id AS menu_id,
            m.nama_menu,
            m.harga,
            m.stok,
            k.nama_kategori,
            COALESCE(SUM(dp.jumlah_terjual), 0)          AS c1_terjual,
            COALESCE(COUNT(DISTINCT dp.penjualan_id), 0)  AS c2_frekuensi,
            m.harga                                        AS c4_harga
        FROM menu m
        LEFT JOIN kategori k ON k.id = m.kategori_id
        LEFT JOIN detail_penjualan dp
               ON dp.menu_id = m.id
              AND dp.penjualan_id IN (
                    SELECT id FROM penjualan
                    WHERE tanggal_penjualan >= ? AND tanggal_penjualan < ?
              )
        WHERE m.status = 'aktif'
        GROUP BY m.id, m.nama_menu, m.harga, m.stok, k.nama_kategori
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $awal, $akhir);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = [];
    while ($row = $res->fetch_assoc()) {
        // C3 Perputaran Stok = jumlah terjual / (stok + jumlah terjual) * 100
        // Jika stok + terjual = 0, perputaran = 0
        $stokAwal = $row['stok'] + $row['c1_terjual'];
        $row['c3_perputaran'] = $stokAwal > 0
            ? round(($row['c1_terjual'] / $stokAwal) * 100, 4)
            : 0;
        $data[] = $row;
    }
    $stmt->close();

    if (empty($data)) {
        return [];
    }

    // Nilai maks/min tiap kriteria
    $max_c1 = max(array_column($data, 'c1_terjual'));
    $max_c2 = max(array_column($data, 'c2_frekuensi'));
    $max_c3 = max(array_column($data, 'c3_perputaran'));
    $min_c4 = min(array_column($data, 'c4_harga'));

    $max_c1 = $max_c1 > 0 ? $max_c1 : 1;
    $max_c2 = $max_c2 > 0 ? $max_c2 : 1;
    $max_c3 = $max_c3 > 0 ? $max_c3 : 1;
    $min_c4 = $min_c4 > 0 ? $min_c4 : 1;

    // Normalisasi + hitung nilai preferensi
    foreach ($data as &$item) {
        $r1 = $item['c1_terjual']    / $max_c1;           // benefit
        $r2 = $item['c2_frekuensi']  / $max_c2;           // benefit
        $r3 = $item['c3_perputaran'] / $max_c3;           // benefit
        $r4 = $min_c4 / $item['c4_harga'];                // cost

        $item['r1'] = round($r1, 5);
        $item['r2'] = round($r2, 5);
        $item['r3'] = round($r3, 5);
        $item['r4'] = round($r4, 5);

        $v = ($bobot['C1'] * $r1)
           + ($bobot['C2'] * $r2)
           + ($bobot['C3'] * $r3)
           + ($bobot['C4'] * $r4);

        $item['nilai_preferensi'] = round($v, 5);
    }

    // Urutkan berdasarkan nilai preferensi (tertinggi -> terendah)
    usort($data, function($a, $b) {
        return $b['nilai_preferensi'] <=> $a['nilai_preferensi'];
    });

    // Tambahkan ranking
    $rank = 1;
    foreach ($data as &$item) {
        $item['ranking'] = $rank++;
    }

    return $data;
}

/**
 * Periode (YYYY-MM) terakhir yang punya transaksi, atau null kalau belum ada data.
 */
function periodeTerakhir() {
    $conn = getConnection();
    $row = $conn->query("SELECT DATE_FORMAT(MAX(tanggal_penjualan), '%Y-%m') AS p FROM penjualan")->fetch_assoc();
    return $row['p'] ?: null;
}

/**
 * Simpan hasil perhitungan SAW ke tabel hasil_saw.
 *
 * Idempoten: memakai INSERT ... ON DUPLICATE KEY UPDATE pada (menu_id, periode),
 * jadi menghitung ulang periode yang sama akan memperbarui baris lama,
 * bukan menumpuk data ganda.
 *
 * @param string $periode Format 'YYYY-MM'
 * @param array  $hasil   Hasil hitungSAW($periode)
 * @return int Jumlah baris yang disimpan/diperbarui, 0 kalau tidak ada data
 */
function simpanHasilSAW($periode, $hasil = null) {
    if (!preg_match('/^\d{4}-\d{2}$/', $periode)) {
        return 0;
    }

    if ($hasil === null) {
        $hasil = hitungSAW($periode);
    }
    if (empty($hasil)) {
        return 0;
    }

    $conn = getConnection();
    $stmt = $conn->prepare("
        INSERT INTO hasil_saw
            (menu_id, periode, c1_terjual, c2_frekuensi, c3_perputaran, nilai_preferensi, ranking)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            c1_terjual       = VALUES(c1_terjual),
            c2_frekuensi     = VALUES(c2_frekuensi),
            c3_perputaran    = VALUES(c3_perputaran),
            nilai_preferensi = VALUES(nilai_preferensi),
            ranking          = VALUES(ranking)
    ");

    $jumlah = 0;
    foreach ($hasil as $h) {
        $menuId    = (int)$h['menu_id'];
        $c1        = (float)$h['c1_terjual'];
        $c2        = (float)$h['c2_frekuensi'];
        $c3        = (float)$h['c3_perputaran'];
        $nilai     = (float)$h['nilai_preferensi'];
        $ranking   = (int)$h['ranking'];

        $stmt->bind_param("isddddi", $menuId, $periode, $c1, $c2, $c3, $nilai, $ranking);
        if ($stmt->execute()) {
            $jumlah++;
        }
    }
    $stmt->close();

    return $jumlah;
}

/**
 * Ambil riwayat hasil SAW yang pernah disimpan untuk satu periode.
 *
 * @param string $periode Format 'YYYY-MM'
 * @return array Baris hasil_saw + nama menu, terurut dari ranking terbaik
 */
function riwayatHasilSAW($periode) {
    if (!preg_match('/^\d{4}-\d{2}$/', $periode)) {
        return [];
    }

    $conn = getConnection();
    $stmt = $conn->prepare("
        SELECT h.*, m.nama_menu, k.nama_kategori
        FROM hasil_saw h
        LEFT JOIN menu m ON m.id = h.menu_id
        LEFT JOIN kategori k ON k.id = m.kategori_id
        WHERE h.periode = ?
        ORDER BY h.ranking ASC
    ");
    $stmt->bind_param("s", $periode);
    $stmt->execute();
    $res = $stmt->get_result();

    $data = [];
    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
    $stmt->close();

    return $data;
}
