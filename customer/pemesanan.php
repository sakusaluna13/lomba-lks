
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

if (empty($_SESSION['cart'])) {
    set_flash('warning', 'Keranjang masih kosong.');
    redirect(base_url('customer/menu.php'));
}

$meja = mysqli_query(
    $conn,
    "SELECT * FROM meja WHERE status = 'tersedia' ORDER BY nomor_meja"
);

$page_title = 'Checkout Pesanan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <h3 class="mb-4">Checkout Pesanan</h3>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="<?= base_url('process/proses_pesanan.php') ?>">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                <div class="mb-3">
                    <label class="form-label">Tipe Pesanan</label>
                    <select name="tipe_pesanan" id="tipe_pesanan"
                            class="form-select" required>
                        <option value="dine_in">Makan di Tempat</option>
                        <option value="take_away">Dibawa Pulang</option>
                    </select>
                </div>

                <div class="mb-3" id="pilih_meja">
                    <label class="form-label">Pilih Meja</label>
                    <select name="meja_id" class="form-select">
                        <option value="">Pilih meja</option>
                        <?php while ($m = mysqli_fetch_assoc($meja)): ?>
                            <option value="<?= $m['id'] ?>">
                                <?= e($m['nomor_meja']) ?> (Kapasitas <?= (int)$m['kapasitas'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Catatan Pesanan</label>
                    <textarea name="catatan" class="form-control"
                              rows="3" placeholder="Contoh: tidak pedas..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Buat Pesanan
                </button>
                <a href="<?= base_url('customer/keranjang.php') ?>"
                   class="btn btn-light">Kembali</a>
            </form>
        </div>
    </div>
</div>

<script>
const tipe = document.getElementById('tipe_pesanan');
const areaMeja = document.getElementById('pilih_meja');
const selectMeja = areaMeja.querySelector('select');

function aturMeja() {
    const dineIn = tipe.value === 'dine_in';
    areaMeja.style.display = dineIn ? 'block' : 'none';
    selectMeja.required = dineIn;
}
tipe.addEventListener('change', aturMeja);
aturMeja();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
