
<?php
require_once "../includes/auth.php";
require_role("admin");

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM menu WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$menu) {
    set_flash("danger", "Menu tidak ditemukan.");
    redirect("kelola_menu.php");
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Token keamanan tidak valid.";
    } else {
        $kategori_id = (int)($_POST['kategori_id'] ?? 0);
        $nama_menu = trim($_POST['nama_menu'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $harga = (float)($_POST['harga'] ?? 0);
        $jenis = $_POST['jenis'] ?? '';
        $bagian = $_POST['bagian_produksi'] ?? '';
        $stok = (int)($_POST['stok'] ?? 0);
        $status = $_POST['status'] ?? '';
        $gambar = $menu['gambar'];

        if ($nama_menu === '' || $kategori_id < 1 || $harga <= 0 || $stok < 0 ||
            !in_array($jenis, ['makanan', 'minuman'], true) ||
            !in_array($bagian, ['dapur', 'bar'], true) ||
            !in_array($status, ['tersedia', 'habis'], true)) {
            $error = "Periksa kembali data menu.";
        }

        if (!$error && !empty($_FILES['gambar']['name'])) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed, true) ||
                $_FILES['gambar']['error'] !== UPLOAD_ERR_OK ||
                $_FILES['gambar']['size'] > 2 * 1024 * 1024) {
                $error = "Gambar harus JPG, PNG, atau WEBP maksimal 2 MB.";
            } else {
                $folder = "../assets/images/";
                $nama_file = uniqid('menu_', true) . '.' . $ext;

                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $folder . $nama_file)) {
                    $gambar = $nama_file;
                } else {
                    $error = "Gagal mengunggah gambar.";
                }
            }
        }

        if (!$error) {
            $stmt = mysqli_prepare($conn, "
                UPDATE menu SET
                    kategori_id = ?, nama_menu = ?, deskripsi = ?,
                    harga = ?, gambar = ?, jenis = ?,
                    bagian_produksi = ?, stok = ?, status = ?
                WHERE id = ?
            ");

            mysqli_stmt_bind_param(
                $stmt, "issdsssisi",
                $kategori_id, $nama_menu, $deskripsi, $harga,
                $gambar, $jenis, $bagian, $stok, $status, $id
            );

            if (mysqli_stmt_execute($stmt)) {
                set_flash("success", "Menu berhasil diperbarui.");
                redirect("kelola_menu.php");
            } else {
                $error = "Gagal memperbarui menu.";
            }
        }
    }
}

$kategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori");

require_once "../includes/header.php";
?>

<div class="container py-4">
    <h3>Edit Menu</h3>
    <a href="kelola_menu.php" class="btn btn-secondary mb-3">Kembali</a>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">

                <div class="mb-3">
                    <label class="form-label">Nama Menu</label>
                    <input type="text" name="nama_menu" class="form-control"
                           value="<?= e($menu['nama_menu']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Kategori</label>
                    <select name="kategori_id" class="form-select" required>
                        <?php while ($k = mysqli_fetch_assoc($kategori)): ?>
                            <option value="<?= (int)$k['id'] ?>"
                                <?= $menu['kategori_id'] == $k['id'] ? 'selected' : '' ?>>
                                <?= e($k['nama_kategori']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control"
                              rows="3"><?= e($menu['deskripsi']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Harga</label>
                    <input type="number" name="harga" class="form-control"
                           min="1" value="<?= e($menu['harga']) ?>" required>
                </div>

                <?php if ($menu['gambar']): ?>
                    <div class="mb-3">
                        <label class="form-label">Gambar saat ini</label><br>
                        <img src="../assets/images/<?= e($menu['gambar']) ?>"
                             alt="Gambar menu" style="width:140px;height:100px;object-fit:cover">
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label">Ganti Gambar</label>
                    <input type="file" name="gambar" class="form-control"
                           accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Jenis</label>
                        <select name="jenis" class="form-select">
                            <option value="makanan" <?= $menu['jenis'] === 'makanan' ? 'selected' : '' ?>>Makanan</option>
                            <option value="minuman" <?= $menu['jenis'] === 'minuman' ? 'selected' : '' ?>>Minuman</option>
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Bagian Produksi</label>
                        <select name="bagian_produksi" class="form-select">
                            <option value="dapur" <?= $menu['bagian_produksi'] === 'dapur' ? 'selected' : '' ?>>Dapur</option>
                            <option value="bar" <?= $menu['bagian_produksi'] === 'bar' ? 'selected' : '' ?>>Bar</option>
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Stok</label>
                        <input type="number" name="stok" class="form-control"
                               min="0" value="<?= (int)$menu['stok'] ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="tersedia" <?= $menu['status'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                        <option value="habis" <?= $menu['status'] === 'habis' ? 'selected' : '' ?>>Habis</option>
                    </select>
                </div>

                <button class="btn btn-primary">Simpan Perubahan</button>
            </form>
        </div>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
