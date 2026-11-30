<?php
require_once __DIR__ . '/functions.php';

function current_user()
{
    if (empty($_SESSION['user'])) {
        return null;
    }
    return $_SESSION['user'];
}

function has_role($roles)
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    $allowed = is_array($roles) ? $roles : [$roles];
    return in_array($user['role'], $allowed, true);
}

function require_login()
{
    if (!current_user()) {
        header('Location: login.php');
        exit;
    }
}

function require_role($roles)
{
    require_login();
    if (!has_role($roles)) {
        set_flash('error', 'Akses ditolak. Peran Anda tidak memiliki izin untuk halaman atau aksi tersebut.');
        header('Location: index.php');
        exit;
    }
}
