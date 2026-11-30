<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_role('PANITIA');

$edit = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($conn, 'SELECT * FROM peserta WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$daftar = mysqli_fetch_all(mysqli_query($conn, 'SELECT * FROM peserta ORDER BY id ASC'), MYSQLI_ASSOC);

$judul = 'Data Peserta — ReGi';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Data Peserta</h1>
    <div class="toolbar">
        <div class="search-box">
            <svg class="search-icon" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text" class="search-input js-search" data-target="#tabelPeserta" placeholder="Cari peserta...">
        </div>
        <a href="peserta.php#formPeserta" class="btn btn-dark">+ Tambah Peserta</a>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="tabelPeserta">
            <thead>
                <tr>
                    <th>NO</th>
                    <th>NO. IDENTITAS</th>
                    <th>NAMA LENGKAP</th>
                    <th>EMAIL</th>
                    <th>NO. HP</th>
                    <th class="text-center">BERKAS</th>
                    <th class="text-right">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">Belum ada data master peserta.</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($daftar as $row): ?>
                        <tr class="data-row">
                            <td class="text-muted"><?= $no++ ?></td>
                            <td class="font-mono"><?= e($row['no_identitas']) ?></td>
                            <td class="text-bold"><?= e($row['nama']) ?></td>
                            <td class="text-muted"><?= e($row['email'] ?: '-') ?></td>
                            <td><?= e($row['telepon'] ?: '-') ?></td>
                            <td class="text-center">
                                <button type="button"
                                        class="btn btn-outline btn-sm js-lihat-foto"
                                        data-src="uploads/identitas/<?= e($row['file_identitas']) ?>"
                                        data-nama="<?= e($row['nama']) ?>">
                                    <svg class="btn-icon" viewBox="0 0 24 24">
                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                        <polyline points="21 15 16 10 5 21"></polyline>
                                    </svg>
                                    <span>Lihat Foto</span>
                                </button>
                            </td>
                            <td class="text-right">
                                <a href="peserta.php?edit=<?= (int) $row['id'] ?>#formPeserta" class="link-action">Edit</a>
                                <span class="action-sep">|</span>
                                <form method="post" action="peserta_proses.php" class="js-confirm" data-confirm="Hapus data peserta ini?" style="display:inline;">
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

<div class="card" id="formPeserta">
    <div class="card-header">
        <span><?= $edit ? 'Edit Peserta' : 'Form Peserta' ?></span>
        <?php if ($edit): ?>
            <a href="peserta.php" class="btn btn-outline btn-sm">Batal Edit</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form method="post" action="peserta_proses.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
            <?php if ($edit): ?>
                <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
            <?php endif; ?>

            <div class="form-grid-3">
                <div>
                    <label class="form-label" for="no_identitas">No. Identitas</label>
                    <input type="text" id="no_identitas" name="no_identitas" class="form-control" placeholder="NIM / NIK" value="<?= e($edit['no_identitas'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label" for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" class="form-control" placeholder="Nama lengkap" value="<?= e($edit['nama'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="nama@domain.com" value="<?= e($edit['email'] ?? '') ?>">
                </div>
            </div>

            <div class="form-grid-peserta-bottom">
                <div>
                    <label class="form-label" for="telepon">No. HP</label>
                    <input type="text" id="telepon" name="telepon" class="form-control" placeholder="08xxxxxxxxxx" value="<?= e($edit['telepon'] ?? '') ?>">
                </div>
                <div>
                    <label class="form-label" for="file_identitas">Berkas (JPG/PNG, Maks. 2 MB)</label>
                    <div class="file-input-wrap">
                        <input type="file" id="file_identitas" name="file_identitas" class="file-input-hidden" accept=".jpg,.jpeg,.png" <?= $edit ? '' : 'required' ?>>
                        <span class="file-input-name text-muted" id="fileIdentitasName">
                            <?= $edit && !empty($edit['file_identitas']) ? e($edit['file_identitas']) : 'Pilih berkas...' ?>
                        </span>
                        <span class="btn btn-outline btn-sm file-input-btn">Browse</span>
                    </div>
                </div>
                <div>
                    <button type="submit" class="btn btn-dark btn-block">Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
