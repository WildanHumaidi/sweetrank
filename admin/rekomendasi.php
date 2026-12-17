<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/saw.php';
requireLogin();

$conn = getConnection();

$periode = trim($_GET['periode'] ?? '');
$errorPeriode = '';
$pesanSimpan = '';
$pesanSimpanTipe = '';
$hasil = [];
$riwayat = [];

// Simpan hasil SAW ke tabel hasil_saw
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'simpan') {
    requireCsrf();
    $periodeSimpan = trim($_POST['periode'] ?? '');

    if (!preg_match('/^\d{4}-\d{2}$/', $periodeSimpan)) {
        $pesanSimpan = 'Periode tidak valid, hasil tidak disimpan.';
        $pesanSimpanTipe = 'danger';
    } else {
        $hasilSimpan = hitungSAW($periodeSimpan);
        if (empty($hasilSimpan)) {
            $pesanSimpan = 'Tidak ada data penjualan pada periode tersebut, hasil tidak disimpan.';
            $pesanSimpanTipe = 'danger';
        } else {
            $jumlah = simpanHasilSAW($periodeSimpan, $hasilSimpan);
            $pesanSimpan = $jumlah . ' baris hasil SAW berhasil disimpan untuk periode ' .
                           date('F Y', strtotime($periodeSimpan . '-01')) . '.';
            $pesanSimpanTipe = 'success';
        }
    }
    $periode = $periodeSimpan;
}

if (isset($_GET['periode']) || $periode !== '') {
    if ($periode === '') {
        $errorPeriode = 'Harap isi periode (bulan) terlebih dahulu sebelum menghitung rekomendasi.';
    } else {
        $hasil = hitungSAW($periode);
        if (!empty($hasil)) {
            $riwayat = riwayatHasilSAW($periode);
        }
    }
}

$activePage = 'rekomendasi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekomendasi SAW - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tabler-icons/2.47.0/iconfont/tabler-icons.min.css">
</head>
<body>
<div class="admin-wrapper">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <h1>Rekomendasi Menu (Metode SAW)</h1>
        </div>

        <!-- Info Bobot Kriteria -->
        <h3 style="margin-bottom:10px; font-size:15px; color:var(--primary-dark);">Bobot Kriteria</h3>
        <div class="table-wrapper" style="margin-bottom:20px;">
            <table>
                <thead>
                    <tr><th>Kode</th><th>Kriteria</th><th>Tipe</th><th>Bobot</th></tr>
                </thead>
                <tbody>
                    <tr><td>C1</td><td>Jumlah Penjualan</td><td><span class="tag tag-success">benefit</span></td><td>0.40</td></tr>
                    <tr><td>C2</td><td>Frekuensi Transaksi</td><td><span class="tag tag-success">benefit</span></td><td>0.15</td></tr>
                    <tr><td>C3</td><td>Perputaran Stok</td><td><span class="tag tag-success">benefit</span></td><td>0.20</td></tr>
                    <tr><td>C4</td><td>Harga</td><td><span class="tag tag-danger">cost</span></td><td>0.25</td></tr>
                    <tr style="background:var(--cream);">
                        <td colspan="3"><strong>Total Bobot</strong></td>
                        <td><strong>1.00</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Filter Periode (wajib) -->
        <form method="GET" id="formPeriode" style="margin: 20px 0; display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <label style="font-weight:600; font-size:14px;">Periode (bulan): <span style="color:var(--danger);">*</span></label>
            <input type="month" name="periode" id="inputPeriode"
                value="<?= htmlspecialchars($periode) ?>"
                class="form-control" style="max-width:200px;"
                required>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="ti ti-calculator"></i> Hitung SAW
            </button>
            <?php if (!empty($hasil)): ?>
                <a href="laporan.php?periode=<?= urlencode($periode) ?>" class="btn btn-outline btn-sm" style="margin-left:auto;">
                    <i class="ti ti-printer"></i> Cetak Laporan PDF
                </a>
            <?php endif; ?>
            <?php if ($periode !== ''): ?>
                <a href="rekomendasi.php" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
        </form>

        <?php if ($pesanSimpan): ?>
            <div class="alert alert-<?= $pesanSimpanTipe ?>">
                <i class="ti <?= $pesanSimpanTipe === 'success' ? 'ti-circle-check' : 'ti-alert-circle' ?>"></i>
                <?= htmlspecialchars($pesanSimpan) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorPeriode): ?>
            <div class="alert alert-danger">
                <i class="ti ti-alert-circle"></i> <?= htmlspecialchars($errorPeriode) ?>
            </div>
        <?php endif; ?>

        <?php if ($periode === '' && !isset($_GET['periode'])): ?>
            <div class="alert" style="background:rgba(180,142,214,0.1); border:1px solid var(--border); color:var(--primary-dark);">
                <i class="ti ti-info-circle"></i> Pilih periode bulan di atas lalu klik <strong>Hitung SAW</strong> untuk melihat hasil rekomendasi.
            </div>
        <?php elseif (!empty($hasil)): ?>
            <!-- Hasil SAW -->
            <h3 style="margin-bottom:12px; font-size:15px; color:var(--primary-dark);">
                Hasil Perhitungan & Ranking — Periode: <?= date('F Y', strtotime($periode . '-01')) ?>
            </h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Ranking</th>
                            <th>Menu</th>
                            <th>Kategori</th>
                            <th>C1: Terjual</th>
                            <th>C2: Frekuensi</th>
                            <th>C3: Perputaran (%)</th>
                            <th>C4: Harga</th>
                            <th>R1</th>
                            <th>R2</th>
                            <th>R3</th>
                            <th>R4</th>
                            <th>Nilai (V)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil as $h): ?>
                        <tr>
                            <td>
                                <span class="tag <?= $h['ranking'] <= 3 ? 'tag-success' : 'tag-warning' ?>">
                                    #<?= $h['ranking'] ?>
                                </span>
                            </td>
                            <td><strong><?= htmlspecialchars($h['nama_menu']) ?></strong></td>
                            <td><?= htmlspecialchars($h['nama_kategori']) ?></td>
                            <td><?= number_format($h['c1_terjual']) ?></td>
                            <td><?= number_format($h['c2_frekuensi']) ?></td>
                            <td><?= number_format($h['c3_perputaran'], 2) ?>%</td>
                            <td>Rp <?= number_format($h['c4_harga'], 0, ',', '.') ?></td>
                            <td><?= number_format($h['r1'], 4) ?></td>
                            <td><?= number_format($h['r2'], 4) ?></td>
                            <td><?= number_format($h['r3'], 4) ?></td>
                            <td><?= number_format($h['r4'], 4) ?></td>
                            <td><strong><?= number_format($h['nilai_preferensi'], 4) ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="ket">
            Nilai preferensi: <code>V = (0,40 &times; R1) + (0,15 &times; R2) + (0,20 &times; R3) + (0,25 &times; R4)</code>.
            Alternatif diurutkan dari nilai V terbesar ke terkecil.
        </p>

        <!-- Simpan hasil ke tabel hasil_saw -->
        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin:16px 0;">
            <form method="POST" style="margin:0;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="simpan">
                <input type="hidden" name="periode" value="<?= htmlspecialchars($periode) ?>">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="ti ti-device-floppy"></i> Simpan Hasil ke Riwayat
                </button>
            </form>
            <span style="font-size:12px; color:var(--text-light);">
                Menyimpan hasil periode ini ke tabel <code>hasil_saw</code>. Menyimpan ulang akan memperbarui data lama, bukan menduplikasi.
            </span>
        </div>

        <?php if (!empty($riwayat)): ?>
            <!-- Riwayat tersimpan -->
            <h3 style="margin:24px 0 12px; font-size:15px; color:var(--primary-dark);">
                <i class="ti ti-history"></i> Riwayat Tersimpan — <?= date('F Y', strtotime($periode . '-01')) ?>
            </h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Ranking</th>
                            <th>Menu</th>
                            <th>Kategori</th>
                            <th>C1: Terjual</th>
                            <th>C2: Frekuensi</th>
                            <th>C3: Perputaran (%)</th>
                            <th>Nilai (V)</th>
                            <th>Disimpan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td>
                                <span class="tag <?= $r['ranking'] <= 3 ? 'tag-success' : 'tag-warning' ?>">
                                    #<?= (int)$r['ranking'] ?>
                                </span>
                            </td>
                            <td><strong><?= htmlspecialchars($r['nama_menu'] ?? '(menu dihapus)') ?></strong></td>
                            <td><?= htmlspecialchars($r['nama_kategori'] ?? '-') ?></td>
                            <td><?= number_format((float)$r['c1_terjual'], 0, ',', '.') ?></td>
                            <td><?= number_format((float)$r['c2_frekuensi'], 0, ',', '.') ?></td>
                            <td><?= number_format((float)$r['c3_perputaran'], 2, ',', '.') ?>%</td>
                            <td><strong><?= number_format((float)$r['nilai_preferensi'], 4, ',', '.') ?></strong></td>
                            <td style="font-size:12px; color:var(--text-light);">
                                <?= date('d-m-Y H:i', strtotime($r['created_at'])) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="alert" style="background:rgba(180,142,214,0.08); border:1px solid var(--border); color:var(--text); font-size:13px;">
                <strong>Rumus SAW:</strong><br>
                Normalisasi benefit: r<sub>ij</sub> = x<sub>ij</sub> / max(x<sub>j</sub>) &nbsp;|&nbsp;
                Normalisasi cost: r<sub>ij</sub> = min(x<sub>j</sub>) / x<sub>ij</sub><br>
                Nilai preferensi: <strong>V<sub>i</sub> = (0.40×R1) + (0.15×R2) + (0.20×R3) + (0.25×R4)</strong><br>
                Perputaran Stok = Jumlah Terjual / (Stok + Jumlah Terjual) × 100
            </div>
        <?php elseif (isset($_GET['periode']) && $periode !== ''): ?>
            <div class="alert alert-danger">
                <i class="ti ti-info-circle"></i> Tidak ada data penjualan untuk periode <strong><?= date('F Y', strtotime($periode . '-01')) ?></strong>.
                Coba pilih bulan lain.
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Validasi client-side: periode wajib diisi
document.getElementById('formPeriode').addEventListener('submit', function(e) {
    const val = document.getElementById('inputPeriode').value.trim();
    if (!val) {
        e.preventDefault();
        alert('⚠️ Harap isi periode (bulan) terlebih dahulu!');
    }
});
</script>
</body>
</html>
