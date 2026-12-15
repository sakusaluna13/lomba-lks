
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$page_title = 'Daftar Menu';

$keyword = trim($_GET['q'] ?? '');
$kategori = (int)($_GET['kategori'] ?? 0);

$sql = "SELECT m.*, k.nama_kategori
        FROM menu m
        LEFT JOIN kategori k ON m.kategori_id = k.id
        WHERE m.status = 'tersedia' AND m.stok > 0";

if ($keyword !== '') {
    $sql .= " AND m.nama_menu LIKE ?";
}
if ($kategori > 0) {
    $sql .= " AND m.kategori_id = ?";
}
$sql .= " ORDER BY m.nama_menu ASC";

$stmt = mysqli_prepare($conn, $sql);

if ($keyword !== '' && $kategori > 0) {
    $like = "%$keyword%";
    mysqli_stmt_bind_param($stmt, "si", $like, $kategori);
} elseif ($keyword !== '') {
    $like = "%$keyword%";
    mysqli_stmt_bind_param($stmt, "s", $like);
} elseif ($kategori > 0) {
    mysqli_stmt_bind_param($stmt, "i", $kategori);
}

mysqli_stmt_execute($stmt);
$menus = mysqli_stmt_get_result($stmt);

$kategori_result = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>Daftar Menu</h3>
            <p class="text-muted">Pilih makanan dan minuman favoritmu.</p>
        </div>
        <a href="<?= base_url('customer/keranjang.php') ?>" class="btn btn-primary">
            <i class="bi bi-cart"></i> Keranjang
            (<?= array_sum($_SESSION['cart'] ?? []) ?>)
        </a>
    </div>

    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-6">
            <input type="text" name="q" class="form-control"
                   placeholder="Cari nama menu..."
                   value="<?= e($keyword) ?>">
        </div>
        <div class="col-md-4">
            <select name="kategori" class="form-select">
                <option value="0">Semua kategori</option>
                <?php while ($k = mysqli_fetch_assoc($kategori_result)): ?>
                    <option value="<?= $k['id'] ?>"
                        <?= $kategori == $k['id'] ? 'selected' : '' ?>>
                        <?= e($k['nama_kategori']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-dark w-100">Cari</button>
        </div>
    </form>

    <div class="row g-3">
        <?php if (mysqli_num_rows($menus) === 0): ?>
            <div class="col-12">
                <div class="alert alert-info">Menu tidak ditemukan.</div>
            </div>
        <?php endif; ?>

        <?php while ($menu = mysqli_fetch_assoc($menus)): ?>
            <div class="col-md-4 col-lg-3">
                <div class="card h-100 shadow-sm">
                    <?php if (!empty($menu['gambar'])): ?>
                        <img src="<?= base_url('assets/images/' . rawurlencode($menu['gambar'])) ?>"
                             class="card-img-top" style="height:180px;object-fit:cover"
                             alt="<?= e($menu['nama_menu']) ?>">
                    <?php else: ?>
                        <div class="bg-light d-flex align-items-center justify-content-center"
                             style="height:180px">
                            <i class="bi bi-image text-secondary fs-1"></i>
                        </div>
                    <?php endif; ?>

                    <div class="card-body">
                        <small class="text-muted"><?= e($menu['nama_kategori'] ?? 'Umum') ?></small>
                        <h5 class="mt-1"><?= e($menu['nama_menu']) ?></h5>
                        <p class="text-muted small">
                            <?= e(mb_strimwidth($menu['deskripsi'] ?? '', 0, 75, '...')) ?>
                        </p>
                        <strong class="text-primary"><?= rupiah($menu['harga']) ?></strong>
                        <div class="small text-muted mt-1">
                            Stok: <?= (int)$menu['stok'] ?>
                        </div>
                    </div>
                    <div class="card-footer bg-white border-0">
                        <a class="btn btn-outline-primary w-100"
                           href="<?= base_url('customer/detail_menu.php?id=' . $menu['id']) ?>">
                            Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
