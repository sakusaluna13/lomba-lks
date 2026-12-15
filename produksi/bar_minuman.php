
<?php
require_once __DIR__ . "/../includes/auth.php";

// Hanya akun produksi yang boleh mengakses
require_role("produksi");

$page_title = "Pesanan Bar Minuman";

// Ambil pesanan khusus bagian bar
$query = "
    SELECT
        d.id AS detail_id,
        d.jumlah,
        d.catatan,
        d.status_produksi,
        d.created_at,

        m.nama_menu,

        p.kode_pesanan,
        p.tipe_pesanan,
        p.catatan AS catatan_pesanan,
        p.status AS status_pesanan,

        u.nama AS nama_customer,

        me.nomor_meja

    FROM detail_pesanan d

    JOIN pesanan p ON d.pesanan_id = p.id
    JOIN menu m ON d.menu_id = m.id
    JOIN users u ON p.user_id = u.id

    LEFT JOIN meja me ON p.meja_id = me.id

    WHERE d.bagian_produksi = 'bar'
    AND p.status IN ('menunggu_konfirmasi', 'diproses')
    AND d.status_produksi IN ('menunggu', 'diproses')

    ORDER BY d.created_at ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil pesanan bar: " . mysqli_error($conn));
}

require_once __DIR__ . "/../includes/header.php";
?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>Pesanan Bar Minuman</h3>
            <p class="text-muted">
                Daftar minuman yang harus disiapkan oleh bagian bar.
            </p>
        </div>

        <a href="<?= base_url('produksi/dashboard.php') ?>"
           class="btn btn-secondary">
            Kembali ke Dashboard
        </a>
    </div>

    <?php if (mysqli_num_rows($result) > 0): ?>

        <div class="row">

            <?php while ($pesanan = mysqli_fetch_assoc($result)): ?>

                <div class="col-md-6 col-lg-4 mb-4">

                    <div class="card shadow-sm h-100">

                        <div class="card-header d-flex justify-content-between">

                            <strong>
                                <?= e($pesanan['kode_pesanan']) ?>
                            </strong>

                            <?php if ($pesanan['status_produksi'] == 'menunggu'): ?>

                                <span class="badge bg-warning text-dark">
                                    Menunggu
                                </span>

                            <?php else: ?>

                                <span class="badge bg-primary">
                                    Diproses
                                </span>

                            <?php endif; ?>

                        </div>

                        <div class="card-body">

                            <h5 class="card-title">
                                <?= e($pesanan['nama_menu']) ?>
                            </h5>

                            <h4 class="text-primary">
                                <?= (int)$pesanan['jumlah'] ?> Gelas
                            </h4>

                            <hr>

                            <p class="mb-1">
                                <strong>Customer:</strong>
                                <?= e($pesanan['nama_customer']) ?>
                            </p>

                            <p class="mb-1">
                                <strong>Tipe Pesanan:</strong>
                                <?= e($pesanan['tipe_pesanan']) ?>
                            </p>

                            <p class="mb-1">
                                <strong>Meja:</strong>
                                <?= e($pesanan['nomor_meja'] ?? '-') ?>
                            </p>

                            <p class="mb-1">
                                <strong>Catatan Pesanan:</strong>
                                <?= e($pesanan['catatan_pesanan'] ?: '-') ?>
                            </p>

                            <p class="mb-1">
                                <strong>Catatan Minuman:</strong>
                                <?= e($pesanan['catatan'] ?: '-') ?>
                            </p>

                            <p class="text-muted small mt-2">
                                <?= e($pesanan['created_at']) ?>
                            </p>

                        </div>

                        <div class="card-footer">

                            <form action="<?= base_url('produksi/update_status.php') ?>"
                                  method="POST">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= e(csrf_token()) ?>">

                                <input type="hidden"
                                       name="detail_id"
                                       value="<?= (int)$pesanan['detail_id'] ?>">

                                <?php if ($pesanan['status_produksi'] == 'menunggu'): ?>

                                    <input type="hidden"
                                           name="status"
                                           value="diproses">

                                    <button type="submit"
                                            class="btn btn-primary w-100">
                                        Mulai Membuat Minuman
                                    </button>

                                <?php else: ?>

                                    <input type="hidden"
                                           name="status"
                                           value="selesai">

                                    <button type="submit"
                                            class="btn btn-success w-100">
                                        Selesaikan Minuman
                                    </button>

                                <?php endif; ?>

                            </form>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="alert alert-info">
            <h5>Belum Ada Pesanan Bar</h5>

            <p class="mb-0">
                Saat ini belum ada minuman yang perlu disiapkan.
            </p>
        </div>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>
