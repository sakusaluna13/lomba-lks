
<?php
require_once "../includes/auth.php";
require_role("produksi");

$page_title = "Dashboard Produksi";

// Fungsi mengambil jumlah pesanan
function hitung_pesanan($conn, $query) {
    $result = mysqli_query($conn, $query);

    if (!$result) {
        die("Query dashboard gagal: " . e(mysqli_error($conn)));
    }

    $data = mysqli_fetch_assoc($result);
    return (int)($data['total'] ?? 0);
}

// Pesanan menunggu
$total_menunggu = hitung_pesanan($conn, "
    SELECT COUNT(*) AS total
    FROM detail_pesanan d
    JOIN pesanan p ON d.pesanan_id = p.id
    WHERE d.status_produksi = 'menunggu'
    AND p.status IN ('menunggu_konfirmasi', 'diproses')
");

// Pesanan sedang diproses
$total_diproses = hitung_pesanan($conn, "
    SELECT COUNT(*) AS total
    FROM detail_pesanan d
    JOIN pesanan p ON d.pesanan_id = p.id
    WHERE d.status_produksi = 'diproses'
    AND p.status IN ('menunggu_konfirmasi', 'diproses')
");

// Pesanan selesai hari ini
$total_selesai = hitung_pesanan($conn, "
    SELECT COUNT(*) AS total
    FROM detail_pesanan d
    WHERE d.status_produksi = 'selesai'
    AND DATE(d.created_at) = CURDATE()
");

require_once "../includes/header.php";
?>

<div class="container py-4">

    <h3>Dashboard Produksi KALA-RASA</h3>

    <p class="text-muted">
        Selamat bekerja! Pantau pesanan dapur dan bar di sini.
    </p>

    <div class="row g-3 mt-2">

        <div class="col-md-4">
            <div class="card shadow-sm border-warning h-100">
                <div class="card-body">
                    <h6 class="text-muted">Pesanan Menunggu</h6>
                    <h2><?= $total_menunggu ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-primary h-100">
                <div class="card-body">
                    <h6 class="text-muted">Sedang Diproses</h6>
                    <h2><?= $total_diproses ?></h2>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-success h-100">
                <div class="card-body">
                    <h6 class="text-muted">Selesai Hari Ini</h6>
                    <h2><?= $total_selesai ?></h2>
                </div>
            </div>
        </div>

    </div>

    <div class="row g-3 mt-3">

        <div class="col-md-6">
            <a href="<?= e(base_url('produksi/dapur.php')) ?>"
               class="btn btn-warning btn-lg w-100 py-3">

                <i class="bi bi-fire"></i>
                Buka Pesanan Dapur

            </a>
        </div>

        <div class="col-md-6">
            <a href="<?= e(base_url('produksi/bar_minuman.php')) ?>"
               class="btn btn-info btn-lg w-100 py-3">

                <i class="bi bi-cup-straw"></i>
                Buka Pesanan Bar

            </a>
        </div>

    </div>

</div>

<?php require_once "../includes/footer.php"; ?>
