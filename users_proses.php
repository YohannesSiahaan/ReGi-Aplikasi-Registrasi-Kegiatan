<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_role('ADMIN');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php');
    exit;
}

verify_csrf();
$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'tambah' || $aksi === 'ubah') {
    $id = (int) ($_POST['id'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role_id = (int) ($_POST['role_id'] ?? 0);
    $aktif = (int) ($_POST['aktif'] ?? 1) === 1 ? 1 : 0;

    if ($nama === '' || $username === '' || $role_id < 1) {
        set_flash('error', 'Nama, username, dan role wajib diisi.');
        header('Location: users.php');
        exit;
    }

    try {
        $cek = mysqli_prepare($conn, 'SELECT id FROM users WHERE username = ? AND id != ?');
        mysqli_stmt_bind_param($cek, 'si', $username, $id);
        mysqli_stmt_execute($cek);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($cek))) {
            set_flash('error', 'Username sudah digunakan oleh pengguna lain.');
            header('Location: users.php');
            exit;
        }

        if ($aksi === 'tambah') {
            if ($password === '') {
                set_flash('error', 'Password wajib diisi untuk pengguna baru.');
                header('Location: users.php');
                exit;
            }
            $hash = hash('sha256', $password);
            $stmt = mysqli_prepare($conn, 'INSERT INTO users (role_id, nama, username, password_hash, aktif) VALUES (?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'isssi', $role_id, $nama, $username, $hash, $aktif);
            mysqli_stmt_execute($stmt);
            set_flash('success', 'Pengguna baru berhasil ditambahkan.');
        } else {
            if ($id === (int) current_user()['id'] && $aktif === 0) {
                set_flash('error', 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.');
                header('Location: users.php');
                exit;
            }

            if ($password !== '') {
                $hash = hash('sha256', $password);
                $stmt = mysqli_prepare($conn, 'UPDATE users SET role_id = ?, nama = ?, username = ?, password_hash = ?, aktif = ? WHERE id = ?');
                mysqli_stmt_bind_param($stmt, 'isssii', $role_id, $nama, $username, $hash, $aktif, $id);
                mysqli_stmt_execute($stmt);
            } else {
                $stmt = mysqli_prepare($conn, 'UPDATE users SET role_id = ?, nama = ?, username = ?, aktif = ? WHERE id = ?');
                mysqli_stmt_bind_param($stmt, 'issii', $role_id, $nama, $username, $aktif, $id);
                mysqli_stmt_execute($stmt);
            }

            if ($id === (int) current_user()['id']) {
                $_SESSION['user']['nama'] = $nama;
                $_SESSION['user']['username'] = $username;
            }

            set_flash('success', 'Data pengguna berhasil diperbarui.');
        }
    } catch (mysqli_sql_exception $e) {
        set_flash('error', 'Gagal menyimpan data pengguna.');
    }

    header('Location: users.php');
    exit;
}

if ($aksi === 'hapus') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id === (int) current_user()['id']) {
        set_flash('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        header('Location: users.php');
        exit;
    }

    try {
        $cek = mysqli_prepare($conn, 'SELECT COUNT(*) FROM pendaftaran WHERE user_id = ?');
        mysqli_stmt_bind_param($cek, 'i', $id);
        mysqli_stmt_execute($cek);
        $jumlah_terkait = (int) (mysqli_fetch_row(mysqli_stmt_get_result($cek))[0] ?? 0);
        if ($jumlah_terkait > 0) {
            set_flash('error', 'Pengguna tidak dapat dihapus karena memiliki riwayat pencatatan pendaftaran.');
            header('Location: users.php');
            exit;
        }

        $stmt = mysqli_prepare($conn, 'DELETE FROM users WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        set_flash('success', 'Data pengguna berhasil dihapus.');
    } catch (mysqli_sql_exception $e) {
        set_flash('error', 'Pengguna tidak dapat dihapus karena masih memiliki riwayat transaksi.');
    }

    header('Location: users.php');
    exit;
}

header('Location: users.php');
exit;
