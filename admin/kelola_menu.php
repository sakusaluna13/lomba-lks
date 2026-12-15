
<?php
require_once "../includes/auth.php";
require_role("admin");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash("danger", "Permintaan tidak valid.");
        redirect("kelola_menu.php");
    }

    $id = (int)($_POST['id'] ?? 0);

    $stmt = mysqli_prepare($conn, "DELETE FROM menu WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        set_flash("success", "Menu berhasil dihapus.");
    } else {
        set_flash("danger", "Menu gagal dihapus. Mungkin sudah digunakan dalam pesanan.");
    }

    redirect("kelola_menu.php");
}

$keyword = trim($_GET['keyword'] ?? '');

$sql = "SELECT m.*, k.nama_kategori
        FROM menu m
        LEFT JOIN kategori k ON m.kategori_id = k.id";

if ($keyword !== '') {
    $sql .= " WHERE m.nama_menu LIKE ?";
    $stmt = mysqli_prepare($conn, $sql . " ORDER BY m.id DESC");
    $search = "%".$keyword."%";
    mysqli_stmt_bind_param($stmt, "s", $search);
    mysqli_stmt_execute($stmt);
    $menus = mysqli_stmt_get_result($stmt);
} else {
    $menus = mysqli_query($conn, $sql . " ORDER BY m.id DESC");
}

require_once "../includes/header.php";
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Kelola Menu</h3>
        <a href="tambah_menu.php" class="btn btn-primary">+ Tambah Menu</a>
    </div>

    <?php if ($flash = get_flash()): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <form method="GET" class="mb-3">
        <div class="input-group">
            <input type="text" name="keyword" class="form-control"
                   placeholder="Cari nama menu..."
                   value="<?= e($keyword) ?>">
            <button class="btn btn-outline-primary">Cari</button>
            <a href="kelola_menu.php" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>No</th>
                    <th>Menu</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Jenis</th>
                    <th>Bagian</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = 1; ?>
            <?php while ($m = mysqli_fetch_assoc($menus)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= e($m['nama_menu']) ?></td>
                    <td><?= e($m['nama_kategori'] ?? '-') ?></td>
                    <td><?= rupiah($m['harga']) ?></td>
                    <td><?= e($m['jenis']) ?></td>
                    <td><?= e($m['bagian_produksi']) ?></td>
                    <td><?= (int)$m['stok'] ?></td>
                    <td><?= e($m['status']) ?></td>
                    <td>
                        <a href="edit_menu.php?id=<?= (int)$m['id'] ?>"
                           class="btn btn-warning btn-sm">Edit</a>

                        <form method="POST" class="d-inline"
                              onsubmit="return confirm('Yakin ingin menghapus menu ini?')">
                            <input type="hidden" name="csrf_token"
                                   value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="id"
                                   value="<?= (int)$m['id'] ?>">
                            <button class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>

            <?php if (mysqli_num_rows($menus) === 0): ?>
                <tr><td colspan="9" class="text-center">Belum ada menu.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
