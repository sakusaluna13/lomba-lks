
<?php
require_once "../includes/auth.php";
require_role("admin");

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Token keamanan tidak valid.";
    } else {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'tambah') {
            $nomor = trim($_POST['nomor_meja'] ?? '');
            $kapasitas = (int)($_POST['kapasitas'] ?? 0);

            if ($nomor === '' || $kapasitas < 1) {
                $error = "Nomor meja dan kapasitas harus diisi.";
            } else {
                $stmt = mysqli_prepare($conn, "
                    INSERT INTO meja (nomor_meja, kapasitas, status)
                    VALUES (?, ?, 'tersedia')
                ");
                mysqli_stmt_bind_param($stmt, "si", $nomor, $kapasitas);

                if (!mysqli_stmt_execute($stmt)) {
                    $error = "Gagal menambahkan meja. Pastikan nomor meja belum digunakan.";
                }
            }
        } elseif ($aksi === 'status') {
            $id = (int)($_POST['id'] ?? 0);
            $status = $_POST['status'] ?? '';

            if (in_array($status, ['tersedia', 'digunakan'], true)) {
                $stmt = mysqli_prepare($conn, "UPDATE meja SET status = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "si", $status, $id);
                mysqli_stmt_execute($stmt);
            }
        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($conn, "DELETE FROM meja WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            if (!mysqli_stmt_execute($stmt)) {
                $error = "Meja tidak dapat dihapus karena mungkin sudah digunakan.";
            }
        }
    }
}

$meja = mysqli_query($conn, "SELECT * FROM meja ORDER BY nomor_meja");

require_once "../includes/header.php";
?>

<div class="container py-4">
    <h3>Kelola Meja</h3>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-body">
            <h5>Tambah Meja</h5>
            <form method="POST" class="row g-2">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="tambah">

                <div class="col-md-5">
                    <input name="nomor_meja" class="form-control"
                           placeholder="Contoh: M07" required>
                </div>
                <div class="col-md-5">
                    <input type="number" name="kapasitas" class="form-control"
                           placeholder="Kapasitas" min="1" required>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100">Tambah</button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Nomor Meja</th>
                    <th>Kapasitas</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($m = mysqli_fetch_assoc($meja)): ?>
                <tr>
                    <td><?= e($m['nomor_meja']) ?></td>
                    <td><?= (int)$m['kapasitas'] ?> orang</td>
                    <td><?= e($m['status']) ?></td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aksi" value="status">
                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                            <input type="hidden" name="status"
                                   value="<?= $m['status'] === 'tersedia' ? 'digunakan' : 'tersedia' ?>">
                            <button class="btn btn-warning btn-sm">
                                <?= $m['status'] === 'tersedia' ? 'Tandai Digunakan' : 'Tandai Tersedia' ?>
                            </button>
                        </form>

                        <form method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus meja ini?')">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                            <button class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
