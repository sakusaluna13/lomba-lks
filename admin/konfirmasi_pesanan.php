
<?php
require_once __DIR__ . "/../includes/auth.php";

require_role("admin");

$page_title = "Konfirmasi Pesanan";

// Ambil pesanan yang sudah siap disajikan
$query = "
    SELECT
        p.id,
        p.kode_pesanan,
        p.tipe_pesanan,
        p.total_harga,
        p.created_at,
        u.nama AS nama_customer,
        me.nomor_meja
    FROM pesanan p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN meja me ON p.meja_id = me.id
    WHERE p.status = 'siap_disajikan'
    ORDER BY p.created_at ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil pesanan: " . mysqli_error($conn));
}

require_once __DIR__ . "/../includes/header.php";
?>

<div class="container-fluid">

    <h3 class="mb-2">Konfirmasi Pesanan</h3>
    <p class="text-muted">
        Daftar pesanan yang sudah selesai dibuat oleh bagian produksi.
    </p>

    <?php if (mysqli_num_rows($result) > 0): ?>

        <div class="row">

            <?php while ($pesanan = mysqli_fetch_assoc($result)): ?>

                <div class="col-md-6 col-lg-4 mb-4">

                    <div class="card shadow-sm h-100">

                        <div class="card-header d-flex justify-content-between">
                            <strong>
                                <?= e($pesanan['kode_pesanan']) ?>
                            </strong>

                            <span class="badge bg-success">
                                Siap Disajikan
                            </span>
                        </div>

                        <div class="card-body">

                            <p>
                                <strong>Customer:</strong>
                                <?= e($pesanan['nama_customer']) ?>
                            </p>

                            <p>
                                <strong>Tipe:</strong>
                                <?= e($pesanan['tipe_pesanan']) ?>
                            </p>

                            <p>
                                <strong>Meja:</strong>
                                <?= e($pesanan['nomor_meja'] ?? '-') ?>
                            </p>

                            <p>
                                <strong>Total:</strong>
                                <?= rupiah($pesanan['total_harga']) ?>
                            </p>

                            <p>
                                <strong>Waktu Pesanan:</strong>
                                <?= e($pesanan['created_at']) ?>
                            </p>

                        </div>

                        <div class="card-footer">

                            <form action="<?= base_url('admin/proses_konfirmasi_pesanan.php') ?>"
                                  method="POST"
                                  onsubmit="return confirm('Konfirmasi pesanan sudah disajikan?')">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">

                                <input type="hidden"
                                       name="pesanan_id"
                                       value="<?= (int)$pesanan['id'] ?>">

                                <button type="submit"
                                        class="btn btn-success w-100">
                                    Konfirmasi Sudah Disajikan
                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="alert alert-info">
            Belum ada pesanan yang siap disajikan.
        </div>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>
