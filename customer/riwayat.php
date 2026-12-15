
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
     ORDER BY p.created_at DESC"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$data = mysqli_stmt_get_result($stmt);

$page_title = 'Riwayat Pesanan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <h3 class="mb-4">Riwayat Pesanan</h3>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode Pesanan</th>
                        <th>Tanggal</th>
                        <th>Tipe</th>
                        <th>Meja</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($data) === 0): ?>
                    <tr><td colspan="6" class="text-center py-4">
                        Belum ada riwayat pesanan.
                    </td></tr>
                <?php endif; ?>

                <?php while ($p = mysqli_fetch_assoc($data)): ?>
                    <tr>
                        <td><?= e($p['kode_pesanan']) ?></td>
                        <td><?= date('d-m-Y H:i', strtotime($p['created_at'])) ?></td>
                        <td><?= $p['tipe_pesanan'] === 'dine_in' ? 'Dine In' : 'Take Away' ?></td>
                        <td><?= e($p['nomor_meja'] ?? '-') ?></td>
                        <td><?= rupiah($p['total_harga']) ?></td>
                        <td>
                            <?php
                            $warna = [
                                'menunggu_pembayaran' => 'warning',
                                'menunggu_konfirmasi' => 'info',
                                'diproses' => 'primary',
                                'siap_disajikan' => 'success',
                                'selesai' => 'success',
                                'dibatalkan' => 'danger'
                            ];
                            $status = $p['status'];
                            ?>
                            <span class="badge bg-<?= $warna[$status] ?? 'secondary' ?>">
                                <?= e(ucwords(str_replace('_', ' ', $status))) ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
