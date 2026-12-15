
<?php
require_once __DIR__ . "/../includes/auth.php";

require_role("admin");

$tanggal_mulai = $_GET['mulai'] ?? date('Y-m-01');
$tanggal_selesai = $_GET['selesai'] ?? date('Y-m-d');
$format = $_GET['format'] ?? '';

function tanggal_valid($tanggal) {
    $date = DateTime::createFromFormat('Y-m-d', $tanggal);
    return $date && $date->format('Y-m-d') === $tanggal;
}

if (
    !tanggal_valid($tanggal_mulai) ||
    !tanggal_valid($tanggal_selesai) ||
    $tanggal_mulai > $tanggal_selesai
) {
    die("Rentang tanggal tidak valid.");
}

if (!in_array($format, ['pdf', 'excel'], true)) {
    die("Format export tidak valid.");
}

// Ambil data transaksi
$stmt = mysqli_prepare($conn, "
    SELECT
        p.kode_pesanan,
        p.created_at,
        p.total_harga,
        p.status,
        u.nama AS nama_customer
    FROM pesanan p
    JOIN users u ON p.user_id = u.id
    WHERE DATE(p.created_at) BETWEEN ? AND ?
    ORDER BY p.created_at ASC
");

mysqli_stmt_bind_param(
    $stmt,
    "ss",
    $tanggal_mulai,
    $tanggal_selesai
);

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$data = [];
$total_pendapatan = 0;
$total_pesanan = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
    $total_pesanan++;

    if ($row['status'] === 'selesai') {
        $total_pendapatan += (float)$row['total_harga'];
    }
}

mysqli_stmt_close($stmt);

$nama_file = "laporan_kala_rasa_" .
             $tanggal_mulai . "_" . $tanggal_selesai;

// Format Excel
if ($format === 'excel') {

    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"" . $nama_file . ".xls\"");
    header("Pragma: no-cache");
    header("Expires: 0");

    echo "\xEF\xBB\xBF";
    ?>
    <table border="1">
        <tr>
            <th colspan="6">LAPORAN PENJUALAN KALA-RASA</th>
        </tr>
        <tr>
            <td colspan="6">
                Periode: <?= e($tanggal_mulai) ?> sampai <?= e($tanggal_selesai) ?>
            </td>
        </tr>
        <tr>
            <td colspan="5">Total Pesanan</td>
            <td><?= $total_pesanan ?></td>
        </tr>
        <tr>
            <td colspan="5">Total Pendapatan Pesanan Selesai</td>
            <td><?= $total_pendapatan ?></td>
        </tr>
        <tr>
            <th>No</th>
            <th>Kode Pesanan</th>
            <th>Customer</th>
            <th>Tanggal</th>
            <th>Total Harga</th>
            <th>Status</th>
        </tr>

        <?php foreach ($data as $i => $row): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($row['kode_pesanan']) ?></td>
                <td><?= e($row['nama_customer']) ?></td>
                <td><?= e($row['created_at']) ?></td>
                <td><?= (float)$row['total_harga'] ?></td>
                <td><?= e($row['status']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php
    exit;
}

// Format PDF melalui halaman cetak browser
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan KALA-RASA</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
            color: #222;
        }

        h2, p {
            text-align: center;
        }

        .summary {
            margin: 25px 0;
            padding: 15px;
            border: 1px solid #ccc;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #999;
            padding: 9px;
            font-size: 12px;
            text-align: left;
        }

        th {
            background: #eee;
        }

        .button {
            padding: 10px 18px;
            background: #198754;
            color: white;
            border: 0;
            cursor: pointer;
            margin-bottom: 20px;
        }

        @media print {
            .no-print {
                display: none;
            }

            body {
                margin: 10px;
            }
        }
    </style>
</head>

<body>

    <button class="button no-print" onclick="window.print()">
        Cetak / Simpan PDF
    </button>

    <h2>LAPORAN PENJUALAN KALA-RASA</h2>

    <p>
        Periode <?= e($tanggal_mulai) ?>
        sampai <?= e($tanggal_selesai) ?>
    </p>

    <div class="summary">
        <strong>Total Pesanan:</strong>
        <?= $total_pesanan ?>
        <br><br>

        <strong>Total Pendapatan Pesanan Selesai:</strong>
        Rp <?= number_format($total_pendapatan, 0, ',', '.') ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Pesanan</th>
                <th>Customer</th>
                <th>Tanggal</th>
                <th>Total Harga</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>
            <?php if (count($data) > 0): ?>

                <?php foreach ($data as $i => $row): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($row['kode_pesanan']) ?></td>
                        <td><?= e($row['nama_customer']) ?></td>
                        <td><?= e($row['created_at']) ?></td>
                        <td>
                            Rp <?= number_format(
                                (float)$row['total_harga'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </td>
                        <td><?= e($row['status']) ?></td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" style="text-align:center">
                        Tidak ada transaksi pada periode ini.
                    </td>
                </tr>

            <?php endif; ?>
        </tbody>
    </table>

    <script>
        window.onload = function () {
            window.print();
        };
    </script>

</body>
</html>
