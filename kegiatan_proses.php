<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_role('ADMIN');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kegiatan.php');
    exit;
}

verify_csrf();
$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'tambah' || $aksi === 'ubah') {
    $id = (int) ($_POST['id'] ?? 0);
    $nama = trim($_POST['nama_kegiatan'] ?? '');
    $tanggal = trim($_POST['tanggal_kegiatan'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $kuota = (int) ($_POST['kuota'] ?? 0);
    $status = $_POST['status'] ?? 'AKTIF';

    if ($nama === '' || $tanggal === '' || $lokasi === '' || $kuota < 1 || !in_array($status, ['AKTIF', 'TUTUP'], true)) {
        set_flash('error', 'Semua data kegiatan wajib diisi dengan benar dan kuota minimal 1.');
        header('Location: kegiatan.php');
        exit;
    }

    try {
        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, 'INSERT INTO kegiatan (nama_kegiatan, tanggal_kegiatan, lokasi, kuota, status) VALUES (?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sssis', $nama, $tanggal, $lokasi, $kuota, $status);
            mysqli_stmt_execute($stmt);
            set_flash('success', 'Data kegiatan berhasil ditambahkan.');
        } else {
            $terdaftar = hitung_terdaftar($conn, $id);
            if ($kuota < $terdaftar) {
                set_flash('error', 'Kuota tidak boleh lebih kecil dari jumlah peserta aktif saat ini (' . $terdaftar . ').');
                header('Location: kegiatan.php?edit=' . $id . '#formKegiatan');
                exit;
            }
            $stmt = mysqli_prepare($conn, 'UPDATE kegiatan SET nama_kegiatan = ?, tanggal_kegiatan = ?, lokasi = ?, kuota = ?, status = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'sssisi', $nama, $tanggal, $lokasi, $kuota, $status, $id);
            mysqli_stmt_execute($stmt);
            set_flash('success', 'Data kegiatan berhasil diperbarui.');
        }
    } catch (mysqli_sql_exception $e) {
        set_flash('error', 'Gagal menyimpan data kegiatan.');
    }

    header('Location: kegiatan.php');
    exit;
}

if ($aksi === 'hapus') {
    $id = (int) ($_POST['id'] ?? 0);

    try {
        $cek = mysqli_prepare($conn, 'SELECT COUNT(*) FROM pendaftaran WHERE kegiatan_id = ?');
        mysqli_stmt_bind_param($cek, 'i', $id);
        mysqli_stmt_execute($cek);
        $jumlah_terkait = (int) (mysqli_fetch_row(mysqli_stmt_get_result($cek))[0] ?? 0);
        if ($jumlah_terkait > 0) {
            set_flash('error', 'Kegiatan tidak dapat dihapus karena sudah memiliki riwayat transaksi pendaftaran.');
            header('Location: kegiatan.php');
            exit;
        }

        $stmt = mysqli_prepare($conn, 'DELETE FROM kegiatan WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        set_flash('success', 'Data kegiatan berhasil dihapus.');
    } catch (mysqli_sql_exception $e) {
        set_flash('error', 'Kegiatan tidak dapat dihapus karena masih memiliki riwayat transaksi.');
    }

    header('Location: kegiatan.php');
    exit;
}

header('Location: kegiatan.php');
exit;
