
<?php

require_once __DIR__ . '/../includes/auth.php';

require_role('customer');

$user = current_user();

$page_title = 'Dashboard Customer';

// Menghitung jumlah pesanan customer
$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total FROM pesanan WHERE user_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $user['id']);
mysqli_stmt_execute($stmt);

$total_pesanan = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
)['total'];

mysqli_stmt_close($stmt);

// Menghitung jumlah menu tersedia
$result_menu = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM menu WHERE status = 'tersedia' AND stok > 0"
);

$total_menu = mysqli_fetch_assoc($result_menu)['total'];

// Menghitung pesanan aktif
$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM pesanan
     WHERE user_id = ?
     AND status NOT IN ('selesai','dibatalkan')"
);

mysqli_stmt_bind_param($stmt, "i", $user['id']);
mysqli_stmt_execute($stmt);

$pesanan_aktif = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
)['total'];

mysqli_stmt_close($stmt);

// Riwayat pesanan
$stmt = mysqli_prepare(
    $conn,
    "SELECT kode_pesanan, total_harga, status, created_at
     FROM pesanan
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 5"
);

mysqli_stmt_bind_param($stmt, "i", $user['id']);
mysqli_stmt_execute($stmt);

$riwayat = mysqli_stmt_get_result($stmt);

require_once __DIR__ . '/../includes/header.php';

?>

<div class="welcome-card">

    <h2>Halo, <?= e($user['nama']) ?>! 👋</h2>

    <p>
        Selamat datang di KALA-RASA.
        Mau menikmati menu apa hari ini?
    </p>

    <a href="<?= e(base_url('customer/menu.php')) ?>"
       class="btn btn-warning mt-3">

        Lihat Menu <i class="bi bi-arrow-right"></i>

    </a>

</div>

<div class="row g-4 mb-4">

    <div class="col-md-4">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="bi bi-receipt"></i>
            </div>

            <p>Total Pesanan</p>

            <h3><?= e($total_pesanan) ?></h3>

        </div>

    </div>

    <div class="col-md-4">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="bi bi-cup-hot"></i>
            </div>

            <p>Menu Tersedia</p>

            <h3><?= e($total_menu) ?></h3>

        </div>

    </div>

    <div class="col-md-4">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="bi bi-hourglass-split"></i>
            </div>

            <p>Pesanan Aktif</p>

            <h3><?= e($pesanan_aktif) ?></h3>

        </div>

    </div>

</div>

<div class="content-card">

    <h5 class="section-title">Riwayat Pesanan Terbaru</h5>

    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($riwayat) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($riwayat)): ?>

                        <tr>

                            <td><?= e($row['kode_pesanan']) ?></td>

                            <td><?= rupiah($row['total_harga']) ?></td>

                            <td>
                                <span class="badge bg-secondary">
                                    <?= e(ucwords(str_replace('_', ' ', $row['status']))) ?>
                                </span>
                            </td>

                            <td><?= e(date('d-m-Y H:i', strtotime($row['created_at']))) ?></td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="text-center text-muted">
                            Belum ada pesanan.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php
mysqli_stmt_close($stmt);
require_once __DIR__ . '/../includes/footer.php';
?>
