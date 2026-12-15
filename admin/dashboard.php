
<?php

require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$page_title = 'Dashboard Admin';

// Total customer
$result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users WHERE role = 'customer'"
);

$total_customer = mysqli_fetch_assoc($result)['total'];

// Total menu
$result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM menu"
);

$total_menu = mysqli_fetch_assoc($result)['total'];

// Total pesanan
$result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM pesanan"
);

$total_pesanan = mysqli_fetch_assoc($result)['total'];

// Pesanan aktif
$result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM pesanan
     WHERE status IN ('menunggu_pembayaran','menunggu_konfirmasi','diproses','siap_disajikan')"
);

$pesanan_aktif = mysqli_fetch_assoc($result)['total'];

// Total penjualan dari pembayaran berhasil
$result = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(jumlah_bayar), 0) AS total
     FROM pembayaran
     WHERE status = 'berhasil'"
);

$total_penjualan = mysqli_fetch_assoc($result)['total'];

// Pesanan terbaru
$result_pesanan = mysqli_query(
    $conn,
    "SELECT p.kode_pesanan, p.total_harga, p.status,
            p.created_at, u.nama
     FROM pesanan p
     JOIN users u ON p.user_id = u.id
     ORDER BY p.created_at DESC
     LIMIT 5"
);

require_once __DIR__ . '/../includes/header.php';

?>

<div class="welcome-card">

    <h2>Dashboard Administrator</h2>

    <p>
        Selamat bekerja! Kelola operasional KALA-RASA
        melalui dashboard ini.
    </p>

</div>

<div class="row g-4 mb-4">

    <div class="col-md-4 col-lg-3">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="bi bi-people"></i>
            </div>

            <p>Total Customer</p>

            <h3><?= e($total_customer) ?></h3>

        </div>

    </div>

    <div class="col-md-4 col-lg-3">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="bi bi-menu-button-wide"></i>
            </div>

            <p>Total Menu</p>

            <h3><?= e($total_menu) ?></h3>

        </div>

    </div>

    <div class="col-md-4 col-lg-3">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="bi bi-receipt"></i>
            </div>

            <p>Total Pesanan</p>

            <h3><?= e($total_pesanan) ?></h3>

        </div>

    </div>

    <div class="col-md-4 col-lg-3">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="bi bi-hourglass-split"></i>
            </div>

            <p>Pesanan Aktif</p>

            <h3><?= e($pesanan_aktif) ?></h3>

        </div>

    </div>

    <div class="col-md-12">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="bi bi-cash-stack"></i>
            </div>

            <p>Total Pembayaran Berhasil</p>

            <h3><?= rupiah($total_penjualan) ?></h3>

        </div>

    </div>

</div>

<div class="content-card">

    <h5 class="section-title">Pesanan Terbaru</h5>

    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($result_pesanan) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result_pesanan)): ?>

                        <tr>

                            <td><?= e($row['kode_pesanan']) ?></td>

                            <td><?= e($row['nama']) ?></td>

                            <td><?= rupiah($row['total_harga']) ?></td>

                            <td>
                                <span class="badge bg-secondary">
                                    <?= e(ucwords(str_replace('_', ' ', $row['status']))) ?>
                                </span>
                            </td>

                            <td>
                                <?= e(date('d-m-Y H:i', strtotime($row['created_at']))) ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="text-center text-muted">
                            Belum ada pesanan.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
