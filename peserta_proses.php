<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_role('PANITIA');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: peserta.php');
    exit;
}

verify_csrf();
$aksi = $_POST['aksi'] ?? '';
$folder = __DIR__ . '/uploads/identitas/';

if (!is_dir($folder)) {
    mkdir($folder, 0755, true);
}

function proses_upload($file, $folder)
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Gagal mengunggah berkas identitas.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['error' => 'Ukuran berkas identitas maksimal 2 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
        return ['error' => 'Format berkas harus JPG atau PNG.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
        return ['error' => 'Isi berkas bukan gambar JPG/PNG yang valid.'];
    }

    $nama_file = 'id_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $folder . $nama_file)) {
        return ['error' => 'Tidak dapat menyimpan berkas ke server.'];
    }

    return ['nama_file' => $nama_file];
}

if ($aksi === 'tambah' || $aksi === 'ubah') {
    $id = (int) ($_POST['id'] ?? 0);
    $no_identitas = trim($_POST['no_identitas'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');

    if ($no_identitas === '' || $nama === '') {
        set_flash('error', 'Nomor identitas dan nama lengkap wajib diisi.');
        header('Location: peserta.php');
        exit;
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Format alamat email tidak valid.');
        header('Location: peserta.php');
        exit;
    }

    try {
        $cek = mysqli_prepare($conn, 'SELECT id FROM peserta WHERE no_identitas = ? AND id != ?');
        mysqli_stmt_bind_param($cek, 'si', $no_identitas, $id);
        mysqli_stmt_execute($cek);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($cek))) {
            set_flash('error', 'Nomor identitas (NIM/NIK) sudah terdaftar pada sistem.');
            header('Location: peserta.php');
            exit;
        }

        $email_val = $email !== '' ? $email : null;
        $telepon_val = $telepon !== '' ? $telepon : null;

        if ($aksi === 'tambah') {
            if (empty($_FILES['file_identitas']) || $_FILES['file_identitas']['error'] === UPLOAD_ERR_NO_FILE) {
                set_flash('error', 'Berkas kartu identitas wajib diunggah.');
                header('Location: peserta.php');
                exit;
            }

            $upload = proses_upload($_FILES['file_identitas'], $folder);
            if (!empty($upload['error'])) {
                set_flash('error', $upload['error']);
                header('Location: peserta.php');
                exit;
            }

            $stmt = mysqli_prepare($conn, 'INSERT INTO peserta (no_identitas, nama, email, telepon, file_identitas) VALUES (?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sssss', $no_identitas, $nama, $email_val, $telepon_val, $upload['nama_file']);
            mysqli_stmt_execute($stmt);
            set_flash('success', 'Data peserta berhasil ditambahkan.');
        } else {
            $lama_stmt = mysqli_prepare($conn, 'SELECT file_identitas FROM peserta WHERE id = ?');
            mysqli_stmt_bind_param($lama_stmt, 'i', $id);
            mysqli_stmt_execute($lama_stmt);
            $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($lama_stmt));

            if (!$lama) {
                set_flash('error', 'Data peserta tidak ditemukan.');
                header('Location: peserta.php');
                exit;
            }

            $nama_file = $lama['file_identitas'];
            if (!empty($_FILES['file_identitas']) && $_FILES['file_identitas']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = proses_upload($_FILES['file_identitas'], $folder);
                if (!empty($upload['error'])) {
                    set_flash('error', $upload['error']);
                    header('Location: peserta.php?edit=' . $id . '#formPeserta');
                    exit;
                }
                $nama_file = $upload['nama_file'];
                if (
                    !empty($lama['file_identitas']) &&
                    strpos($lama['file_identitas'], 'contoh_ktm_') !== 0 &&
                    is_file($folder . $lama['file_identitas'])
                ) {
                    unlink($folder . $lama['file_identitas']);
                }
            }

            $stmt = mysqli_prepare($conn, 'UPDATE peserta SET no_identitas = ?, nama = ?, email = ?, telepon = ?, file_identitas = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'sssssi', $no_identitas, $nama, $email_val, $telepon_val, $nama_file, $id);
            mysqli_stmt_execute($stmt);
            set_flash('success', 'Data peserta berhasil diperbarui.');
        }
    } catch (mysqli_sql_exception $e) {
        set_flash('error', 'Gagal menyimpan data peserta.');
    }

    header('Location: peserta.php');
    exit;
}

if ($aksi === 'hapus') {
    $id = (int) ($_POST['id'] ?? 0);

    try {
        $cek = mysqli_prepare($conn, 'SELECT COUNT(*) FROM pendaftaran WHERE peserta_id = ?');
        mysqli_stmt_bind_param($cek, 'i', $id);
        mysqli_stmt_execute($cek);
        $jumlah_terkait = (int) (mysqli_fetch_row(mysqli_stmt_get_result($cek))[0] ?? 0);
        if ($jumlah_terkait > 0) {
            set_flash('error', 'Data peserta tidak dapat dihapus karena sudah tercatat pada transaksi pendaftaran.');
            header('Location: peserta.php');
            exit;
        }

        $lama_stmt = mysqli_prepare($conn, 'SELECT file_identitas FROM peserta WHERE id = ?');
        mysqli_stmt_bind_param($lama_stmt, 'i', $id);
        mysqli_stmt_execute($lama_stmt);
        $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($lama_stmt));

        $stmt = mysqli_prepare($conn, 'DELETE FROM peserta WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);

        if (
            $lama &&
            !empty($lama['file_identitas']) &&
            strpos($lama['file_identitas'], 'contoh_ktm_') !== 0 &&
            is_file($folder . $lama['file_identitas'])
        ) {
            unlink($folder . $lama['file_identitas']);
        }

        set_flash('success', 'Data peserta berhasil dihapus.');
    } catch (mysqli_sql_exception $e) {
        set_flash('error', 'Data peserta tidak dapat dihapus karena masih tercatat pada transaksi pendaftaran.');
    }

    header('Location: peserta.php');
    exit;
}

header('Location: peserta.php');
exit;
