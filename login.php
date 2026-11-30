<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT u.id, u.nama, u.username, u.password_hash, u.aktif, r.nama AS role
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE u.username = ?
             LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        $hash_input = hash('sha256', $password);

        if ($user && (int) $user['aktif'] === 1 && hash_equals(strtolower($user['password_hash']), $hash_input)) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'nama' => $user['nama'],
                'username' => $user['username'],
                'role' => $user['role'],
            ];
            header('Location: index.php');
            exit;
        } elseif ($user && (int) $user['aktif'] !== 1) {
            $error = 'Akun Anda sedang dinonaktifkan. Hubungi Administrator.';
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login &mdash; ReGi Registrasi Kegiatan</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body class="login-page">
    <header class="login-topbar">
        <span class="login-brand">ReGi</span>
    </header>

    <main class="login-main">
    <div class="login-card">
        <h1 class="login-title">ReGi &mdash; Registrasi Kegiatan</h1>
        <br>
        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="Masukkan username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" required>
            </div>
            <br>
            <button type="submit" class="btn btn-dark btn-block">Masuk</button>
        </form>
    </div>
    </main>
</body>
</html>
