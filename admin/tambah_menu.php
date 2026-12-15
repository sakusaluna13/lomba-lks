
<?php
require_once "../includes/auth.php";
require_role("admin");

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

        $gambar = '';

        if ($nama_menu === '' || $kategori_id < 1 || $harga <= 0 || $stok < 0 ||
            !in_array($jenis, ['makanan', 'minuman'], true) ||
            !in_array($bagian, ['dapur', 'bar'], true) ||
            !in_array($status, ['tersedia', 'habis'], true)) {
            $error = "Periksa kembali data menu.";
        } else {
            if (!empty($_FILES['gambar']['name'])) {
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];
                $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));

                if (!in_array($ext, $allowed, true) ||
                    $_FILES['gambar']['error'] !== UPLOAD_ERR_OK ||
                    $_FILES['gambar']['size'] > 2 * 1024 * 1024) {
                    $error = "Gambar harus JPG, PNG, atau WEBP maksimal 2 MB.";
                } else {
                    $folder = "../assets/images/";
                    if (!is_dir($folder)) {
                        mkdir($folder, 0755, true);
                    }

                    $gambar = uniqid('menu_', true) . '.' . $ext;

                    if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $folder . $gambar)) {
                        $error = "Gagal mengunggah gambar.";
                    }
                }
            }

            if ($error === '') {
                $stmt = mysqli_prepare($conn, "
                    INSERT INTO menu
                    (kategori_id, nama_menu, deskripsi, harga, gambar,
                     jenis, bagian_produksi, stok, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                mysqli_stmt_bind_param(
                    $stmt, "issdsssis",
                    $kategori_id, $nama_menu, $deskripsi, $harga,
                    $gambar, $jenis, $bagian, $stok, $status
                );

                if (mysqli_stmt_execute($stmt)) {
                    set_flash("success", "Menu berhasil ditambahkan.");
                    redirect("kelola_menu.php");
                } else {
                    $error = "Gagal menyimpan menu: " . mysqli_stmt_error($stmt);
                }
            }
        }
    }
}

$kategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori");

require_once "../includes/header.php";
?>

<div class="container py-4">
    <h3>Tambah Menu</h3>

    <a href="kelola_menu.php" class="btn btn-secondary mb-3">Kembali</a>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token"
                       value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Nama Menu</label>
                    <input type="text" name="nama_menu" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Kategori</label>
                    <select name="kategori_id" class="form-select" required>
                        <option value="">Pilih kategori</option>
                        <?php while ($k = mysqli_fetch_assoc($kategori)): ?>
                            <option value="<?= (int)$k['id'] ?>">
                                <?= e($k['nama_kategori']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="3"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Harga</label>
                    <input type="number" name="harga" class="form-control"
                           min="1" step="1" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Gambar Menu</label>
                    <input type="file" name="gambar" class="form-control"
                           accept=".jpg,.jpeg,.png,.webp">
                    <small class="text-muted">Opsional, maksimal 2 MB.</small>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Jenis</label>
                        <select name="jenis" class="form-select">
                            <option value="makanan">Makanan</option>
                            <option value="minuman">Minuman</option>
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Bagian Produksi</label>
                        <select name="bagian_produksi" class="form-select">
                            <option value="dapur">Dapur</option>
                            <option value="bar">Bar</option>
                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Stok</label>
                        <input type="number" name="stok" class="form-control"
                               min="0" value="10" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="tersedia">Tersedia</option>
                        <option value="habis">Habis</option>
                    </select>
                </div>

                <button class="btn btn-primary">Simpan Menu</button>
            </form>
        </div>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
