<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();

$conn = getConnection();
$message = '';
$messageType = '';

// ===== Handle Tambah Menu =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah') {
    requireCsrf();
    $nama = trim($_POST['nama_menu']);
    $kategori_id = (int)$_POST['kategori_id'];
    $harga = (float)$_POST['harga'];
    $stok = (int)$_POST['stok'];
    $stok_minimum = (int)$_POST['stok_minimum'];
    $deskripsi = trim($_POST['deskripsi']);
    $gambar = trim($_POST['gambar']);
    $is_favorit = isset($_POST['is_favorit']) ? 1 : 0;

    if ($nama === '' || $harga <= 0) {
        $message = 'Nama menu dan harga wajib diisi dengan benar.';
        $messageType = 'danger';
    } else {
        $stmt = $conn->prepare("INSERT INTO menu (kategori_id, nama_menu, harga, stok, stok_minimum, deskripsi, gambar, is_favorit, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'aktif')");
        $stmt->bind_param("isdiissi", $kategori_id, $nama, $harga, $stok, $stok_minimum, $deskripsi, $gambar, $is_favorit);
        $stmt->execute();
        $stmt->close();
        $message = 'Menu baru berhasil ditambahkan.';
        $messageType = 'success';
    }
}

// ===== Handle Edit Menu (harga, stok, dll) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    requireCsrf();
    $id = (int)$_POST['id'];
    $nama = trim($_POST['nama_menu']);
    $kategori_id = (int)$_POST['kategori_id'];
    $harga = (float)$_POST['harga'];
    $stok = (int)$_POST['stok'];
    $stok_minimum = (int)$_POST['stok_minimum'];
    $deskripsi = trim($_POST['deskripsi']);
    $gambar = trim($_POST['gambar']);
    $is_favorit = isset($_POST['is_favorit']) ? 1 : 0;
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE menu SET kategori_id=?, nama_menu=?, harga=?, stok=?, stok_minimum=?, deskripsi=?, gambar=?, is_favorit=?, status=? WHERE id=?");
    $stmt->bind_param("isdiissisi", $kategori_id, $nama, $harga, $stok, $stok_minimum, $deskripsi, $gambar, $is_favorit, $status, $id);
    $stmt->execute();
    $stmt->close();
    $message = 'Menu berhasil diperbarui.';
    $messageType = 'success';
}

// ===== Handle Hapus Menu =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'hapus') {
    requireCsrf();
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare("DELETE FROM menu WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    $message = 'Menu berhasil dihapus.';
    $messageType = 'success';
}

// ===== Ambil data =====
$kategoriList = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");
$kategoriArr = [];
$kategoriList->data_seek(0);
while ($k = $kategoriList->fetch_assoc()) { $kategoriArr[] = $k; }

$menuList = $conn->query("
    SELECT m.*, k.nama_kategori
    FROM menu m
    LEFT JOIN kategori k ON k.id = m.kategori_id
    ORDER BY m.id DESC
");
$menuArr = [];
while ($m = $menuList->fetch_assoc()) { $menuArr[] = $m; }

$activePage = 'menu';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tabler-icons/2.47.0/iconfont/tabler-icons.min.css">
</head>
<body>
<div class="admin-wrapper">
    <?php include '_sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <h1>Kelola Menu</h1>
            <button class="btn btn-primary" onclick="openModal('modalTambah')">
                <i class="ti ti-plus"></i> Tambah Menu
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
                        <th>Nama Menu</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Stok Min</th>
                        <th>Status</th>
                        <th>Favorit</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($menuArr as $m): ?>
                    <tr>
                        <td>#<?= $m['id'] ?></td>
                        <td><?= htmlspecialchars($m['nama_menu']) ?></td>
                        <td><?= htmlspecialchars($m['nama_kategori']) ?></td>
                        <td>Rp <?= number_format($m['harga'], 0, ',', '.') ?></td>
                        <td>
                            <?php if ($m['stok'] <= $m['stok_minimum']): ?>
                                <span class="tag tag-danger"><?= $m['stok'] ?></span>
                            <?php else: ?>
                                <span class="tag tag-success"><?= $m['stok'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= $m['stok_minimum'] ?></td>
                        <td>
                            <span class="tag <?= $m['status'] === 'aktif' ? 'tag-success' : 'tag-danger' ?>">
                                <?= htmlspecialchars($m['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($m['is_favorit']): ?>
                                <span class="tag tag-success"><i class="ti ti-heart"></i> Favorit</span>
                            <?php else: ?>
                                <span style="color:var(--text-light); font-size:13px;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-outline btn-sm" onclick='openEditModal(<?= json_encode($m) ?>)'>
                                <i class="ti ti-edit"></i> Edit
                            </button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus menu ini?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($menuArr)): ?>
                        <tr><td colspan="8">Belum ada menu.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Menu -->
<div class="modal-overlay" id="modalTambah">
    <div class="modal-box">
        <h2>Tambah Menu Baru</h2>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="tambah">
            <div class="form-group">
                <label>Nama Menu</label>
                <input type="text" name="nama_menu" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori_id" class="form-control" required>
                    <?php foreach ($kategoriArr as $k): ?>
                        <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Harga (Rp)</label>
                <input type="number" name="harga" class="form-control" min="0" step="100" required>
            </div>
            <div class="form-group">
                <label>Stok Awal</label>
                <input type="number" name="stok" class="form-control" min="0" value="0" required>
            </div>
            <div class="form-group">
                <label>Stok Minimum (batas peringatan)</label>
                <input type="number" name="stok_minimum" class="form-control" min="0" value="5" required>
            </div>
            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="deskripsi" class="form-control" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label>Nama File Gambar (di folder uploads/)</label>
                <input type="text" name="gambar" class="form-control" placeholder="contoh: donat_baru.jpg">
            </div>
            <div class="form-group">
                <label style="display:flex; align-items:center; gap:8px; font-weight:500;">
                    <input type="checkbox" name="is_favorit" style="width:auto;"> Tandai sebagai menu favorit
                </label>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalTambah')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Menu -->
<div class="modal-overlay" id="modalEdit">
    <div class="modal-box">
        <h2>Edit Menu</h2>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group">
                <label>Nama Menu</label>
                <input type="text" name="nama_menu" id="edit_nama" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori_id" id="edit_kategori" class="form-control" required>
                    <?php foreach ($kategoriArr as $k): ?>
                        <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Harga (Rp)</label>
                <input type="number" name="harga" id="edit_harga" class="form-control" min="0" step="100" required>
            </div>
            <div class="form-group">
                <label>Stok</label>
                <input type="number" name="stok" id="edit_stok" class="form-control" min="0" required>
            </div>
            <div class="form-group">
                <label>Stok Minimum</label>
                <input type="number" name="stok_minimum" id="edit_stok_minimum" class="form-control" min="0" required>
            </div>
            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="deskripsi" id="edit_deskripsi" class="form-control" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label>Nama File Gambar (di folder uploads/)</label>
                <input type="text" name="gambar" id="edit_gambar" class="form-control" placeholder="contoh: donat_baru.jpg">
            </div>
            <div class="form-group">
                <label style="display:flex; align-items:center; gap:8px; font-weight:500;">
                    <input type="checkbox" name="is_favorit" id="edit_is_favorit" style="width:auto;"> Tandai sebagai menu favorit
                </label>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="edit_status" class="form-control" required>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalEdit')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
</body>
</html>
