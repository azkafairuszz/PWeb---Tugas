<?php

require_once '../includes/auth.php';

// Memastikan request berasal dari form POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.html");
    exit;
}

$email = trim($_POST['email'] ?? '');
$pass = $_POST['password'] ?? '';

// Mengambil data pengguna berdasarkan email
$stmt = $conn->prepare("
    SELECT id, nama_lengkap, password, role, is_active
    FROM users
    WHERE email = ?
");

$stmt->bind_param("s", $email);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

// Memeriksa email, password, dan status akun
if (
    !$user ||
    !password_verify($pass, $user['password']) ||
    (int) $user['is_active'] !== 1
) {
    header("Location: ../login.html?error=login_gagal");
    exit;
}

// Membuat session baru
session_regenerate_id(true);

$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['nama'] = $user['nama_lengkap'];
$_SESSION['role'] = $user['role'];

// Mencatat aktivitas login
log_activity('Login ke sistem');

// Mengarahkan pengguna sesuai role
header("Location: ../" . dashboard_url($user['role']));
exit;