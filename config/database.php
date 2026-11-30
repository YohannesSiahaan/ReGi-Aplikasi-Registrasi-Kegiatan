<?php
$host = '127.0.0.1';
$dbname = 'db_regi';
$username = 'root';
$password = '';
$ports = [3307, 3306];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = null;
$last_error = null;

foreach ($ports as $port) {
    try {
        $conn = mysqli_connect($host, $username, $password, $dbname, $port);
        mysqli_set_charset($conn, 'utf8mb4');
        break;
    } catch (mysqli_sql_exception $e) {
        $conn = null;
        $last_error = $e;
    }
}

if (!$conn) {
    die('Koneksi database gagal: ' . htmlspecialchars($last_error->getMessage(), ENT_QUOTES, 'UTF-8'));
}
