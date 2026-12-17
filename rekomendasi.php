<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/saw.php';

$conn = getConnection();
$pengaturan = $conn->query("SELECT * FROM pengaturan LIMIT 1")->fetch_assoc();

// Gunakan bulan ini; kalau belum ada transaksi bulan ini, pakai periode terakhir yang ada datanya
$periode = date('Y-m');
$hasil = hitungSAW($periode);

if (empty($hasil)) {
    $periodeTerakhir = periodeTerakhir();
    if ($periodeTerakhir !== null && $periodeTerakhir !== $periode) {
        $hasil = hitungSAW($periodeTerakhir);
        if (!empty($hasil)) {
            $periode = $periodeTerakhir;
        }
    }
}

$menuMeta = [];
$res = $conn->query("SELECT id, gambar, is_favorit FROM menu");
while ($r = $res->fetch_assoc()) { $menuMeta[$r['id']] = $r; }

foreach ($hasil as &$h) {
    $h['gambar'] = $menuMeta[$h['menu_id']]['gambar'] ?? null;
    $h['is_favorit'] = $menuMeta[$h['menu_id']]['is_favorit'] ?? 0;
}

// Nilai maksimum untuk skala bar visual (0-100%)
$maxNilai = 0;
foreach ($hasil as $h) {
    if ($h['nilai_preferensi'] > $maxNilai) $maxNilai = $h['nilai_preferensi'];
}
$maxNilai = $maxNilai > 0 ? $maxNilai : 1;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekomendasi Menu - SweetRank</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tabler-icons/2.47.0/iconfont/tabler-icons.min.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <div class="brand">Sweet<span>Rank</span></div>
            <nav>
                <a href="index.php">Menu</a>
                <a href="rekomendasi.php" class="active">Rekomendasi</a>
                <a href="login.php"><i class="ti ti-lock"></i> Admin</a>
            </nav>
        </div>
    </div>

    <div class="hero">
        <div class="container">
            <h1><i class="ti ti-star"></i> Rekomendasi Menu Terbaik</h1>
            <p>Dihitung otomatis berdasarkan data penjualan menggunakan metode SAW (Simple Additive Weighting)</p>
        </div>
    </div>

    <div class="section container">
        <h2 class="section-title">Ranking Rekomendasi</h2>
        <p class="section-subtitle">Semakin tinggi skor, semakin direkomendasikan berdasarkan penjualan, pendapatan, dan frekuensi transaksi</p>
        <?php if (!empty($hasil)): ?>
            <p class="section-subtitle">Periode data: <strong><?= date('F Y', strtotime($periode . '-01')) ?></strong></p>
        <?php endif; ?>

        <div class="grid">
            <?php if (empty($hasil)): ?>
                <p>Belum ada data penjualan untuk menghitung rekomendasi.</p>
            <?php endif; ?>

            <?php foreach ($hasil as $h): ?>
            <div class="card">
                <div class="card-img-wrapper">
                    <div class="card-img">
                        <?php if ($h['gambar']): ?>
                            <img src="uploads/<?= htmlspecialchars($h['gambar']) ?>" alt="<?= htmlspecialchars($h['nama_menu']) ?>">
                        <?php else: ?>
                            <i class="ti ti-photo" style="font-size:32px;"></i>
                        <?php endif; ?>
                    </div>
                    <div class="badge-rank">
                        <i class="ti ti-trophy" style="font-size:12px;"></i> Ranking #<?= $h['ranking'] ?>
                    </div>
                    <?php if ($h['is_favorit']): ?>
                        <div class="badge-favorit"><i class="ti ti-heart"></i> Favorit</div>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <span class="card-category"><?= htmlspecialchars($h['nama_kategori']) ?></span>
                    <div class="card-title"><?= htmlspecialchars($h['nama_menu']) ?></div>
                    <div class="card-price">Rp <?= number_format($h['harga'], 0, ',', '.') ?></div>

                    <div class="score-bar-wrap">
                        <div class="score-bar" style="width: <?= round(($h['nilai_preferensi'] / $maxNilai) * 100) ?>%;"></div>
                    </div>
                    <div class="score-text">
                        Skor SAW: <strong><?= number_format($h['nilai_preferensi'], 4) ?></strong>
                        &middot; Terjual: <?= number_format($h['c1_terjual']) ?> pcs
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="footer">
        &copy; <?= date('Y') ?> SweetRank &mdash; Sistem Penunjang Keputusan Rekomendasi Menu
        <div class="footer-info">
            <i class="ti ti-map-pin"></i> <?= htmlspecialchars($pengaturan['alamat']) ?>
            &nbsp;|&nbsp;
            <i class="ti ti-clock"></i> <?= date('H.i', strtotime($pengaturan['jam_buka'])) ?> - <?= date('H.i', strtotime($pengaturan['jam_tutup'])) ?>
        </div>
    </div>
</body>
</html>
