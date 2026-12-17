<?php

require_once '../includes/auth.php';

$user = require_roles(['admin', 'petugas']);

// Menghitung seluruh peserta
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

    <title>Dashboard Petugas</title>

    <link rel="stylesheet" href="../styles.css">

    <style>
        .panel {
            max-width: 1000px;
            margin: 35px auto;
            padding: 28px;
            background: white;
            border-radius: 16px;
        }

        .cards {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .stat {
            padding: 20px;
            border: 1px solid #dce9f7;
            border-radius: 12px;
            min-width: 180px;
        }

        .stat b {
            display: block;
            font-size: 28px;
            color: #0759bd;
        }

        .btn {
            display: inline-block;
            margin: 20px 8px 0 0;
            padding: 11px 17px;
            border-radius: 8px;
            background: #0759bd;
            color: white;
            text-decoration: none;
        }

        .btn-pdf {
            background: #15803d;
        }
    </style>

</head>

<body>

<header class="site-header">

    <div class="nav-wrap">

        <b>PPDB · Dashboard Petugas</b>

        <a href="../proses/logout.php">
            Logout
        </a>

    </div>

</header>

<main class="panel">

    <h1>Dashboard Petugas PPDB</h1>

    <p>
        Selamat datang,
        <?= htmlspecialchars($user['nama_lengkap']) ?>.
    </p>

    <div class="cards">

        <div class="stat">
            Total Peserta
            <b><?= $total ?></b>
        </div>

        <div class="stat">
            Menunggu Verifikasi
            <b><?= $pending ?></b>
        </div>

    </div>

    <a class="btn" href="verifikasi.php">
        Periksa Data Peserta
    </a>

    <a class="btn btn-pdf" href="cetak_laporan.php">
        Download Laporan PDF
    </a>

    <a class="btn" href="../index.html">
        Halaman Utama
    </a>

</main>

</body>
</html>