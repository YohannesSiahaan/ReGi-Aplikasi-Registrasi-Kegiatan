<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_role('ADMIN');

$edit = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($conn, 'SELECT * FROM users WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$roles = mysqli_fetch_all(mysqli_query($conn, 'SELECT * FROM roles ORDER BY id ASC'), MYSQLI_ASSOC);
$res_users = mysqli_query(
    $conn,
    'SELECT u.id, u.nama, u.username, u.aktif, r.nama AS role
     FROM users u
     JOIN roles r ON u.role_id = r.id
     ORDER BY u.id ASC'
);
$daftar = mysqli_fetch_all($res_users, MYSQLI_ASSOC);

$judul = 'Data Pengguna — ReGi';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Data Pengguna</h1>
    <div class="toolbar">
        <div class="search-box">
            <svg class="search-icon" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text" class="search-input js-search" data-target="#tabelUsers" placeholder="Cari pengguna...">
        </div>
        <a href="users.php#formUser" class="btn btn-dark">+ Tambah Pengguna</a>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table id="tabelUsers">
            <thead>
                <tr>
                    <th>NO</th>
                    <th>NAMA LENGKAP</th>
                    <th>USERNAME</th>
                    <th class="text-center">ROLE</th>
                    <th class="text-center">STATUS</th>
                    <th class="text-right">AKSI</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($daftar as $row): ?>
                    <tr class="data-row">
                        <td class="text-muted"><?= $no++ ?></td>
                        <td class="text-bold"><?= e($row['nama']) ?></td>
                        <td><?= e($row['username']) ?></td>
                        <td class="text-center"><span class="badge badge-soft"><?= e($row['role']) ?></span></td>
                        <td class="text-center">
                            <span class="badge <?= (int) $row['aktif'] === 1 ? 'badge-outline' : 'badge-dark' ?>">
                                <?= (int) $row['aktif'] === 1 ? 'AKTIF' : 'NONAKTIF' ?>
                            </span>
                        </td>
                        <td class="text-right">
                            <a href="users.php?edit=<?= (int) $row['id'] ?>#formUser" class="link-action">Edit</a>
                            <?php if ((int) $row['id'] !== (int) current_user()['id']): ?>
                                <span class="action-sep">|</span>
                                <form method="post" action="users_proses.php" class="js-confirm" data-confirm="Hapus akun pengguna ini?" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="link-action link-danger">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" id="formUser">
    <div class="card-header"><?= $edit ? 'Edit Pengguna' : 'Form Pengguna' ?></div>
    <div class="card-body">
        <form method="post" action="users_proses.php" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
            <?php if ($edit): ?>
                <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
            <?php endif; ?>

            <div class="form-grid-5">
                <div>
                    <label class="form-label" for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" class="form-control" placeholder="Nama petugas" value="<?= e($edit['nama'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label" for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="Username" value="<?= e($edit['username'] ?? '') ?>" required>
                </div>
                <div>
                    <label class="form-label" for="password"><?= $edit ? 'Password Baru (Opsional)' : 'Password' ?></label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="<?= $edit ? 'Kosongkan jika tetap' : 'Masukkan password' ?>" <?= $edit ? '' : 'required' ?>>
                </div>
                <div>
                    <label class="form-label" for="role_id">Role</label>
                    <select id="role_id" name="role_id" class="form-control">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int) $r['id'] ?>" <?= (int) ($edit['role_id'] ?? 2) === (int) $r['id'] ? 'selected' : '' ?>>
                                <?= e($r['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="aktif">Status</label>
                    <select id="aktif" name="aktif" class="form-control">
                        <option value="1" <?= (int) ($edit['aktif'] ?? 1) === 1 ? 'selected' : '' ?>>AKTIF</option>
                        <option value="0" <?= (int) ($edit['aktif'] ?? 1) === 0 ? 'selected' : '' ?>>NONAKTIF</option>
                    </select>
                </div>
            </div>

            <div class="form-actions">
                <a href="users.php" class="btn btn-outline">Reset</a>
                <button type="submit" class="btn btn-dark">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
