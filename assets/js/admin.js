// ============================================
// Admin JS - Modal handling
// ============================================

function openModal(id) {
    document.getElementById(id).classList.add('active');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

function openEditModal(menu) {
    document.getElementById('edit_id').value = menu.id;
    document.getElementById('edit_nama').value = menu.nama_menu;
    document.getElementById('edit_kategori').value = menu.kategori_id;
    document.getElementById('edit_harga').value = menu.harga;
    document.getElementById('edit_stok').value = menu.stok;
    document.getElementById('edit_stok_minimum').value = menu.stok_minimum;
    document.getElementById('edit_deskripsi').value = menu.deskripsi || '';
    document.getElementById('edit_gambar').value = menu.gambar || '';
    document.getElementById('edit_is_favorit').checked = menu.is_favorit == 1;
    document.getElementById('edit_status').value = menu.status;
    openModal('modalEdit');
}

// Tutup modal jika klik di luar area modal
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('active');
    }
});
