
<?php
require_once __DIR__ . "/../includes/auth.php";

require_role("produksi");

// Pastikan hanya POST yang diproses
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('produksi/dashboard.php'));
}

// Validasi CSRF
if (!verify_csrf()) {
    set_flash('danger', 'Permintaan tidak valid. Silakan coba lagi.');
    redirect(base_url('produksi/dashboard.php'));
}

$detail_id = (int)($_POST['detail_id'] ?? 0);
$status_baru = $_POST['status'] ?? '';

if ($detail_id <= 0 || !in_array($status_baru, ['diproses', 'selesai'], true)) {
    set_flash('danger', 'Data pesanan tidak valid.');
    redirect(base_url('produksi/dashboard.php'));
}

try {
    mysqli_begin_transaction($conn);

    // Ambil detail pesanan dan kunci baris selama transaksi
    $stmt = mysqli_prepare($conn, "
        SELECT
            d.id,
            d.status_produksi,
            d.bagian_produksi,
            p.id AS pesanan_id,
            p.user_id,
            p.kode_pesanan,
            p.status AS status_pesanan
        FROM detail_pesanan d
        JOIN pesanan p ON d.pesanan_id = p.id
        WHERE d.id = ?
        FOR UPDATE
    ");

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan data pesanan.");
    }

    mysqli_stmt_bind_param($stmt, "i", $detail_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $detail = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$detail) {
        throw new Exception("Detail pesanan tidak ditemukan.");
    }

    $bagian = $detail['bagian_produksi'];

    if (!in_array($bagian, ['dapur', 'bar'], true)) {
        throw new Exception("Bagian produksi tidak valid.");
    }

    if (!in_array($detail['status_pesanan'], ['menunggu_konfirmasi', 'diproses'], true)) {
        throw new Exception("Pesanan tidak dapat diperbarui karena statusnya sudah berubah.");
    }

    // Validasi urutan status produksi
    if ($status_baru === 'diproses' && $detail['status_produksi'] !== 'menunggu') {
        throw new Exception("Pesanan ini bukan dalam status menunggu.");
    }

    if ($status_baru === 'selesai' && $detail['status_produksi'] !== 'diproses') {
        throw new Exception("Pesanan harus diproses terlebih dahulu.");
    }

    // Perbarui status item
    $stmt = mysqli_prepare($conn, "
        UPDATE detail_pesanan
        SET status_produksi = ?
        WHERE id = ?
    ");

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan pembaruan status.");
    }

    mysqli_stmt_bind_param($stmt, "si", $status_baru, $detail_id);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal memperbarui status produksi.");
    }

    mysqli_stmt_close($stmt);

    $pesanan_id = (int)$detail['pesanan_id'];

    // Hitung item yang belum selesai
    $stmt = mysqli_prepare($conn, "
        SELECT COUNT(*) AS belum_selesai
        FROM detail_pesanan
        WHERE pesanan_id = ?
        AND status_produksi != 'selesai'
    ");

    if (!$stmt) {
        throw new Exception("Gagal menghitung item pesanan.");
    }

    mysqli_stmt_bind_param($stmt, "i", $pesanan_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $jumlah = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ((int)$jumlah['belum_selesai'] === 0) {

        // Semua item selesai, pesanan siap disajikan
        $stmt = mysqli_prepare($conn, "
            UPDATE pesanan
            SET status = 'siap_disajikan'
            WHERE id = ?
        ");

        if (!$stmt) {
            throw new Exception("Gagal memperbarui status pesanan.");
        }

        mysqli_stmt_bind_param($stmt, "i", $pesanan_id);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Gagal mengubah status pesanan.");
        }

        mysqli_stmt_close($stmt);

        // Kirim notifikasi kepada customer
        $judul = "Pesanan Siap Disajikan";
        $pesan = "Pesanan " . $detail['kode_pesanan'] .
                 " sudah selesai disiapkan dan siap disajikan.";

        $user_id = (int)$detail['user_id'];

        $stmt = mysqli_prepare($conn, "
            INSERT INTO notifikasi
            (user_id, pesanan_id, judul, pesan, status, created_at)
            VALUES (?, ?, ?, ?, 'belum_dibaca', NOW())
        ");

        if (!$stmt) {
            throw new Exception("Gagal menyiapkan notifikasi.");
        }

        mysqli_stmt_bind_param(
            $stmt,
            "iiss",
            $user_id,
            $pesanan_id,
            $judul,
            $pesan
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Gagal mengirim notifikasi.");
        }

        mysqli_stmt_close($stmt);

        set_flash('success', 'Semua item selesai. Pesanan siap disajikan!');

    } else {

        // Masih ada item yang belum selesai
        $stmt = mysqli_prepare($conn, "
            UPDATE pesanan
            SET status = 'diproses'
            WHERE id = ?
            AND status = 'menunggu_konfirmasi'
        ");

        if (!$stmt) {
            throw new Exception("Gagal memperbarui status pesanan.");
        }

        mysqli_stmt_bind_param($stmt, "i", $pesanan_id);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Gagal memperbarui status pesanan.");
        }

        mysqli_stmt_close($stmt);

        set_flash('success', 'Status produksi berhasil diperbarui.');
    }

    mysqli_commit($conn);

} catch (Throwable $e) {

    mysqli_rollback($conn);

    set_flash('danger', 'Terjadi kesalahan: ' . $e->getMessage());
}

// Kembali ke halaman bagian produksi
if ($bagian === 'bar') {
    redirect(base_url('produksi/bar_minuman.php'));
} else {
    redirect(base_url('produksi/dapur.php'));
}
?>
