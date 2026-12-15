
<?php
require_once '../includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('admin/kelola_stok.php'));
}

if (!verify_csrf()) {
    set_flash('danger', 'Token keamanan tidak valid.');
    redirect(base_url('admin/kelola_stok.php'));
}

$user_id = (int)current_user()['id'];
$aksi = $_POST['aksi'] ?? '';

try {
    mysqli_begin_transaction($conn);

    // TAMBAH BAHAN BARU
    if ($aksi === 'tambah') {
        $nama = trim($_POST['nama_bahan'] ?? '');
        $satuan = trim($_POST['satuan'] ?? '');
        $jumlah = filter_var($_POST['jumlah'] ?? 0, FILTER_VALIDATE_INT);
        $minimum = filter_var($_POST['stok_minimum'] ?? 0, FILTER_VALIDATE_INT);

        if ($nama === '' || $satuan === '' ||
            $jumlah === false || $minimum === false ||
            $jumlah < 0 || $minimum < 0) {
            throw new Exception('Data bahan atau jumlah stok tidak valid.');
        }

        $stmt = mysqli_prepare($conn, "
            INSERT INTO stok (nama_bahan, satuan, jumlah, stok_minimum)
            VALUES (?, ?, ?, ?)
        ");
        mysqli_stmt_bind_param($stmt, "ssii", $nama, $satuan, $jumlah, $minimum);
        mysqli_stmt_execute($stmt);

        $stok_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        // Catat stok awal jika jumlahnya lebih dari nol
        if ($jumlah > 0) {
            $jenis = 'masuk';
            $keterangan = 'Stok awal bahan baru';

            $stmt = mysqli_prepare($conn, "
                INSERT INTO riwayat_stok
                (stok_id, user_id, jenis, jumlah, keterangan)
                VALUES (?, ?, ?, ?, ?)
            ");
            mysqli_stmt_bind_param(
                $stmt, "iisis",
                $stok_id, $user_id, $jenis, $jumlah, $keterangan
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        set_flash('success', 'Bahan stok berhasil ditambahkan.');

    // EDIT DATA BAHAN
    } elseif ($aksi === 'edit') {
        $stok_id = (int)($_POST['stok_id'] ?? 0);
        $nama = trim($_POST['nama_bahan'] ?? '');
        $satuan = trim($_POST['satuan'] ?? '');
        $minimum = filter_var($_POST['stok_minimum'] ?? 0, FILTER_VALIDATE_INT);

        if ($stok_id <= 0 || $nama === '' || $satuan === '' ||
            $minimum === false || $minimum < 0) {
            throw new Exception('Data bahan tidak valid.');
        }

        $stmt = mysqli_prepare($conn, "
            UPDATE stok
            SET nama_bahan = ?, satuan = ?, stok_minimum = ?
            WHERE id = ?
        ");
        mysqli_stmt_bind_param($stmt, "ssii", $nama, $satuan, $minimum, $stok_id);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) < 0) {
            throw new Exception('Gagal memperbarui bahan.');
        }

        mysqli_stmt_close($stmt);

        set_flash('success', 'Data bahan berhasil diperbarui.');

    // TRANSAKSI STOK MASUK / KELUAR / PENYESUAIAN
    } elseif ($aksi === 'transaksi') {
        $stok_id = (int)($_POST['stok_id'] ?? 0);
        $jenis = $_POST['jenis'] ?? '';
        $jumlah = filter_var($_POST['jumlah'] ?? null, FILTER_VALIDATE_INT);
        $keterangan = trim($_POST['keterangan'] ?? '');

        if ($stok_id <= 0 || $jumlah === false || $jumlah === null ||
            $jumlah <= 0 ||
            !in_array($jenis, ['masuk', 'keluar', 'penyesuaian'], true)) {
            throw new Exception('Data transaksi stok tidak valid.');
        }

        // Kunci baris agar perubahan stok tidak bertabrakan
        $stmt = mysqli_prepare($conn, "
            SELECT jumlah
            FROM stok
            WHERE id = ?
            FOR UPDATE
        ");
        mysqli_stmt_bind_param($stmt, "i", $stok_id);
        mysqli_stmt_execute($stmt);
        $data_stok = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$data_stok) {
            throw new Exception('Bahan stok tidak ditemukan.');
        }

        $stok_lama = (int)$data_stok['jumlah'];

        if ($jenis === 'masuk') {
            $stok_baru = $stok_lama + $jumlah;
        } elseif ($jenis === 'keluar') {
            if ($jumlah > $stok_lama) {
                throw new Exception('Stok tidak mencukupi untuk pengeluaran tersebut.');
            }
            $stok_baru = $stok_lama - $jumlah;
        } else {
            // Untuk penyesuaian, jumlah berarti stok akhir yang sebenarnya.
            $stok_baru = $jumlah;
            $keterangan = 'Penyesuaian dari ' . $stok_lama .
                          ' menjadi ' . $stok_baru .
                          ($keterangan !== '' ? '. ' . $keterangan : '');
            $jumlah = abs($stok_baru - $stok_lama);
        }

        $stmt = mysqli_prepare($conn, "
            UPDATE stok SET jumlah = ? WHERE id = ?
        ");
        mysqli_stmt_bind_param($stmt, "ii", $stok_baru, $stok_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($jumlah > 0) {
            $stmt = mysqli_prepare($conn, "
                INSERT INTO riwayat_stok
                (stok_id, user_id, jenis, jumlah, keterangan)
                VALUES (?, ?, ?, ?, ?)
            ");
            mysqli_stmt_bind_param(
                $stmt, "iisis",
                $stok_id, $user_id, $jenis, $jumlah, $keterangan
            );
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        set_flash('success', 'Transaksi stok berhasil disimpan.');

    } else {
        throw new Exception('Aksi stok tidak dikenal.');
    }

    mysqli_commit($conn);

} catch (Throwable $e) {
    mysqli_rollback($conn);
    set_flash('danger', $e->getMessage());
}

redirect(base_url('admin/kelola_stok.php'));
