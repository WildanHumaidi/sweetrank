<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/saw.php';
requireLogin();

$activePage = 'laporan';
$conn = getConnection();
$pengaturan = $conn->query("SELECT * FROM pengaturan LIMIT 1")->fetch_assoc();

$NAMA_BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function tanggalIndo($timestamp, $namaBulan) {
    return date('j', $timestamp) . ' ' . $namaBulan[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp);
}

// Bulan yang benar-benar punya transaksi
$bulanAdaData = [];
$res = $conn->query("SELECT DISTINCT DATE_FORMAT(tanggal_penjualan, '%Y-%m') AS p
                     FROM penjualan ORDER BY p DESC");
while ($r = $res->fetch_assoc()) {
    $bulanAdaData[$r['p']] = true;
}

// Pilihan tahun: 12 bulan terakhir + tahun yang punya data
$pilihanPeriode = [];
$kursor = strtotime(date('Y-m-01'));
for ($i = 0; $i < 12; $i++) {
    $pilihanPeriode[date('Y-m', $kursor)] = true;
    $kursor = strtotime('-1 month', $kursor);
}
foreach (array_keys($bulanAdaData) as $p) {
    $pilihanPeriode[$p] = true;
}

$tahunList = [];
foreach (array_keys($pilihanPeriode) as $p) {
    $tahunList[substr($p, 0, 4)] = true;
}
$tahunList = array_keys($tahunList);
rsort($tahunList);

// ============================================================
// Parameter pilihan bulan
// ============================================================
$tahun   = trim($_GET['tahun'] ?? '');
$bulan   = trim($_GET['bulan'] ?? '');

// Dukungan ?periode=YYYY-MM dari tombol di halaman Rekomendasi
if (isset($_GET['periode']) && preg_match('/^(\d{4})-(\d{2})$/', $_GET['periode'], $m)) {
    $tahun = $m[1];
    $bulan = $m[2];
}

$dipilih = ($tahun !== '' || $bulan !== '' || isset($_GET['periode']));

$hasil = [];
$rekap = null;
$detailHarian = [];
$error = '';
$judulPeriode = '-';

if ($tahun !== '' && $bulan !== '') {
    $nBulan = (int)$bulan;
    $nTahun = (int)$tahun;

    if (!checkdate($nBulan, 1, $nTahun)) {
        $error = 'Bulan atau tahun yang dipilih tidak valid.';
    } else {
        $periode = sprintf('%04d-%02d', $nTahun, $nBulan);
        $judulPeriode = $NAMA_BULAN[$nBulan] . ' ' . $nTahun;
        $hasil = hitungSAW($periode);

        if (empty($hasil)) {
            $error = 'Tidak ada data penjualan pada bulan ' . $judulPeriode . '. Silakan pilih bulan lain.';
        } else {
            $awal  = sprintf('%04d-%02d-01', $nTahun, $nBulan);
            $akhir = date('Y-m-d', strtotime($awal . ' +1 month'));

            $stmt = $conn->prepare("SELECT COUNT(*) AS jml, COALESCE(SUM(total_pendapatan), 0) AS total
                                    FROM penjualan
                                    WHERE tanggal_penjualan >= ? AND tanggal_penjualan < ?");
            $stmt->bind_param("ss", $awal, $akhir);
            $stmt->execute();
            $rekap = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $stmt = $conn->prepare("
                SELECT p.id, p.tanggal_penjualan, p.keterangan, p.total_pendapatan,
                       COALESCE(SUM(dp.jumlah_terjual), 0) AS total_pcs
                FROM penjualan p
                LEFT JOIN detail_penjualan dp ON dp.penjualan_id = p.id
                WHERE p.tanggal_penjualan >= ? AND p.tanggal_penjualan < ?
                GROUP BY p.id, p.tanggal_penjualan, p.keterangan, p.total_pendapatan
                ORDER BY p.tanggal_penjualan ASC, p.id ASC
            ");
            $stmt->bind_param("ss", $awal, $akhir);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                $detailHarian[] = $r;
            }
            $stmt->close();
        }
    }
} elseif ($dipilih) {
    $error = 'Pilih bulan dan tahun terlebih dahulu.';
}

$siapCetak = ($error === '' && !empty($hasil) && $rekap !== null);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan - SweetRank</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tabler-icons/2.47.0/iconfont/tabler-icons.min.css">
    <style>
        /* ===== Tampilan layar (tema admin) ===== */
        .filter-card {
            background: #fff; border: 1px solid var(--border); border-radius: 12px;
            padding: 20px 22px; box-shadow: var(--shadow);
        }
        .filter-card h3 { font-size: 15px; color: var(--primary-dark); margin-bottom: 4px; }
        .filter-card p.hint { font-size: 13px; color: var(--text-light); margin-bottom: 16px; }
        .filter-row { display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap; }
        .filter-row .form-group { margin-bottom: 0; min-width: 170px; }
        .filter-row .btn { border-radius: 8px; }
        .badge-data {
            display: inline-block; font-size: 11px; padding: 3px 9px; border-radius: 20px;
            background: rgba(143,201,155,0.18); color: #4e8a5c; margin: 2px 2px 0 0;
        }
        .badge-kosong {
            display: inline-block; font-size: 11px; padding: 3px 9px; border-radius: 20px;
            background: rgba(150,150,150,0.15); color: #888;
        }

        /* ===== Kertas laporan ===== */
        .paper-wrap { margin-top: 24px; }
        .paper {
            background: #fff; max-width: 210mm; margin: 0 auto; padding: 15mm 14mm;
            border: 1px solid var(--border); border-radius: 8px; box-shadow: var(--shadow);
        }

        .kop { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 16px; }
        .kop .toko { font-size: 19px; font-weight: 700; letter-spacing: .5px; margin: 0; color: #111; }
        .kop .alamat { font-size: 10px; color: #555; margin-top: 3px; }
        .kop .jam { font-size: 10px; color: #555; }

        .judul { text-align: center; margin: 18px 0 4px; }
        .judul h1 { font-size: 13px; font-weight: 700; margin: 0; text-transform: uppercase;
                    letter-spacing: .3px; color: #111; }
        .judul h2 { font-size: 12px; font-weight: 600; margin: 3px 0 0; color: #333; }
        .judul .periode { font-size: 11px; margin-top: 8px; color: #111; }

        .rekap { display: flex; gap: 10px; margin: 16px 0 20px; }
        .rekap .box { flex: 1; border: 1px solid #ccc; border-radius: 4px; padding: 8px 10px; }
        .rekap .box .lbl { font-size: 9px; color: #666; text-transform: uppercase; letter-spacing: .3px; }
        .rekap .box .val { font-size: 13px; font-weight: 700; margin-top: 2px; color: #111; }

        h3.sec {
            font-size: 11px; font-weight: 700; margin: 20px 0 6px; color: #111;
            padding-bottom: 3px; border-bottom: 1px solid #999;
        }

        .paper table { width: 100%; border-collapse: collapse; margin-bottom: 6px; table-layout: fixed; }
        .paper th, .paper td { border: 1px solid #bbb; padding: 4px 6px; font-size: 10px;
                               overflow-wrap: break-word; color: #111; }
        .paper thead th { background: #ececec; font-weight: 700; text-align: center; }
        .paper td.num { text-align: right; font-variant-numeric: tabular-nums; }
        .paper td.ctr { text-align: center; }
        .paper tbody tr:nth-child(even) td { background: #fafafa; }
        .paper tfoot td { background: #f0f0f0; font-weight: 700; }

        .ket { font-size: 9px; color: #555; margin: 4px 0 0; line-height: 1.5; }

        .ttd { margin-top: 32px; display: flex; justify-content: flex-end; }
        .ttd .blok { width: 62mm; text-align: center; font-size: 10px; color: #111; }
        .ttd .blok .ruang { height: 22mm; }
        .ttd .blok .garis { border-top: 1px solid #333; padding-top: 3px; }

        .footer-cetak {
            margin-top: 26px; padding-top: 8px; border-top: 1px solid #ccc;
            font-size: 9px; color: #666; display: flex; justify-content: space-between;
        }

        @page { size: A4 portrait; margin: 12mm 10mm; }

        @media print {
            body { background: #fff !important; margin: 0; padding: 0; }
            .no-print { display: none !important; }
            .admin-wrapper { display: block; }
            .admin-wrapper > .sidebar { display: none !important; }
            .main-content { padding: 0 !important; background: #fff !important;
                            max-width: none; overflow: visible; }
            .paper-wrap { margin: 0 !important; }
            .paper {
                max-width: none; width: auto; margin: 0; padding: 0;
                border: none; border-radius: 0; box-shadow: none;
            }
            .kop { padding-bottom: 7px; margin-bottom: 12px; }
            .kop .toko { font-size: 17px; }
            .judul { margin: 12px 0 3px; }
            .rekap { margin: 12px 0 14px; }
            .rekap .box { padding: 6px 9px; }
            .rekap .box .val { font-size: 12px; }
            h3.sec { margin: 14px 0 5px; }
            .paper th, .paper td { padding: 2.5px 5px; font-size: 9px; }
            .ket { font-size: 8.5px; }
            .ttd { margin-top: 20px; }
            .ttd .blok .ruang { height: 16mm; }
            .footer-cetak { margin-top: 14px; }

            h3.sec { break-after: avoid; page-break-after: avoid; }
            tr { break-inside: avoid; page-break-inside: avoid; }
            thead { display: table-header-group; }
            .rekap { break-inside: avoid; page-break-inside: avoid; }
            .ttd { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar no-print">
            <h1>Cetak Laporan Bulanan</h1>
            <?php if ($siapCetak): ?>
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    <i class="ti ti-printer"></i> Cetak / Simpan PDF
                </button>
            <?php endif; ?>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger no-print">
                <i class="ti ti-alert-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Form pilih bulan -->
        <div class="filter-card no-print">
            <h3><i class="ti ti-calendar"></i> Pilih Bulan Laporan</h3>
            <p class="hint">Pilih bulan yang ingin dicetak, lalu klik Tampilkan Laporan.</p>

            <form method="GET" id="formLaporan" class="filter-row">
                <div class="form-group">
                    <label>Bulan</label>
                    <select name="bulan" class="form-control" required>
                        <option value="">-- Pilih Bulan --</option>
                        <?php foreach ($NAMA_BULAN as $no => $nama): ?>
                            <option value="<?= sprintf('%02d', $no) ?>" <?= ((int)$bulan === $no) ? 'selected' : '' ?>>
                                <?= $nama ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tahun</label>
                    <select name="tahun" class="form-control" required>
                        <option value="">-- Pilih Tahun --</option>
                        <?php foreach ($tahunList as $th): ?>
                            <option value="<?= htmlspecialchars($th) ?>" <?= ((string)$tahun === (string)$th) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($th) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="min-width:auto;">
                    <button type="submit" class="btn btn-primary">
                        <i class="ti ti-search"></i> Tampilkan Laporan
                    </button>
                </div>
                <?php if ($dipilih): ?>
                <div class="form-group" style="min-width:auto;">
                    <a href="laporan.php" class="btn btn-outline">
                        <i class="ti ti-refresh"></i> Reset
                    </a>
                </div>
                <?php endif; ?>
            </form>

            <p class="hint" style="margin-top:16px; margin-bottom:0;">
                <i class="ti ti-info-circle"></i> Bulan yang punya data:
                <?php $ada = array_keys($bulanAdaData); ?>
                <?php if (empty($ada)): ?>
                    <span class="badge-kosong">belum ada transaksi</span>
                <?php else: ?>
                    <?php foreach ($ada as $p): ?>
                        <span class="badge-data"><?= $NAMA_BULAN[(int)substr($p, 5, 2)] . ' ' . substr($p, 0, 4) ?></span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </p>
        </div>

        <?php if (!$dipilih): ?>
            <div class="alert no-print" style="background:rgba(180,142,214,0.1); border:1px solid var(--border); color:var(--primary-dark); margin-top:20px;">
                <i class="ti ti-info-circle"></i> Silakan pilih bulan dan tahun terlebih dahulu, lalu klik <strong>Tampilkan Laporan</strong>.
            </div>
        <?php endif; ?>

        <?php if ($siapCetak): ?>
        <div class="paper-wrap">
            <div class="paper">

                <div class="kop">
                    <p class="toko"><?= htmlspecialchars($pengaturan['nama_toko']) ?></p>
                    <div class="alamat"><?= htmlspecialchars($pengaturan['alamat']) ?></div>
                    <div class="jam">
                        Jam Operasional:
                        <?= date('H.i', strtotime($pengaturan['jam_buka'])) ?> &ndash;
                        <?= date('H.i', strtotime($pengaturan['jam_tutup'])) ?> WIB
                    </div>
                </div>

                <div class="judul">
                    <h1>Laporan Bulanan Penjualan Menu</h1>
                    <h2>SweetRank &mdash; Sistem Rekomendasi Menu</h2>
                    <div class="periode"><strong>Bulan: <?= htmlspecialchars($judulPeriode) ?></strong></div>
                </div>

                <div class="rekap">
                    <div class="box">
                        <div class="lbl">Jumlah Transaksi</div>
                        <div class="val"><?= number_format($rekap['jml'], 0, ',', '.') ?></div>
                    </div>
                    <div class="box">
                        <div class="lbl">Total Pendapatan</div>
                        <div class="val">Rp <?= number_format($rekap['total'], 0, ',', '.') ?></div>
                    </div>
                    <div class="box">
                        <div class="lbl">Menu Dianalisis</div>
                        <div class="val"><?= count($hasil) ?> menu</div>
                    </div>
                </div>

                <h3 class="sec">1. Daftar Menu Bulan <?= htmlspecialchars($judulPeriode) ?></h3>
                <table>
                    <colgroup>
                        <col style="width:8%;">
                        <col style="width:30%;">
                        <col style="width:16%;">
                        <col style="width:46%;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Menu</th>
                            <th>Kategori</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil as $i => $h):
                            $terjual = (int)$h['c1_terjual'];
                            $keterangan = $terjual > 0
                                ? 'Terjual ' . number_format($terjual, 0, ',', '.') . ' pcs'
                                  . ' &middot; Pendapatan Rp ' . number_format($terjual * (float)$h['c4_harga'], 0, ',', '.')
                                  . ' &middot; Ranking #' . $h['ranking']
                                : 'Belum terjual bulan ini &middot; Ranking #' . $h['ranking'];
                        ?>
                        <tr>
                            <td class="ctr"><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($h['nama_menu']) ?></td>
                            <td class="ctr"><?= htmlspecialchars($h['nama_kategori']) ?></td>
                            <td><?= $keterangan ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="ctr">Total</td>
                            <td>
                                <?= number_format(array_sum(array_column($hasil, 'c1_terjual')), 0, ',', '.') ?> pcs
                                &middot; Rp <?= number_format($rekap['total'], 0, ',', '.') ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
                <p class="ket">
                    Keterangan berisi jumlah terjual (pcs), pendapatan menu, dan peringkat rekomendasi metode SAW pada bulan tersebut.
                    Ranking #1 berarti rekomendasi paling utama untuk diprioritaskan.
                </p>

                <h3 class="sec">2. Rincian Transaksi Bulan <?= htmlspecialchars($judulPeriode) ?></h3>
                <table>
                    <colgroup>
                        <col style="width:8%;">
                        <col style="width:20%;">
                        <col style="width:32%;">
                        <col style="width:14%;">
                        <col style="width:26%;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Item</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($detailHarian)): ?>
                            <tr><td colspan="5" class="ctr">Belum ada transaksi pada bulan ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($detailHarian as $i => $d): ?>
                            <tr>
                                <td class="ctr"><?= $i + 1 ?></td>
                                <td class="ctr"><?= date('d-m-Y', strtotime($d['tanggal_penjualan'])) ?></td>
                                <td><?= htmlspecialchars($d['keterangan'] ?: '-') ?></td>
                                <td class="num"><?= number_format($d['total_pcs'], 0, ',', '.') ?> pcs</td>
                                <td class="num">Rp <?= number_format($d['total_pendapatan'], 0, ',', '.') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($detailHarian)): ?>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="ctr">Total Pendapatan</td>
                            <td class="num">Rp <?= number_format($rekap['total'], 0, ',', '.') ?></td>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>

                <div class="ttd">
                    <div class="blok">
                        <div>Depok, <?= tanggalIndo(time(), $NAMA_BULAN) ?></div>
                        <div style="margin-top:2px;">Penanggung Jawab</div>
                        <div class="ruang"></div>
                        <div class="garis">(.............................................)</div>
                    </div>
                </div>

                <div class="footer-cetak">
                    <span><?= htmlspecialchars($pengaturan['nama_toko']) ?> &mdash; Laporan Bulanan</span>
                    <span>Dicetak: <?= tanggalIndo(time(), $NAMA_BULAN) ?></span>
                </div>

            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('formLaporan').addEventListener('submit', function (e) {
    const bulan = this.querySelector('select[name="bulan"]').value;
    const tahun = this.querySelector('select[name="tahun"]').value;
    if (!bulan || !tahun) {
        e.preventDefault();
        alert('Pilih bulan dan tahun terlebih dahulu.');
    }
});
</script>
</body>
</html>