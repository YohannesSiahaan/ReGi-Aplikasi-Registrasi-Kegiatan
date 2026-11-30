<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$result = mysqli_query(
    $conn,
    "SELECT k.id, k.nama_kegiatan, k.tanggal_kegiatan, k.kuota, k.status,
            COUNT(CASE WHEN p.status IN ('TERDAFTAR', 'HADIR') THEN 1 END) AS terdaftar,
            COUNT(CASE WHEN p.status = 'HADIR' THEN 1 END) AS hadir,
            COUNT(CASE WHEN p.status = 'BATAL' THEN 1 END) AS batal
     FROM kegiatan k
     LEFT JOIN pendaftaran p ON p.kegiatan_id = k.id
     GROUP BY k.id
     ORDER BY k.tanggal_kegiatan ASC, k.id ASC"
);
$laporan = mysqli_fetch_all($result, MYSQLI_ASSOC);

$sum_kuota = 0;
$sum_terdaftar = 0;
$sum_hadir = 0;
$sum_batal = 0;
$sum_sisa = 0;

$judul = 'Laporan Rekapitulasi — ReGi';
require_once __DIR__ . '/includes/header.php';
?>

<div class="print-header">
    <h2>ReGi — Laporan Rekapitulasi Kuota dan Kehadiran Kegiatan</h2>
    <p>Dicetak pada: <?= e(date('d/m/Y H:i')) ?> WIB</p>
</div>

<div class="page-header no-print">
    <h1 class="page-title">Laporan Rekapitulasi</h1>
    <button type="button" class="btn btn-outline" onclick="window.print()">
        <svg class="nav-icon" viewBox="0 0 24 24">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        <span>Cetak Laporan</span>
    </button>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>NO</th>
                    <th>NAMA KEGIATAN</th>
                    <th>TANGGAL</th>
                    <th class="text-center">KUOTA</th>
                    <th class="text-center">TERDAFTAR</th>
                    <th class="text-center">HADIR</th>
                    <th class="text-center">BATAL</th>
                    <th class="text-center">SISA</th>
                    <th class="text-right">STATUS</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($laporan)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted">Belum ada data laporan kegiatan.</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($laporan as $row): ?>
                        <?php
                        $kuota = (int) $row['kuota'];
                        $terdaftar = (int) $row['terdaftar'];
                        $hadir = (int) $row['hadir'];
                        $batal = (int) $row['batal'];
                        $sisa = max(0, $kuota - $terdaftar);
                        $penuh = ($sisa <= 0 || $row['status'] === 'TUTUP');

                        $sum_kuota += $kuota;
                        $sum_terdaftar += $terdaftar;
                        $sum_hadir += $hadir;
                        $sum_batal += $batal;
                        $sum_sisa += $sisa;
                        ?>
                        <tr>
                            <td class="text-muted"><?= $no++ ?></td>
                            <td class="text-bold"><?= e($row['nama_kegiatan']) ?></td>
                            <td><?= e(tgl_indo($row['tanggal_kegiatan'])) ?></td>
                            <td class="text-center"><?= $kuota ?></td>
                            <td class="text-center"><?= $terdaftar ?></td>
                            <td class="text-center text-bold"><?= $hadir ?></td>
                            <td class="text-center text-muted"><?= $batal ?></td>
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
            <tfoot>
                <tr>
                    <td colspan="3">TOTAL KESELURUHAN</td>
                    <td class="text-center"><?= $sum_kuota ?></td>
                    <td class="text-center"><?= $sum_terdaftar ?></td>
                    <td class="text-center"><?= $sum_hadir ?></td>
                    <td class="text-center"><?= $sum_batal ?></td>
                    <td class="text-center"><?= $sum_sisa ?></td>
                    <td class="text-right">-</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
