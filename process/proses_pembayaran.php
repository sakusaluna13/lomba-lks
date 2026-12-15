
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$user_id = (int)current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token keamanan tidak valid.');
        redirect(base_url('customer/status_pesanan.php'));
    }

    $pesanan_id = (int)($_POST['pesanan_id'] ?? 0);
    $metode = $_POST['metode_pembayaran'] ?? '';
    $allowed = ['tunai', 'transfer', 'qris'];

    if (!in_array($metode, $allowed, true)) {
        set_flash('danger', 'Metode pembayaran tidak valid.');
        redirect(base_url('customer/status_pesanan.php'));
    }

    mysqli_begin_transaction($conn);

    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, total_harga, status FROM pesanan
             WHERE id = ? AND user_id = ? FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, "ii", $pesanan_id, $user_id);
        mysqli_stmt_execute($stmt);
        $pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$pesanan || $pesanan['status'] !== 'menunggu_pembayaran') {
            throw new Exception('Pesanan tidak ditemukan atau sudah diproses.');
        }

        $bukti = null;

        if (in_array($metode, ['transfer', 'qris'], true)) {
            if (
                empty($_FILES['bukti']['name']) ||
                $_FILES['bukti']['error'] !== UPLOAD_ERR_OK
            ) {
                throw new Exception('Silakan unggah bukti pembayaran.');
            }

            if ($_FILES['bukti']['size'] > 2 * 1024 * 1024) {
                throw new Exception('Ukuran bukti maksimal 2 MB.');
            }

            $mime = mime_content_type($_FILES['bukti']['tmp_name']);
            $extensions = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($extensions[$mime])) {
                throw new Exception('Bukti harus berupa JPG, PNG, atau WEBP.');
            }

            $folder = __DIR__ . '/../assets/images/bukti_pembayaran/';
            if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
                throw new Exception('Folder upload tidak dapat dibuat.');
            }

            $bukti = 'bukti_' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];

            if (!move_uploaded_file($_FILES['bukti']['tmp_name'], $folder . $bukti)) {
                throw new Exception('Gagal mengunggah bukti pembayaran.');
            }
        }

        $jumlah = (float)$pesanan['total_harga'];
        $status_bayar = 'menunggu';

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO pembayaran
             (pesanan_id, metode_pembayaran, jumlah_bayar, bukti_pembayaran, status)
             VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param(
            $stmt, "isdss",
            $pesanan_id, $metode, $jumlah, $bukti, $status_bayar
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Gagal menyimpan pembayaran.');
        }

        $status_pesanan = 'menunggu_konfirmasi';
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE pesanan SET status = ? WHERE id = ? AND user_id = ?"
        );
        mysqli_stmt_bind_param($stmt, "sii", $status_pesanan, $pesanan_id, $user_id);
        mysqli_stmt_execute($stmt);

        mysqli_commit($conn);

        set_flash('success', 'Pembayaran berhasil dikirim dan menunggu konfirmasi admin.');
        redirect(base_url('customer/status_pesanan.php'));

    } catch (Throwable $e) {
        mysqli_rollback($conn);
        if (!empty($bukti) && isset($folder) && is_file($folder . $bukti)) {
            unlink($folder . $bukti);
        }
        set_flash('danger', $e->getMessage());
        redirect(base_url('process/proses_pembayaran.php?id=' . $pesanan_id));
    }
}

$pesanan_id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM pesanan
     WHERE id = ? AND user_id = ? AND status = 'menunggu_pembayaran'"
);
mysqli_stmt_bind_param($stmt, "ii", $pesanan_id, $user_id);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$pesanan) {
    set_flash('warning', 'Pesanan tidak ditemukan atau sudah dibayar.');
    redirect(base_url('customer/status_pesanan.php'));
}

$page_title = 'Pembayaran';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <h3 class="mb-3">Pembayaran Pesanan</h3>

    <div class="card shadow-sm">
        <div class="card-body">
            <p>Kode pesanan: <strong><?= e($pesanan['kode_pesanan']) ?></strong></p>
            <h4 class="text-primary mb-4"><?= rupiah($pesanan['total_harga']) ?></h4>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="pesanan_id" value="<?= $pesanan['id'] ?>">

                <div class="mb-3">
                    <label class="form-label">Metode Pembayaran</label>
                    <select name="metode_pembayaran" id="metode"
                            class="form-select" required>
                        <option value="">Pilih pembayaran</option>
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer</option>
                        <option value="qris">QRIS</option>
                    </select>
                </div>

                <div class="alert alert-info">
                    Untuk transfer atau QRIS, silakan lakukan pembayaran
                    melalui rekening atau QR resmi restoran, kemudian unggah bukti.
                    Nomor rekening dan QR pembayaran perlu diisi oleh pengelola restoran.
                </div>

                <div class="mb-3" id="upload_bukti" style="display:none">
                    <label class="form-label">Bukti Pembayaran (JPG/PNG/WEBP, maks. 2 MB)</label>
                    <input type="file" name="bukti" class="form-control"
                           accept=".jpg,.jpeg,.png,.webp">
                </div>

                <button class="btn btn-primary">Kirim Pembayaran</button>
            </form>
        </div>
    </div>
</div>

<script>
const metode = document.getElementById('metode');
const upload = document.getElementById('upload_bukti');
const bukti = upload.querySelector('input');

function cekMetode() {
    const perluBukti = ['transfer', 'qris'].includes(metode.value);
    upload.style.display = perluBukti ? 'block' : 'none';
    bukti.required = perluBukti;
}
metode.addEventListener('change', cekMetode);
cekMetode();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
