<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();

$conn = getConnection();
$message = '';
$messageType = '';

// ===== Handle Tambah Transaksi =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah') {
    requireCsrf();
    $tanggal = trim($_POST['tanggal_penjualan'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');
    $menu_ids = $_POST['menu_id'] ?? [];
    $jumlahs = $_POST['jumlah'] ?? [];

    $totalPendapatan = 0;
    $items = [];
    $stokKurang = [];

    foreach ($menu_ids as $i => $menuId) {
        $menuId = (int)$menuId;
        $jumlah = (int)($jumlahs[$i] ?? 0);
        if ($menuId > 0 && $jumlah > 0) {
            $res = $conn->query("SELECT harga, stok, nama_menu FROM menu WHERE id = $menuId");
            $row = $res->fetch_assoc();
            if ($row) {
                if ($jumlah > (int)$row['stok']) {
                    $stokKurang[] = $row['nama_menu'] . ' (minta ' . $jumlah . ', stok ' . $row['stok'] . ')';
                    continue;
                }
                $subtotal = $row['harga'] * $jumlah;
                $totalPendapatan += $subtotal;
                $items[] = [
                    'menu_id' => $menuId,
                    'jumlah' => $jumlah,
                    'harga' => $row['harga'],
                    'subtotal' => $subtotal,
                    'stok' => $row['stok']
                ];
            }
        }
    }

    // Validasi tanggal (format YYYY-MM-DD dan benar-benar tanggal yang ada)
    $tanggalValid = false;
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $tm)) {
        $tanggalValid = checkdate((int)$tm[2], (int)$tm[3], (int)$tm[1]);
    }

    if (!$tanggalValid) {
        $message = 'Tanggal penjualan tidak valid.';
        $messageType = 'danger';
    } elseif (!empty($stokKurang)) {
        $message = 'Stok tidak mencukupi untuk: ' . implode(', ', $stokKurang);
        $messageType = 'danger';
    } elseif (empty($items)) {
        $message = 'Tambahkan minimal satu item menu dengan jumlah lebih dari 0.';
        $messageType = 'danger';
    } else {
        // Insert header penjualan
        $stmt = $conn->prepare("INSERT INTO penjualan (tanggal_penjualan, total_pendapatan, keterangan) VALUES (?, ?, ?)");
        $stmt->bind_param("sds", $tanggal, $totalPendapatan, $keterangan);
        $stmt->execute();
        $penjualanId = $conn->insert_id;
        $stmt->close();

        // Insert detail + kurangi stok
        foreach ($items as $item) {
            $stmt = $conn->prepare("INSERT INTO detail_penjualan (penjualan_id, menu_id, jumlah_terjual, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiidd", $penjualanId, $item['menu_id'], $item['jumlah'], $item['harga'], $item['subtotal']);
            $stmt->execute();
            $stmt->close();

            $stokBaru = max(0, $item['stok'] - $item['jumlah']);
            $stmt = $conn->prepare("UPDATE menu SET stok = ? WHERE id = ?");
            $stmt->bind_param("ii", $stokBaru, $item['menu_id']);
            $stmt->execute();
            $stmt->close();
        }

        $message = 'Transaksi berhasil disimpan. Stok menu telah diperbarui.';
        $messageType = 'success';
    }
}

// ===== Handle Hapus Transaksi =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'hapus') {
    requireCsrf();
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare("DELETE FROM penjualan WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    $message = 'Transaksi berhasil dihapus.';
    $messageType = 'success';
}

// ===== Data =====
$menuArr = [];
$res = $conn->query("SELECT id, nama_menu, harga, stok FROM menu WHERE status='aktif' ORDER BY nama_menu");
while ($r = $res->fetch_assoc()) { $menuArr[] = $r; }

$transaksiArr = [];
$res = $conn->query("SELECT * FROM penjualan ORDER BY tanggal_penjualan DESC, id DESC LIMIT 50");
while ($r = $res->fetch_assoc()) { $transaksiArr[] = $r; }

$activePage = 'transaksi';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Penjualan - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tabler-icons/2.47.0/iconfont/tabler-icons.min.css">
    <style>
        .item-row { display: grid; grid-template-columns: 2fr 1fr auto; gap: 10px; margin-bottom: 10px; align-items: end; }
        .item-row .form-group { margin-bottom: 0; }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <h1>Transaksi Penjualan</h1>
            <button class="btn btn-primary" onclick="openModal('modalTambah')">
                <i class="ti ti-plus"></i> Tambah Transaksi
            </button>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tanggal</th>
                        <th>Total Pendapatan</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transaksiArr as $t): ?>
                    <tr>
                        <td>#<?= $t['id'] ?></td>
                        <td><?= date('d-m-Y', strtotime($t['tanggal_penjualan'])) ?></td>
                        <td>Rp <?= number_format($t['total_pendapatan'], 0, ',', '.') ?></td>
                        <td><?= htmlspecialchars($t['keterangan']) ?></td>
                        <td>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus transaksi ini? Stok tidak akan dikembalikan otomatis.')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($transaksiArr)): ?>
                        <tr><td colspan="5">Belum ada transaksi.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Transaksi -->
<div class="modal-overlay" id="modalTambah">
    <div class="modal-box" style="max-width: 560px;">
        <h2>Tambah Transaksi Penjualan</h2>
        <form method="POST" id="formTransaksi">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="tambah">
            <div class="form-group">
                <label>Tanggal Penjualan</label>
                <input type="date" name="tanggal_penjualan" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label>Keterangan</label>
                <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Penjualan harian">
            </div>

            <label style="font-weight:600; font-size:14px;">Item Terjual</label>
            <div id="itemContainer" style="margin-top:8px;"></div>
            <button type="button" class="btn btn-outline btn-sm" onclick="addItemRow()" style="margin-top:6px;">
                <i class="ti ti-plus"></i> Tambah Item
            </button>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalTambah')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Transaksi</button>
            </div>
        </form>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<script>
const menuData = <?= json_encode($menuArr) ?>;

function addItemRow() {
    const container = document.getElementById('itemContainer');
    const row = document.createElement('div');
    row.className = 'item-row';

    let options = '<option value="">-- Pilih Menu --</option>';
    menuData.forEach(m => {
        options += `<option value="${m.id}">${m.nama_menu} (Rp ${Number(m.harga).toLocaleString('id-ID')}, stok: ${m.stok})</option>`;
    });

    row.innerHTML = `
        <div class="form-group">
            <select name="menu_id[]" class="form-control" required>${options}</select>
        </div>
        <div class="form-group">
            <input type="number" name="jumlah[]" class="form-control" min="1" placeholder="Jumlah" required>
        </div>
        <button type="button" class="btn btn-danger btn-sm" onclick="this.parentElement.remove()">
            <i class="ti ti-trash"></i>
        </button>
    `;
    container.appendChild(row);
}

// Tambahkan 1 baris default saat modal dibuka
document.addEventListener('DOMContentLoaded', () => addItemRow());
</script>
</body>
</html>
