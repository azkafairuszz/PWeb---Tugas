<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/koneksi.php';

// Mengambil data pengguna yang sedang login
function current_user(): ?array {
    global $conn;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $id = (int) $_SESSION['user_id'];

    $stmt = $conn->prepare("
        SELECT id, nama_lengkap, email, role, is_active
        FROM users
        WHERE id = ?
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();

    // Logout otomatis jika akun tidak ditemukan atau dinonaktifkan
    if (!$user || (int) $user['is_active'] !== 1) {
        session_unset();
        session_destroy();

        return null;
    }

    $_SESSION['role'] = $user['role'];
    $_SESSION['nama'] = $user['nama_lengkap'];

    return $user;
}

// Memastikan pengguna sudah login
function require_login(): array {
    $user = current_user();

    if (!$user) {
        header("Location: ../login.html?error=login_gagal");
        exit;
    }

    return $user;
}

// Memastikan pengguna memiliki role yang sesuai
function require_roles(array $roles): array {
    $user = require_login();

    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);

        echo '
            <!doctype html>
            <html lang="id">
            <head>
                <meta charset="UTF-8">
                <title>Akses Ditolak</title>
            </head>
            <body>
                <h1>403 - Akses Ditolak</h1>
                <p>Anda tidak memiliki izin membuka halaman ini.</p>
                <a href="../index.html">Kembali ke beranda</a>
            </body>
            </html>
        ';

        exit;
    }

    return $user;
}

// Menentukan halaman dashboard berdasarkan role
function dashboard_url(string $role): string {
    return match ($role) {
        'admin'   => 'admin/dashboard.php',
        'petugas' => 'petugas/dashboard.php',
        default   => 'siswa/biodata.php'
    };
}

// Mencatat aktivitas pengguna
function log_activity(string $activity): void {
    global $conn;

    $id = isset($_SESSION['user_id'])
        ? (int) $_SESSION['user_id']
        : null;

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;

    $stmt = $conn->prepare("
        INSERT INTO activity_logs
        (user_id, aktivitas, ip_address)
        VALUES (?, ?, ?)
    ");

    $stmt->bind_param("iss", $id, $activity, $ip);
    $stmt->execute();
}