
<?php
require_once __DIR__ . "/../includes/auth.php";

require_role("admin");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('admin/konfirmasi_pesanan.php'));
}

if (!verify_csrf()) {
    set_flash('danger', 'Permintaan tidak valid.');
    redirect(base_url('admin/konfirmasi_pesanan.php'));
}

$pesanan_id = (int)($_POST['pesanan_id'] ?? 0);

if ($pesanan_id <= 0) {
    set_flash('danger', 'ID pesanan tidak valid.');
    redirect(base_url('admin/konfirmasi_pesanan.php'));
}

mysqli_begin_transaction($conn);

try {

    $stmt = mysqli_prepare($conn, "
        SELECT id, user_id, kode_pesanan, meja_id
        FROM pesanan
        WHERE id = ? AND status = 'siap_disajikan'
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $pesanan_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $pesanan = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$pesanan) {
        throw new Exception("Pesanan tidak ditemukan atau belum siap disajikan.");
    }

    // Ubah status pesanan menjadi selesai
    $stmt = mysqli_prepare($conn, "
        UPDATE pesanan
        SET status = 'selesai'
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $pesanan_id);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal memperbarui status pesanan.");
    }

    mysqli_stmt_close($stmt);

    // Kosongkan meja jika pesanan dine in
    if (!empty($pesanan['meja_id'])) {

        $meja_id = (int)$pesanan['meja_id'];

        $stmt = mysqli_prepare($conn, "
            UPDATE meja
            SET status = 'tersedia'
            WHERE id = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $meja_id);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Gagal memperbarui status meja.");
        }

        mysqli_stmt_close($stmt);
    }

    // Kirim notifikasi ke customer
    $judul = "Pesanan Telah Disajikan";
    $pesan = "Pesanan " . $pesanan['kode_pesanan'] .
             " telah dikonfirmasi selesai disajikan.";

    $user_id = (int)$pesanan['user_id'];

    $stmt = mysqli_prepare($conn, "
        INSERT INTO notifikasi
        (user_id, pesanan_id, judul, pesan, status, created_at)
        VALUES (?, ?, ?, ?, 'belum_dibaca', NOW())
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "iiss",
        $user_id,
        $pesanan_id,
        $judul,
        $pesan
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal membuat notifikasi.");
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    set_flash('success', 'Pesanan berhasil dikonfirmasi selesai disajikan.');

} catch (Throwable $e) {

    mysqli_rollback($conn);

    set_flash('danger', $e->getMessage());
}

redirect(base_url('admin/konfirmasi_pesanan.php'));
?>
