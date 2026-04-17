<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'silapor_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset('utf8mb4');

if ($conn->connect_error) {
    die('Koneksi database gagal: ' . $conn->connect_error);
}

session_start();

function isLoggedIn() {
    return isset($_SESSION['id_user']);
}

function getRole() {
    return $_SESSION['role'] ?? null;
}

function requireLogin($role = null) {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit;
    }
    if ($role && getRole() !== $role) {
        header('Location: /login.php');
        exit;
    }
}

function generateKodeLaporan($conn) {
    $year = date('Y');
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM laporan WHERE YEAR(tanggal_lapor) = ?");
    $stmt->bind_param('i', $year);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $num = str_pad($result['total'] + 1, 4, '0', STR_PAD_LEFT);
    return "SLP-{$year}-{$num}";
}
