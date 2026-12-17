<?php
require_once __DIR__ . '/config/database.php';
$conn = getConnection();

$pengaturan = $conn->query("SELECT * FROM pengaturan LIMIT 1")->fetch_assoc();

// Filter kategori
$kategoriFilter = $_GET['kategori'] ?? '';

$kategoriArr = [];
$res = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");
while ($r = $res->fetch_assoc()) { $kategoriArr[] = $r; }

$sql = "SELECT m.*, k.nama_kategori FROM menu m LEFT JOIN kategori k ON k.id = m.kategori_id WHERE m.status='aktif'";
if ($kategoriFilter !== '') {
    $kategoriFilter = (int)$kategoriFilter;
    $sql .= " AND m.kategori_id = $kategoriFilter";
}
$sql .= " ORDER BY m.is_favorit DESC, m.nama_menu";

$menuArr = [];
$res = $conn->query($sql);
while ($r = $res->fetch_assoc()) { $menuArr[] = $r; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SweetRank - Menu</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tabler-icons/2.47.0/iconfont/tabler-icons.min.css">
</head>
<body>
    <div class="navbar">
        <div class="container">
            <div class="brand">Sweet<span>Rank</span></div>
            <nav>
                <a href="index.php" class="active">Menu</a>
                <a href="rekomendasi.php">Rekomendasi</a>
                <a href="login.php"><i class="ti ti-lock"></i> Admin</a>
            </nav>
        </div>
    </div>

    <div class="hero">
        <div class="container">
            <h1>Menu Favorit Kamu di SweetRank</h1>
            <p>Gurih, lembut, dan bikin nagih — pilih menu favoritmu di bawah ini!</p>
        </div>
    </div>

    <div class="section container">
        <h2 class="section-title">Daftar Menu</h2>
        <p class="section-subtitle">Semua menu seharga Rp 2.500 / pcs</p>

        <div class="filter-tabs">
            <a href="index.php"><button class="<?= $kategoriFilter === '' ? 'active' : '' ?>">Semua</button></a>
            <?php foreach ($kategoriArr as $k): ?>
                <a href="?kategori=<?= $k['id'] ?>">
                    <button class="<?= (string)$kategoriFilter === (string)$k['id'] ? 'active' : '' ?>">
                        <?= htmlspecialchars($k['nama_kategori']) ?>
                    </button>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="grid">
            <?php foreach ($menuArr as $m): ?>
            <div class="card">
                <div class="card-img-wrapper">
                    <div class="card-img">
                        <?php if ($m['gambar']): ?>
                            <img src="uploads/<?= htmlspecialchars($m['gambar']) ?>" alt="<?= htmlspecialchars($m['nama_menu']) ?>">
                        <?php else: ?>
                            <i class="ti ti-photo" style="font-size:32px;"></i>
                        <?php endif; ?>
                    </div>
                    <?php if ($m['is_favorit']): ?>
                        <div class="badge-favorit"><i class="ti ti-heart"></i> Favorit</div>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <span class="card-category"><?= htmlspecialchars($m['nama_kategori']) ?></span>
                    <div class="card-title"><?= htmlspecialchars($m['nama_menu']) ?></div>
                    <p style="font-size:13px; color:var(--text-light); min-height:36px;">
                        <?= htmlspecialchars($m['deskripsi']) ?>
                    </p>
                    <div class="card-price">Rp <?= number_format($m['harga'], 0, ',', '.') ?></div>
                    <div class="card-stock">
                        <?php if ($m['stok'] > $m['stok_minimum']): ?>
                            <i class="ti ti-circle-check" style="color:#5a9a68;"></i> Stok tersedia
                        <?php elseif ($m['stok'] > 0): ?>
                            <i class="ti ti-alert-triangle" style="color:var(--warning);"></i> Stok terbatas (<?= $m['stok'] ?>)
                        <?php else: ?>
                            <i class="ti ti-circle-x" style="color:var(--danger);"></i> Stok habis
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($menuArr)): ?>
                <p>Belum ada menu tersedia.</p>
            <?php endif; ?>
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
