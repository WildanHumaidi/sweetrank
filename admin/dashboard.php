<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();

$conn = getConnection();

// ===== Statistik utama =====
$totalPenjualan = $conn->query("SELECT COALESCE(SUM(total_pendapatan),0) AS total FROM penjualan")->fetch_assoc()['total'];
$totalTransaksi = $conn->query("SELECT COUNT(*) AS total FROM penjualan")->fetch_assoc()['total'];
$totalMenu = $conn->query("SELECT COUNT(*) AS total FROM menu WHERE status='aktif'")->fetch_assoc()['total'];
$stokRendah = $conn->query("SELECT COUNT(*) AS total FROM menu WHERE stok <= stok_minimum AND status='aktif'")->fetch_assoc()['total'];

// ===== Menu terlaris (top 5 berdasarkan jumlah terjual) =====
$menuTerlaris = $conn->query("
    SELECT m.nama_menu, k.nama_kategori, COALESCE(SUM(dp.jumlah_terjual),0) AS total_terjual
    FROM menu m
    LEFT JOIN kategori k ON k.id = m.kategori_id
    LEFT JOIN detail_penjualan dp ON dp.menu_id = m.id
    WHERE m.status='aktif'
    GROUP BY m.id, m.nama_menu, k.nama_kategori
    ORDER BY total_terjual DESC
    LIMIT 5
");

// ===== Stok menipis =====
$stokMenipis = $conn->query("
    SELECT m.nama_menu, k.nama_kategori, m.stok, m.stok_minimum
    FROM menu m
    LEFT JOIN kategori k ON k.id = m.kategori_id
    WHERE m.stok <= m.stok_minimum AND m.status='aktif'
    ORDER BY m.stok ASC
    LIMIT 8
");

$activePage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SweetRank</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tabler-icons/2.47.0/iconfont/tabler-icons.min.css">
</head>
<body>
<div class="admin-wrapper">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <h1>Dashboard</h1>
            <div class="user-info">
                Halo, <strong><?= htmlspecialchars($_SESSION['admin_nama']) ?></strong>
            </div>
        </div>

        <!-- Statistik -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="label">Total Penjualan</div>
                <div class="value">Rp <?= number_format($totalPenjualan, 0, ',', '.') ?></div>
            </div>
            <div class="stat-card teal">
                <div class="label">Total Transaksi</div>
                <div class="value"><?= number_format($totalTransaksi, 0, ',', '.') ?></div>
            </div>
            <div class="stat-card amber">
                <div class="label">Total Menu Aktif</div>
                <div class="value"><?= number_format($totalMenu, 0, ',', '.') ?></div>
            </div>
            <div class="stat-card red">
                <div class="label">Stok Rendah</div>
                <div class="value"><?= number_format($stokRendah, 0, ',', '.') ?></div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 24px;">
            <!-- Menu Terlaris -->
            <div>
                <h3 style="margin-bottom:12px; font-size:16px;">
                    <i class="ti ti-trophy"></i> Menu Terlaris
                </h3>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Menu</th>
                                <th>Kategori</th>
                                <th>Terjual</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($menuTerlaris->num_rows === 0): ?>
                                <tr><td colspan="3">Belum ada data penjualan.</td></tr>
                            <?php endif; ?>
                            <?php while ($row = $menuTerlaris->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nama_menu']) ?></td>
                                <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
                                <td><strong><?= number_format($row['total_terjual']) ?></strong></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Stok Menipis -->
            <div>
                <h3 style="margin-bottom:12px; font-size:16px;">
                    <i class="ti ti-alert-triangle"></i> Stok Menipis
                </h3>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Menu</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                                <th>Min</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($stokMenipis->num_rows === 0): ?>
                                <tr><td colspan="4">Semua stok aman.</td></tr>
                            <?php endif; ?>
                            <?php while ($row = $stokMenipis->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nama_menu']) ?></td>
                                <td><?= htmlspecialchars($row['nama_kategori']) ?></td>
                                <td>
                                    <span class="tag <?= $row['stok'] == 0 ? 'tag-danger' : 'tag-warning' ?>">
                                        <?= $row['stok'] ?>
                                    </span>
                                </td>
                                <td><?= $row['stok_minimum'] ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
