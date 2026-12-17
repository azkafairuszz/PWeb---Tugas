<?php

require_once '../includes/auth.php';

$user = require_roles(['admin']);

$counts = [];

// Menghitung jumlah akun berdasarkan role
foreach (['admin', 'petugas', 'siswa'] as $r) {

    $st = $conn->prepare("
        SELECT COUNT(*) AS n
        FROM users
        WHERE role = ?
    ");

    $st->bind_param("s", $r);
    $st->execute();

    $counts[$r] = (int) $st->get_result()
        ->fetch_assoc()['n'];
}

// Menghitung total biodata peserta
$total = (int) $conn->query("
    SELECT COUNT(*) AS n
    FROM biodata_siswa
")->fetch_assoc()['n'];

// Menghitung peserta yang menunggu verifikasi
$pending = (int) $conn->query("
    SELECT COUNT(*) AS n
    FROM biodata_siswa
    WHERE status_verifikasi = 'Menunggu'
")->fetch_assoc()['n'];

?>

<!doctype html>
<html lang="id">

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Dashboard Admin</title>

    <link rel="stylesheet" href="../styles.css">

    <style>
        .panel {
            max-width: 1100px;
            margin: 35px auto;
            padding: 25px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 8px 24px #164d8010;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 15px;
        }

        .stat {
            padding: 20px;
            border: 1px solid #dce9f7;
            border-radius: 12px;
        }

        .stat b {
            display: block;
            font-size: 28px;
            color: #0759bd;
        }

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin: 24px 0;
        }

        .actions a,
        .btn {
            background: #0759bd;
            color: white;
            padding: 10px 16px;
            border-radius: 8px;
            display: inline-block;
            text-decoration: none;
        }

        .actions a.btn-pdf {
            background: #15803d;
        }

        .muted {
            color: #536887;
        }
    </style>

</head>

<body>

<header class="site-header">

    <div class="nav-wrap">

        <b>PPDB SMA Negeri 1 Kudus · Admin</b>

        <a href="../proses/logout.php">
            Logout
        </a>

    </div>

</header>

<main class="panel">

    <h1>Dashboard Admin</h1>

    <p>
        Selamat datang,
        <?= htmlspecialchars($user['nama_lengkap']) ?>.
    </p>

    <div class="cards">

        <div class="stat">
            Administrator
            <b><?= $counts['admin'] ?></b>
        </div>

        <div class="stat">
            Petugas
            <b><?= $counts['petugas'] ?></b>
        </div>

        <div class="stat">
            Peserta
            <b><?= $counts['siswa'] ?></b>
        </div>

        <div class="stat">
            Total Biodata
            <b><?= $total ?></b>
        </div>

        <div class="stat">
            Menunggu Verifikasi
            <b><?= $pending ?></b>
        </div>

    </div>

    <div class="actions">

        <a href="users.php">
            Manajemen Pengguna
        </a>

        <a href="../petugas/verifikasi.php">
            Data &amp; Verifikasi Peserta
        </a>

        <a class="btn-pdf" href="../petugas/cetak_laporan.php">
            Download Laporan PDF
        </a>

        <a href="logs.php">
            Log Aktivitas
        </a>

        <a href="../index.html">
            Halaman Utama
        </a>

    </div>

    <h2>Hak akses Admin</h2>

    <p class="muted">
        Admin dapat mengelola akun seluruh role,
        memantau data peserta, mengunduh laporan PDF pendaftar,
        dan melihat catatan aktivitas.
    </p>

</main>

</body>
</html>