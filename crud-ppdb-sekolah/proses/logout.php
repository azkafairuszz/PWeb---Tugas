<?php

require_once '../includes/auth.php';

// Mencatat aktivitas logout
if (!empty($_SESSION['user_id'])) {
    log_activity('Logout dari sistem');
}

// Menghapus session
session_unset();
session_destroy();

// Kembali ke halaman login
header("Location: ../login.html");
exit;