
<?php
require_once '../includes/auth.php';
require_role('admin');

$tanggal_mulai = $_GET['mulai'] ?? date('Y-m-01');
$tanggal_selesai = $_GET['selesai'] ?? date('Y-m-d');

// Validasi tanggal
function tanggalValid($tanggal) {
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    return $d && $d->format('Y-m-d') === $tanggal;
}

if (!tanggalValid($tanggal_mulai)) {
    $tanggal_mulai = date('Y-m-01');
}

if (!tanggalValid($tanggal_selesai)) {
    $tanggal_selesai = date('Y-m-d');
}

if ($tanggal_mulai > $tanggal_selesai) {
    [$tanggal_mulai, $tanggal_selesai] = [$tanggal_selesai, $tanggal_mulai];
}

// Statistik laporan
$stmt = mysqli_prepare($conn, "
    SELECT
        COUNT(*) AS total_pesanan,
        SUM(status = 'selesai') AS pesanan_selesai,
        SUM(status = 'dibatalkan') AS pesanan_dibatalkan,
        COALESCE(SUM(
            CASE WHEN status = 'selesai' THEN total_harga ELSE 0 END
        ), 0) AS total_pendapatan
    FROM pesanan
    WHERE DATE(created_at) BETWEEN ? AND ?
");
mysqli_stmt_bind_param($stmt, "ss", $tanggal_mulai, $tanggal_selesai);
mysqli_stmt_execute($stmt);
$statistik = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Penjualan hari ini
$query_hari_ini = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_pesanan,
        COALESCE(SUM(total_harga), 0) AS pendapatan
    FROM pesanan
    WHERE DATE(created_at) = CURDATE()
    AND status = 'selesai'
");
$hari_ini = mysqli_fetch_assoc($query_hari_ini);

// Menu terlaris
$stmt = mysqli_prepare($conn, "
    SELECT m.nama_menu, SUM(dp.jumlah) AS total_terjual
    FROM detail_pesanan dp
    JOIN menu m ON dp.menu_id = m.id
    JOIN pesanan p ON dp.pesanan_id = p.id
    WHERE p.status = 'selesai'
    AND DATE(p.created_at) BETWEEN ? AND ?
    GROUP BY m.id, m.nama_menu
    ORDER BY total_terjual DESC
    LIMIT 5
");
mysqli_stmt_bind_param($stmt, "ss", $tanggal_mulai, $tanggal_selesai);
mysqli_stmt_execute($stmt);
$menu_terlaris = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);

// Transaksi terbaru
$stmt = mysqli_prepare($conn, "
    SELECT p.*, u.nama AS nama_pelanggan
    FROM pesanan p
    LEFT JOIN users u ON p.user_id = u.id
    WHERE DATE(p.created_at) BETWEEN ? AND ?
    ORDER BY p.created_at DESC
    LIMIT 10
");
mysqli_stmt_bind_param($stmt, "ss", $tanggal_mulai, $tanggal_selesai);
mysqli_stmt_execute($stmt);
$transaksi = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);

require_once '../includes/header.php';
?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <div>
            <h3 class="fw-bold">Laporan Penjualan</h3>
            <p class="text-muted mb-0">Ringkasan penjualan restoran KALA-RASA.</p>
        </div>
    </div>

    <!-- FILTER TANGGAL -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" name="mulai" class="form-control"
                           value="<?= e($tanggal_mulai) ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Tanggal Selesai</label>
                    <input type="date" name="selesai" class="form-control"
                           value="<?= e($tanggal_selesai) ?>" required>
                </div>

                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Tampilkan
                    </button>
                    <a href="<?= e(base_url('admin/laporan.php')) ?>"
                       class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- TOMBOL EXPORT -->
    <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="<?= e(base_url(
            'admin/export_laporan.php?format=pdf&mulai=' .
            urlencode($tanggal_mulai) .
            '&selesai=' . urlencode($tanggal_selesai)
        )) ?>" target="_blank" class="btn btn-danger">
            <i class="bi bi-file-earmark-pdf"></i> Export PDF
        </a>

        <a href="<?= e(base_url(
            'admin/export_laporan.php?format=excel&mulai=' .
            urlencode($tanggal_mulai) .
            '&selesai=' . urlencode($tanggal_selesai)
        )) ?>" target="_blank" class="btn btn-success">
            <i class="bi bi-file-earmark-excel"></i> Export Excel
        </a>
    </div>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Pesanan</p>
                    <h3 class="fw-bold"><?= (int)$statistik['total_pesanan'] ?></h3>
                    <i class="bi bi-receipt text-primary"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Pesanan Selesai</p>
                    <h3 class="fw-bold"><?= (int)$statistik['pesanan_selesai'] ?></h3>
                    <i class="bi bi-check-circle text-success"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Pesanan Dibatalkan</p>
                    <h3 class="fw-bold"><?= (int)$statistik['pesanan_dibatalkan'] ?></h3>
                    <i class="bi bi-x-circle text-danger"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Pendapatan</p>
                    <h4 class="fw-bold text-success">
                        <?= rupiah($statistik['total_pendapatan']) ?>
                    </h4>
                    <i class="bi bi-cash-stack text-success"></i>
                </div>
            </div>
        </div>

    </div>

    <!-- PENJUALAN HARI INI -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Penjualan Hari Ini</h5>

            <div class="row">
                <div class="col-md-6">
                    <p class="text-muted mb-1">Pesanan Selesai</p>
                    <h4><?= (int)$hari_ini['total_pesanan'] ?> Pesanan</h4>
                </div>

                <div class="col-md-6">
                    <p class="text-muted mb-1">Pendapatan Hari Ini</p>
                    <h4 class="text-success fw-bold">
                        <?= rupiah($hari_ini['pendapatan']) ?>
                    </h4>
                </div>
            </div>
        </div>
    </div>

    <!-- MENU TERLARIS -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-3">5 Menu Terlaris</h5>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-light">
                        <tr>
                            <th width="70">No</th>
                            <th>Nama Menu</th>
                            <th>Total Terjual</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($menu_terlaris) > 0): ?>
                            <?php $no = 1; ?>
                            <?php while ($menu = mysqli_fetch_assoc($menu_terlaris)): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= e($menu['nama_menu']) ?></td>
                                    <td><?= (int)$menu['total_terjual'] ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center">
                                    Belum ada data penjualan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TRANSAKSI TERBARU -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-3">10 Transaksi Terbaru</h5>

            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Kode Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Tipe</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($transaksi) > 0): ?>
                            <?php $no = 1; ?>
                            <?php while ($row = mysqli_fetch_assoc($transaksi)): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= e($row['kode_pesanan']) ?></td>
                                    <td><?= e($row['nama_pelanggan'] ?? '-') ?></td>
                                    <td><?= e($row['tipe_pesanan']) ?></td>
                                    <td><?= rupiah($row['total_harga']) ?></td>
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
                                        $status = $row['status'];
                                        ?>
                                        <span class="badge bg-<?= $warna[$status] ?? 'secondary' ?>">
                                            <?= e(ucwords(str_replace('_', ' ', $status))) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d-m-Y H:i', strtotime($row['created_at'])) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">
                                    Belum ada transaksi pada periode ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<?php require_once '../includes/footer.php'; ?>
