
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$user_id = (int)current_user()['id'];
$stmt = mysqli_prepare(
    $conn,
    "SELECT p.*, m.nomor_meja
     FROM pesanan p
     LEFT JOIN meja m ON p.meja_id = m.id
     WHERE p.user_id = ?
     AND p.status NOT IN ('selesai', 'dibatalkan')
     ORDER BY p.created_at DESC"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_stmt_get_result($stmt);

$page_title = 'Status Pesanan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <h3 class="mb-4">Status Pesanan Aktif</h3>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>Tipe</th>
                        <th>Meja</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($pesanan) === 0): ?>
                    <tr><td colspan="7" class="text-center py-4">
                        Tidak ada pesanan aktif.
                    </td></tr>
                <?php endif; ?>

                <?php while ($p = mysqli_fetch_assoc($pesanan)): ?>
                    <tr>
                        <td><?= e($p['kode_pesanan']) ?></td>
                        <td><?= date('d-m-Y H:i', strtotime($p['created_at'])) ?></td>
                        <td><?= $p['tipe_pesanan'] === 'dine_in' ? 'Dine In' : 'Take Away' ?></td>
                        <td><?= e($p['nomor_meja'] ?? '-') ?></td>
                        <td><?= rupiah($p['total_harga']) ?></td>
                        <td><span class="badge bg-info text-dark">
                            <?= e(ucwords(str_replace('_', ' ', $p['status']))) ?>
                        </span></td>
                        <td>
                            <?php if ($p['status'] === 'menunggu_pembayaran'): ?>
                                <a class="btn btn-sm btn-primary"
                                   href="<?= base_url('process/proses_pembayaran.php?id=' . $p['id']) ?>">
                                    Bayar
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
