<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_role('ADMIN');

$edit = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($conn, 'SELECT * FROM kegiatan WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$daftar = mysqli_fetch_all(mysqli_query($conn, 'SELECT * FROM kegiatan ORDER BY tanggal_kegiatan ASC, id ASC'), MYSQLI_ASSOC);

$judul = 'Data Kegiatan — ReGi';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Data Kegiatan</h1>
    <div class="toolbar">
        <div class="search-box">
            <svg class="search-icon" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text" class="search-input js-search" data-target="#tabelKegiatan" placeholder="Cari kegiatan...">
        </div>
        <a href="kegiatan.php#formKegiatan" class="btn btn-dark">+ Tambah Kegiatan</a>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="tabelKegiatan">
            <thead>
                <tr>
                    <th>NO</th>
                    <th>NAMA KEGIATAN</th>
                    <th>TANGGAL</th>
                    <th>LOKASI</th>
                    <th class="text-center">KUOTA</th>
                    <th class="text-center">STATUS</th>
                    <th class="text-right">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">Belum ada data kegiatan.</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($daftar as $row): ?>
                        <tr class="data-row">
                            <td class="text-muted"><?= $no++ ?></td>
                            <td class="text-bold"><?= e($row['nama_kegiatan']) ?></td>
                            <td><?= e(tgl_indo($row['tanggal_kegiatan'])) ?></td>
                            <td><?= e($row['lokasi']) ?></td>
                            <td class="text-center"><?= (int) $row['kuota'] ?></td>
                            <td class="text-center">
                                <span class="badge <?= $row['status'] === 'AKTIF' ? 'badge-outline' : 'badge-dark' ?>">
                                    <?= e($row['status']) ?>
                                </span>
                            </td>
                            <td class="text-right">
                                <a href="kegiatan.php?edit=<?= (int) $row['id'] ?>#formKegiatan" class="link-action">Edit</a>
                                <span class="action-sep">|</span>
                                <form method="post" action="kegiatan_proses.php" class="js-confirm" data-confirm="Hapus kegiatan ini?" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="link-action link-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" id="formKegiatan">
    <div class="card-header"><?= $edit ? 'Edit Kegiatan' : 'Form Kegiatan' ?></div>
    <div class="card-body">
        <form method="post" action="kegiatan_proses.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
            <?php if ($edit): ?>
                <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
            <?php endif; ?>

            <div class="form-grid-5">
                <div>
                    <label class="form-label" for="nama_kegiatan">Nama Kegiatan</label>
                    <input type="text" id="nama_kegiatan" name="nama_kegiatan" class="form-control" placeholder="Nama kegiatan" value="<?= e($edit['nama_kegiatan'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label" for="tanggal_kegiatan">Tanggal</label>
                    <input type="date" id="tanggal_kegiatan" name="tanggal_kegiatan" class="form-control" value="<?= e($edit['tanggal_kegiatan'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label" for="lokasi">Lokasi</label>
                    <input type="text" id="lokasi" name="lokasi" class="form-control" placeholder="Lokasi kegiatan" value="<?= e($edit['lokasi'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label" for="kuota">Kuota</label>
                    <input type="number" id="kuota" name="kuota" class="form-control" min="1" value="<?= e($edit['kuota'] ?? '100') ?>" required>
                </div>
                <div>
                    <label class="form-label" for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="AKTIF" <?= ($edit['status'] ?? 'AKTIF') === 'AKTIF' ? 'selected' : '' ?>>AKTIF</option>
                        <option value="TUTUP" <?= ($edit['status'] ?? '') === 'TUTUP' ? 'selected' : '' ?>>TUTUP</option>
                    </select>
                </div>
            </div>

            <div class="form-actions">
                <a href="kegiatan.php" class="btn btn-outline">Reset</a>
                <button type="submit" class="btn btn-dark">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
