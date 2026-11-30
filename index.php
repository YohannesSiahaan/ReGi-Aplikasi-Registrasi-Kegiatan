<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$total_kegiatan = (int) (mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM kegiatan WHERE status = 'AKTIF'"))[0] ?? 0);
$total_peserta = (int) (mysqli_fetch_row(mysqli_query($conn, 'SELECT COUNT(*) FROM peserta'))[0] ?? 0);
$total_pendaftaran = (int) (mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM pendaftaran WHERE status IN ('TERDAFTAR', 'HADIR')"))[0] ?? 0);

$res_daftar = mysqli_query(
    $conn,
    "SELECT k.id, k.nama_kegiatan, k.tanggal_kegiatan, k.lokasi, k.kuota, k.status,
            COUNT(CASE WHEN p.status IN ('TERDAFTAR', 'HADIR') THEN 1 END) AS terdaftar
     FROM kegiatan k
     LEFT JOIN pendaftaran p ON p.kegiatan_id = k.id
     GROUP BY k.id
     ORDER BY k.tanggal_kegiatan ASC, k.id ASC"
);
$daftar = mysqli_fetch_all($res_daftar, MYSQLI_ASSOC);

$sisa_kuota = 0;
foreach ($daftar as $row) {
    if ($row['status'] === 'AKTIF') {
        $sisa_kuota += max(0, (int) $row['kuota'] - (int) $row['terdaftar']);
    }
}

$judul = 'Dashboard — ReGi';
require_once __DIR__ . '/includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Kegiatan Aktif</div>
        <div class="stat-value"><?= $total_kegiatan ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Master Peserta</div>
        <div class="stat-value"><?= $total_peserta ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Pendaftaran Aktif</div>
        <div class="stat-value"><?= $total_pendaftaran ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Sisa Kuota</div>
        <div class="stat-value"><?= $sisa_kuota ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">Status Kuota Kegiatan Terkini</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>NO</th>
                    <th>NAMA KEGIATAN</th>
                    <th>TANGGAL</th>
                    <th>LOKASI</th>
                    <th class="text-center">KUOTA</th>
                    <th class="text-center">TERDAFTAR</th>
                    <th class="text-center">SISA</th>
                    <th class="text-right">STATUS</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftar)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">Belum ada data kegiatan.</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($daftar as $row): ?>
                        <?php
                        $kuota = (int) $row['kuota'];
                        $terdaftar = (int) $row['terdaftar'];
                        $sisa = max(0, $kuota - $terdaftar);
                        $penuh = ($sisa <= 0 || $row['status'] === 'TUTUP');
                        ?>
                        <tr>
                            <td class="text-muted"><?= $no++ ?></td>
                            <td class="text-bold"><?= e($row['nama_kegiatan']) ?></td>
                            <td><?= e(tgl_indo($row['tanggal_kegiatan'])) ?></td>
                            <td><?= e($row['lokasi']) ?></td>
                            <td class="text-center"><?= $kuota ?></td>
                            <td class="text-center"><?= $terdaftar ?></td>
                            <td class="text-center text-bold"><?= $sisa ?></td>
                            <td class="text-right">
                                <?php if ($penuh): ?>
                                    <span class="badge badge-dark">PENUH</span>
                                <?php else: ?>
                                    <span class="badge badge-outline">TERSEDIA</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
