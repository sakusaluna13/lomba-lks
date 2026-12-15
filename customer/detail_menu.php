
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT m.*, k.nama_kategori
     FROM menu m
     LEFT JOIN kategori k ON m.kategori_id = k.id
     WHERE m.id = ? AND m.status = 'tersedia' LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$menu) {
    set_flash('danger', 'Menu tidak ditemukan atau sedang tidak tersedia.');
    redirect(base_url('customer/menu.php'));
}

$page_title = 'Detail Menu';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <a href="<?= base_url('customer/menu.php') ?>" class="btn btn-light mb-3">
        <i class="bi bi-arrow-left"></i> Kembali ke Menu
    </a>

    <div class="card shadow-sm">
        <div class="row g-0">
            <div class="col-md-5">
                <?php if ($menu['gambar']): ?>
                    <img src="<?= base_url('assets/images/' . rawurlencode($menu['gambar'])) ?>"
                         class="w-100 h-100" style="object-fit:cover;min-height:300px"
                         alt="<?= e($menu['nama_menu']) ?>">
                <?php else: ?>
                    <div class="bg-light d-flex align-items-center justify-content-center"
                         style="min-height:300px">
                        <i class="bi bi-image fs-1 text-secondary"></i>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-md-7">
                <div class="card-body p-4">
                    <small class="text-muted"><?= e($menu['nama_kategori'] ?? 'Umum') ?></small>
                    <h2><?= e($menu['nama_menu']) ?></h2>
                    <h4 class="text-primary"><?= rupiah($menu['harga']) ?></h4>
                    <p><?= nl2br(e($menu['deskripsi'] ?? 'Tidak ada deskripsi.')) ?></p>
                    <p>Stok tersedia: <strong><?= (int)$menu['stok'] ?></strong></p>

                    <form action="<?= base_url('customer/add_order.php') ?>" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="menu_id" value="<?= $menu['id'] ?>">

                        <div class="mb-3" style="max-width:150px">
                            <label class="form-label">Jumlah</label>
                            <input type="number" name="jumlah" class="form-control"
                                   value="1" min="1" max="<?= (int)$menu['stok'] ?>" required>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-cart-plus"></i> Tambahkan ke Keranjang
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
