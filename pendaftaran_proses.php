<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_role('PANITIA');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pendaftaran.php');
    exit;
}

verify_csrf();
$aksi = $_POST['aksi'] ?? '';
$user = current_user();

if ($aksi === 'daftar') {
    $kegiatan_id = (int) ($_POST['kegiatan_id'] ?? 0);
    $peserta_id = (int) ($_POST['peserta_id'] ?? 0);

    if ($kegiatan_id < 1 || $peserta_id < 1) {
        set_flash('error', 'Kegiatan dan peserta wajib dipilih.');
        header('Location: pendaftaran.php');
        exit;
    }

    $in_tx = false;
    try {
        mysqli_begin_transaction($conn);
        $in_tx = true;

        $stmt_keg = mysqli_prepare($conn, 'SELECT id, kuota, status FROM kegiatan WHERE id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmt_keg, 'i', $kegiatan_id);
        mysqli_stmt_execute($stmt_keg);
        $kegiatan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_keg));

        if (!$kegiatan) {
            mysqli_rollback($conn);
            $in_tx = false;
            set_flash('error', 'Data kegiatan tidak ditemukan.');
            header('Location: pendaftaran.php');
            exit;
        }

        if ($kegiatan['status'] !== 'AKTIF') {
            mysqli_rollback($conn);
            $in_tx = false;
            set_flash('error', 'Pendaftaran ditolak karena status kegiatan sudah TUTUP.');
            header('Location: pendaftaran.php');
            exit;
        }

        $stmt_cek = mysqli_prepare($conn, 'SELECT id FROM pendaftaran WHERE kegiatan_id = ? AND peserta_id = ?');
        mysqli_stmt_bind_param($stmt_cek, 'ii', $kegiatan_id, $peserta_id);
        mysqli_stmt_execute($stmt_cek);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek))) {
            mysqli_rollback($conn);
            $in_tx = false;
            set_flash('error', 'Pendaftaran ditolak: peserta sudah tercatat pada kegiatan ini.');
            header('Location: pendaftaran.php');
            exit;
        }

        $terdaftar = hitung_terdaftar($conn, $kegiatan_id);
        if ($terdaftar >= (int) $kegiatan['kuota']) {
            mysqli_rollback($conn);
            $in_tx = false;
            set_flash('error', 'Pendaftaran ditolak: kuota peserta untuk kegiatan ini sudah penuh.');
            header('Location: pendaftaran.php');
            exit;
        }

        $max_id = (int) (mysqli_fetch_row(mysqli_query($conn, 'SELECT COALESCE(MAX(id), 0) FROM pendaftaran'))[0] ?? 0);
        $kode = 'REG-' . date('Y') . '-' . str_pad((string) ($max_id + 1), 3, '0', STR_PAD_LEFT);
        $status_awal = 'TERDAFTAR';
        $user_id = (int) $user['id'];

        $stmt_ins = mysqli_prepare(
            $conn,
            'INSERT INTO pendaftaran (kode_registrasi, kegiatan_id, peserta_id, user_id, status) VALUES (?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt_ins, 'siiis', $kode, $kegiatan_id, $peserta_id, $user_id, $status_awal);
        mysqli_stmt_execute($stmt_ins);

        mysqli_commit($conn);
        $in_tx = false;
        set_flash('success', 'Pendaftaran berhasil dicatat dengan kode ' . $kode . '.');
    } catch (mysqli_sql_exception $e) {
        if ($in_tx) {
            mysqli_rollback($conn);
        }
        set_flash('error', 'Gagal memproses pendaftaran: peserta sudah terdaftar atau terjadi kesalahan sistem.');
    }

    header('Location: pendaftaran.php');
    exit;
}

if ($aksi === 'status') {
    $id = (int) ($_POST['id'] ?? 0);
    $status_baru = $_POST['status'] ?? '';

    if (!in_array($status_baru, ['HADIR', 'BATAL'], true)) {
        set_flash('error', 'Status kehadiran tidak valid.');
        header('Location: pendaftaran.php');
        exit;
    }

    $in_tx = false;
    try {
        mysqli_begin_transaction($conn);
        $in_tx = true;

        $stmt_p = mysqli_prepare($conn, 'SELECT id, kegiatan_id, status FROM pendaftaran WHERE id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmt_p, 'i', $id);
        mysqli_stmt_execute($stmt_p);
        $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_p));

        if (!$data) {
            mysqli_rollback($conn);
            $in_tx = false;
            set_flash('error', 'Data pendaftaran tidak ditemukan.');
            header('Location: pendaftaran.php');
            exit;
        }

        if ($data['status'] === 'BATAL') {
            mysqli_rollback($conn);
            $in_tx = false;
            set_flash('error', 'Pendaftaran yang sudah dibatalkan tidak dapat diubah kembali.');
            header('Location: pendaftaran.php');
            exit;
        }

        $stmt_upd = mysqli_prepare($conn, 'UPDATE pendaftaran SET status = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt_upd, 'si', $status_baru, $id);
        mysqli_stmt_execute($stmt_upd);

        mysqli_commit($conn);
        $in_tx = false;
        if ($status_baru === 'BATAL') {
            set_flash('success', 'Pendaftaran dibatalkan (BATAL) dan kuota kursi otomatis dikembalikan.');
        } else {
            set_flash('success', 'Status pendaftaran berhasil diperbarui menjadi ' . $status_baru . '.');
        }
    } catch (mysqli_sql_exception $e) {
        if ($in_tx) {
            mysqli_rollback($conn);
        }
        set_flash('error', 'Gagal memperbarui status pendaftaran.');
    }

    header('Location: pendaftaran.php');
    exit;
}

header('Location: pendaftaran.php');
exit;
