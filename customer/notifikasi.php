
<?php
require_once '../includes/auth.php';
require_role('customer');

$user_id = (int)current_user()['id'];

$stmt = mysqli_prepare($conn, "
    SELECT n.*, p.kode_pesanan
    FROM notifikasi n
    LEFT JOIN pesanan p ON n.pesanan_id = p.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$data_notifikasi = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "
    SELECT COUNT(*) AS total
    FROM notifikasi
    WHERE user_id = ? AND status = 'belum_dibaca'
");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$belum_dibaca = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

require_once '../includes/header.php';
?>

<div class="container-fluid">

    <h3 class="fw-bold mb-2">Notifikasi Saya</h3>
    <p class="text-muted">
        Informasi terbaru mengenai pesanan Anda.
    </p>

    <?php $flash = get_flash(); ?>
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-1">Notifikasi belum dibaca</h5>
                <h3 class="text-primary fw-bold mb-0">
                    <?= (int)$belum_dibaca['total'] ?>
                </h3>
            </div>

            <?php if ((int)$belum_dibaca['total'] > 0): ?>
                <form action="<?= e(base_url('process/proses_notifikasi.php')) ?>"
                      method="POST">
                    <input type="hidden" name="csrf_token"
                           value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="aksi" value="semua">

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-all"></i> Tandai Semua Dibaca
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if (mysqli_num_rows($data_notifikasi) > 0): ?>

        <?php while ($n = mysqli_fetch_assoc($data_notifikasi)): ?>

            <div class="card shadow-sm mb-3
                <?= $n['status'] === 'belum_dibaca' ? 'border-primary' : '' ?>">

                <div class="card-body">
                    <div class="d-flex justify-content-between flex-wrap gap-2">

                        <div class="flex-grow-1">
                            <h5 class="fw-bold">
                                <?= e($n['judul']) ?>

                                <?php if ($n['status'] === 'belum_dibaca'): ?>
                                    <span class="badge bg-primary">Baru</span>
                                <?php endif; ?>
                            </h5>

                            <p class="mb-2">
                                <?= nl2br(e($n['pesan'])) ?>
                            </p>

                            <?php if (!empty($n['kode_pesanan'])): ?>
                                <small class="text-muted">
                                    Kode Pesanan: <?= e($n['kode_pesanan']) ?>
                                </small>
                                <br>
                            <?php endif; ?>

                            <small class="text-muted">
                                <?= date('d-m-Y H:i', strtotime($n['created_at'])) ?>
                            </small>
                        </div>

                        <?php if ($n['status'] === 'belum_dibaca'): ?>
                            <form action="<?= e(base_url('process/proses_notifikasi.php')) ?>"
                                  method="POST">
                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aksi" value="baca">
                                <input type="hidden" name="notifikasi_id"
                                       value="<?= (int)$n['id'] ?>">

                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                    Tandai Dibaca
                                </button>
                            </form>
                        <?php endif; ?>

                    </div>
                </div>
            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="bi bi-bell-slash fs-1 text-muted"></i>
                <h5 class="mt-3">Belum Ada Notifikasi</h5>
                <p class="text-muted mb-0">
                    Notifikasi pesanan Anda akan muncul di sini.
                </p>
            </div>
        </div>

    <?php endif; ?>

</div>

<?php require_once '../includes/footer.php'; ?>
