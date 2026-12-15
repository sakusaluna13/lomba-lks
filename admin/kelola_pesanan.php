
<?php
require_once "../includes/auth.php";
require_role("admin");

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = "Token keamanan tidak valid.";
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';

        $allowed = [
            'menunggu_pembayaran',
            'menunggu_konfirmasi',
            'diproses',
            'siap_disajikan',
            'selesai',
            'dibatalkan'
        ];

        if (in_array($status, $allowed, true)) {
            $stmt = mysqli_prepare($conn, "
                UPDATE pesanan SET status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            mysqli_stmt_bind_param($stmt, "si", $status, $id);

            if (mysqli_stmt_execute($stmt)) {
                $cek = mysqli_prepare($conn, "SELECT user_id, kode_pesanan FROM pesanan WHERE id = ?");
                mysqli_stmt_bind_param($cek, "i", $id);
                mysqli_stmt_execute($cek);
                $order = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

                if ($order) {
                    $judul = "Status pesanan diperbarui";
                    $pesan = "Pesanan " . $order['kode_pesanan'] . " sekarang berstatus " . $status . ".";

                    $notif = mysqli_prepare($conn, "
                        INSERT INTO notifikasi (user_id, pesanan_id, judul, pesan)
                        VALUES (?, ?, ?, ?)
                    ");
                    mysqli_stmt_bind_param($notif, "iiss", $order['user_id'], $id, $judul, $pesan);
                    mysqli_stmt_execute($notif);
                }
            } else {
                $error = "Gagal memperbarui status pesanan.";
            }
        } else {
            $error = "Status pesanan tidak valid.";
        }
    }
}

$pesanan = mysqli_query($conn, "
    SELECT p.*, u.nama,
           m.nomor_meja,
           (SELECT pb.status FROM pembayaran pb
            WHERE pb.pesanan_id = p.id
            ORDER BY pb.id DESC LIMIT 1) AS status_pembayaran
    FROM pesanan p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN meja m ON p.meja_id = m.id
    ORDER BY p.created_at DESC
");

require_once "../includes/header.php";
?>

<div class="container py-4">
    <h3>Kelola Pesanan</h3>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Kode</th>
                    <th>Customer</th>
                    <th>Meja</th>
                    <th>Tipe</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status Pesanan</th>
                    <th>Ubah Status</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($p = mysqli_fetch_assoc($pesanan)): ?>
                <tr>
                    <td><?= e($p['kode_pesanan']) ?></td>
                    <td><?= e($p['nama']) ?></td>
                    <td><?= e($p['nomor_meja'] ?? '-') ?></td>
                    <td><?= e($p['tipe_pesanan']) ?></td>
                    <td><?= rupiah($p['total_harga']) ?></td>
                    <td><?= e($p['status_pembayaran'] ?? 'Belum ada') ?></td>
                    <td><?= e($p['status']) ?></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <select name="status" class="form-select form-select-sm mb-2">
                                <?php foreach ([
                                    'menunggu_pembayaran',
                                    'menunggu_konfirmasi',
                                    'diproses',
                                    'siap_disajikan',
                                    'selesai',
                                    'dibatalkan'
                                ] as $s): ?>
                                    <option value="<?= e($s) ?>"
                                        <?= $p['status'] === $s ? 'selected' : '' ?>>
                                        <?= e(ucwords(str_replace('_', ' ', $s))) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-primary btn-sm w-100">Simpan</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>
