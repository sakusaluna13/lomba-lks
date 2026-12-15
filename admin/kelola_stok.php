
<?php
require_once '../includes/auth.php';
require_role('admin');

// Ambil data stok
$data_stok = mysqli_query($conn, "
    SELECT * FROM stok
    ORDER BY nama_bahan ASC
");

// Ambil riwayat stok
$riwayat = mysqli_query($conn, "
    SELECT r.*, s.nama_bahan, u.nama AS nama_user
    FROM riwayat_stok r
    JOIN stok s ON r.stok_id = s.id
    JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC
    LIMIT 20
");

require_once '../includes/header.php';
?>

<div class="container-fluid">

    <h3 class="fw-bold mb-4">Kelola Stok Bahan</h3>

    <?php $flash = get_flash(); ?>
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- TAMBAH BAHAN -->
    <div class="card shadow-sm mb-4">
        <div class="card-header fw-bold">Tambah Bahan Baru</div>
        <div class="card-body">
            <form action="<?= e(base_url('process/proses_stok.php')) ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="tambah">

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Nama Bahan</label>
                        <input type="text" name="nama_bahan" class="form-control" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Satuan</label>
                        <input type="text" name="satuan" class="form-control"
                               placeholder="kg, liter, pcs" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Jumlah Awal</label>
                        <input type="number" name="jumlah" class="form-control"
                               min="0" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Stok Minimum</label>
                        <input type="number" name="stok_minimum" class="form-control"
                               min="0" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary mt-3">
                    <i class="bi bi-plus-circle"></i> Tambah Bahan
                </button>
            </form>
        </div>
    </div>

    <!-- DATA STOK -->
    <div class="card shadow-sm mb-4">
        <div class="card-header fw-bold">Daftar Stok Bahan</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Bahan</th>
                            <th>Jumlah</th>
                            <th>Stok Minimum</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (mysqli_num_rows($data_stok) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($stok = mysqli_fetch_assoc($data_stok)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= e($stok['nama_bahan']) ?></td>
                                <td>
                                    <?= (int)$stok['jumlah'] ?>
                                    <?= e($stok['satuan']) ?>
                                </td>
                                <td>
                                    <?= (int)$stok['stok_minimum'] ?>
                                    <?= e($stok['satuan']) ?>
                                </td>
                                <td>
                                    <?php if ($stok['jumlah'] <= $stok['stok_minimum']): ?>
                                        <span class="badge bg-danger">Stok Menipis</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Aman</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning"
                                        data-bs-toggle="modal"
                                        data-bs-target="#edit<?= (int)$stok['id'] ?>">
                                        Edit
                                    </button>

                                    <button class="btn btn-sm btn-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#transaksi<?= (int)$stok['id'] ?>">
                                        Update Stok
                                    </button>
                                </td>
                            </tr>

                            <!-- MODAL EDIT -->
                            <div class="modal fade" id="edit<?= (int)$stok['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="<?= e(base_url('process/proses_stok.php')) ?>"
                                              method="POST">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Edit Bahan</h5>
                                                <button type="button" class="btn-close"
                                                        data-bs-dismiss="modal"></button>
                                            </div>

                                            <div class="modal-body">
                                                <input type="hidden" name="csrf_token"
                                                       value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="aksi" value="edit">
                                                <input type="hidden" name="stok_id"
                                                       value="<?= (int)$stok['id'] ?>">

                                                <label class="form-label">Nama Bahan</label>
                                                <input type="text" name="nama_bahan"
                                                       class="form-control mb-3"
                                                       value="<?= e($stok['nama_bahan']) ?>" required>

                                                <label class="form-label">Satuan</label>
                                                <input type="text" name="satuan"
                                                       class="form-control mb-3"
                                                       value="<?= e($stok['satuan']) ?>" required>

                                                <label class="form-label">Stok Minimum</label>
                                                <input type="number" name="stok_minimum"
                                                       class="form-control"
                                                       min="0"
                                                       value="<?= (int)$stok['stok_minimum'] ?>" required>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="submit" class="btn btn-primary">
                                                    Simpan Perubahan
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- MODAL TRANSAKSI STOK -->
                            <div class="modal fade" id="transaksi<?= (int)$stok['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="<?= e(base_url('process/proses_stok.php')) ?>"
                                              method="POST">
                                            <div class="modal-header">
                                                <h5 class="modal-title">
                                                    Update Stok <?= e($stok['nama_bahan']) ?>
                                                </h5>
                                                <button type="button" class="btn-close"
                                                        data-bs-dismiss="modal"></button>
                                            </div>

                                            <div class="modal-body">
                                                <input type="hidden" name="csrf_token"
                                                       value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="aksi" value="transaksi">
                                                <input type="hidden" name="stok_id"
                                                       value="<?= (int)$stok['id'] ?>">

                                                <p>Stok sekarang:
                                                    <strong><?= (int)$stok['jumlah'] ?>
                                                        <?= e($stok['satuan']) ?></strong>
                                                </p>

                                                <label class="form-label">Jenis Transaksi</label>
                                                <select name="jenis" class="form-select mb-3" required>
                                                    <option value="masuk">Stok Masuk</option>
                                                    <option value="keluar">Stok Keluar</option>
                                                    <option value="penyesuaian">Penyesuaian Stok</option>
                                                </select>

                                                <label class="form-label">
                                                    Jumlah
                                                </label>
                                                <input type="number" name="jumlah"
                                                       class="form-control mb-3"
                                                       min="1" required>

                                                <small class="text-muted">
                                                    Untuk penyesuaian, masukkan jumlah stok akhir yang sebenarnya.
                                                </small>

                                                <label class="form-label mt-3">Keterangan</label>
                                                <textarea name="keterangan"
                                                          class="form-control"
                                                          rows="2"></textarea>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="submit" class="btn btn-primary">
                                                    Simpan Transaksi
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">
                                Belum ada data stok.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- RIWAYAT STOK -->
    <div class="card shadow-sm mb-4">
        <div class="card-header fw-bold">Riwayat Perubahan Stok</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Bahan</th>
                            <th>Jenis</th>
                            <th>Jumlah</th>
                            <th>Admin</th>
                            <th>Keterangan</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (mysqli_num_rows($riwayat) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($r = mysqli_fetch_assoc($riwayat)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= e($r['nama_bahan']) ?></td>
                                <td><?= e(ucfirst($r['jenis'])) ?></td>
                                <td><?= (int)$r['jumlah'] ?></td>
                                <td><?= e($r['nama_user']) ?></td>
                                <td><?= e($r['keterangan'] ?? '-') ?></td>
                                <td><?= date('d-m-Y H:i', strtotime($r['created_at'])) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center">
                                Belum ada riwayat stok.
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
