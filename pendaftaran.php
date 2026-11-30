<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_role('PANITIA');

$res_kegiatan = mysqli_query(
    $conn,
    "SELECT k.id, k.nama_kegiatan, k.kuota,
            COUNT(CASE WHEN p.status IN ('TERDAFTAR', 'HADIR') THEN 1 END) AS terdaftar
     FROM kegiatan k
     LEFT JOIN pendaftaran p ON p.kegiatan_id = k.id
     WHERE k.status = 'AKTIF'
     GROUP BY k.id
     ORDER BY k.tanggal_kegiatan ASC, k.id ASC"
);
$kegiatan_aktif = mysqli_fetch_all($res_kegiatan, MYSQLI_ASSOC);

$daftar_peserta = mysqli_fetch_all(mysqli_query($conn, 'SELECT id, no_identitas, nama FROM peserta ORDER BY nama ASC'), MYSQLI_ASSOC);

$res_transaksi = mysqli_query(
    $conn,
    'SELECT p.id, p.kode_registrasi, p.status, p.dibuat_pada,
            ps.nama AS nama_peserta, ps.no_identitas,
            k.nama_kegiatan, u.nama AS petugas
     FROM pendaftaran p
     JOIN peserta ps ON p.peserta_id = ps.id
     JOIN kegiatan k ON p.kegiatan_id = k.id
     JOIN users u ON p.user_id = u.id
     ORDER BY p.id ASC'
);
$daftar_transaksi = mysqli_fetch_all($res_transaksi, MYSQLI_ASSOC);

$judul = 'Transaksi Pendaftaran — ReGi';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Transaksi Pendaftaran</h1>
    <div class="search-box">
        <svg class="search-icon" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <input type="text" class="search-input js-search" data-target="#tabelPendaftaran" placeholder="Cari pendaftaran...">
    </div>
</div>

<div class="split-grid">
    <div class="card">
        <div class="card-header">Form Pendaftaran</div>
        <div class="card-body">
            <form method="post" action="pendaftaran_proses.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="daftar">

                <div class="form-group">
                    <label class="form-label" for="kegiatan_id">Pilih Kegiatan</label>
                    <select id="kegiatan_id" name="kegiatan_id" class="form-control" required>
                        <option value="">-- Pilih Kegiatan --</option>
                        <?php foreach ($kegiatan_aktif as $k): ?>
                            <?php $sisa = max(0, (int) $k['kuota'] - (int) $k['terdaftar']); ?>
                            <option value="<?= (int) $k['id'] ?>">
                                <?= e($k['nama_kegiatan']) ?> (Sisa: <?= $sisa ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="peserta_id">Pilih Peserta</label>
                    <select id="peserta_id" name="peserta_id" class="form-control" required>
                        <option value="">-- Pilih Peserta --</option>
                        <?php foreach ($daftar_peserta as $ps): ?>
                            <option value="<?= (int) $ps['id'] ?>">
                                <?= e($ps['nama']) ?> (<?= e($ps['no_identitas']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-dark btn-block" style="margin-top: 6px;">Daftarkan</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table id="tabelPendaftaran">
                <thead>
                    <tr>
                        <th>KODE REG</th>
                        <th>PESERTA</th>
                        <th>KEGIATAN</th>
                        <th class="text-center">STATUS</th>
                        <th class="text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftar_transaksi)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">Belum ada transaksi pendaftaran.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftar_transaksi as $row): ?>
                            <tr class="data-row">
                                <td class="text-bold font-mono"><?= e($row['kode_registrasi']) ?></td>
                                <td class="text-bold"><?= e($row['nama_peserta']) ?></td>
                                <td><?= e($row['nama_kegiatan']) ?></td>
                                <td class="text-center">
                                    <?php if ($row['status'] === 'HADIR'): ?>
                                        <span class="badge badge-dark">HADIR</span>
                                    <?php elseif ($row['status'] === 'BATAL'): ?>
                                        <span class="badge badge-muted">BATAL</span>
                                    <?php else: ?>
                                        <span class="badge badge-soft">TERDAFTAR</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right">
                                    <?php if ($row['status'] === 'BATAL'): ?>
                                        <span class="text-muted">-</span>
                                    <?php else: ?>
                                        <div style="display:inline-flex; gap:6px; justify-content:flex-end;">
                                            <?php if ($row['status'] === 'TERDAFTAR'): ?>
                                                <form method="post" action="pendaftaran_proses.php">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                    <input type="hidden" name="aksi" value="status">
                                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                    <input type="hidden" name="status" value="HADIR">
                                                    <button type="submit" class="btn btn-dark btn-sm">Hadir</button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" action="pendaftaran_proses.php" class="js-confirm" data-confirm="Batalkan pendaftaran ini? Kuota kursi akan dikembalikan.">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="aksi" value="status">
                                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                <input type="hidden" name="status" value="BATAL">
                                                <button type="submit" class="btn btn-outline btn-sm">Batal</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
