
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$page_title = 'Keranjang Belanja';
$cart = $_SESSION['cart'] ?? [];
$items = [];
$total = 0;

if ($cart) {
    $ids = array_map('intval', array_keys($cart));
    $id_list = implode(',', $ids);

    $result = mysqli_query(
        $conn,
        "SELECT id, nama_menu, harga, stok, gambar
         FROM menu
         WHERE id IN ($id_list) AND status = 'tersedia'"
    );

    while ($row = mysqli_fetch_assoc($result)) {
        $jumlah = (int)$cart[$row['id']];
        $row['jumlah'] = $jumlah;
        $row['subtotal'] = (float)$row['harga'] * $jumlah;
        $items[] = $row;
        $total += $row['subtotal'];
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <h3 class="mb-4">Keranjang Belanja</h3>

    <?php if (!$items): ?>
        <div class="alert alert-info">
            Keranjang masih kosong.
            <a href="<?= base_url('customer/menu.php') ?>">Lihat menu</a>
        </div>
    <?php else: ?>
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Harga</th>
                            <th style="width:180px">Jumlah</th>
                            <th>Subtotal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= e($item['nama_menu']) ?></td>
                            <td><?= rupiah($item['harga']) ?></td>
                            <td>
                                <form method="POST"
                                      action="<?= base_url('process/proses_add_order.php') ?>"
                                      class="d-flex gap-2">
                                    <input type="hidden" name="csrf_token"
                                           value="<?= csrf_token() ?>">
                                    <input type="hidden" name="menu_id"
                                           value="<?= $item['id'] ?>">
                                    <input type="number" name="jumlah"
                                           class="form-control form-control-sm"
                                           min="1" max="<?= (int)$item['stok'] ?>"
                                           value="<?= $item['jumlah'] ?>">
                                    <button class="btn btn-sm btn-outline-primary">Ubah</button>
                                </form>
                            </td>
                            <td><?= rupiah($item['subtotal']) ?></td>
                            <td>
                                <form method="POST"
                                      action="<?= base_url('process/proses_add_order.php') ?>">
                                    <input type="hidden" name="csrf_token"
                                           value="<?= csrf_token() ?>">
                                    <input type="hidden" name="menu_id"
                                           value="<?= $item['id'] ?>">
                                    <input type="hidden" name="hapus" value="1">
                                    <button class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('Hapus menu ini?')">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Total</th>
                            <th colspan="2"><?= rupiah($total) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="d-flex justify-content-between mt-3">
            <a href="<?= base_url('customer/menu.php') ?>" class="btn btn-light">
                Tambah Menu
            </a>
            <a href="<?= base_url('customer/pemesanan.php') ?>"
               class="btn btn-primary">
                Lanjut Checkout
            </a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
