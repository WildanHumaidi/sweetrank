<?php
// $activePage harus didefinisikan sebelum include file ini
$activePage = $activePage ?? '';
?>
<div class="sidebar">
    <div class="brand">Sweet<span>Rank</span></div>
    <a href="dashboard.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">
        <i class="ti ti-home"></i> Dashboard
    </a>
    <a href="menu.php" class="<?= $activePage === 'menu' ? 'active' : '' ?>">
        <i class="ti ti-tools-kitchen-2"></i> Kelola Menu
    </a>
    <a href="transaksi.php" class="<?= $activePage === 'transaksi' ? 'active' : '' ?>">
        <i class="ti ti-receipt"></i> Transaksi Penjualan
    </a>
    <a href="rekomendasi.php" class="<?= $activePage === 'rekomendasi' ? 'active' : '' ?>">
        <i class="ti ti-chart-bar"></i> Rekomendasi (SAW)
    </a>
    <a href="laporan.php" class="<?= $activePage === 'laporan' ? 'active' : '' ?>">
        <i class="ti ti-printer"></i> Cetak Laporan
    </a>
    <a href="pengaturan.php" class="<?= $activePage === 'pengaturan' ? 'active' : '' ?>">
        <i class="ti ti-settings"></i> Pengaturan Toko
    </a>
    <a href="password.php" class="<?= $activePage === 'password' ? 'active' : '' ?>">
        <i class="ti ti-key"></i> Ganti Password
    </a>
    <a href="logout.php" style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px;">
        <i class="ti ti-logout"></i> Logout
    </a>
</div>
