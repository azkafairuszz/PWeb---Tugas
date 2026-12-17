<?php

require_once '../includes/auth.php';

$user = require_roles(['admin', 'petugas']);

$msg = '';

// Memproses perubahan status verifikasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');

    if (
        in_array(
            $status,
            ['Menunggu', 'Terverifikasi', 'Ditolak'],
            true
        )
    ) {

        $st = $conn->prepare("
            UPDATE biodata_siswa
            SET status_verifikasi = ?,
                catatan_petugas = ?
            WHERE id = ?
        ");

        $st->bind_param(
            "ssi",
            $status,
            $catatan,
            $id
        );

        $st->execute();

        log_activity(
            "Memperbarui verifikasi biodata ID " .
            $id . " menjadi " . $status
        );

        $msg = 'Status verifikasi berhasil diperbarui.';

    }

}

// Mengambil data pendaftar
$sql = "
    SELECT
        b.*,
        u.nama_lengkap,
        u.email
    FROM biodata_siswa b
    JOIN users u ON u.id = b.user_id
    ORDER BY b.created_at DESC
";

$res = $conn->query($sql);

?>

<!doctype html>
<html lang="id">

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Verifikasi Peserta</title>

    <link rel="stylesheet" href="../styles.css">

    <style>
        .wrap {
            max-width: 1200px;
            margin: 30px auto;
            padding: 22px;
            background: white;
            border-radius: 14px;
            overflow: auto;
        }

        .export-bar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            padding: 12px 14px;
            margin: 14px 0 18px;
            background: #f8fafc;
            border: 1px solid #dbe6f3;
            border-radius: 10px;
        }

        .export-bar select {
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #fff;
            max-width: none;
        }

        .btn-pdf {
            background: #15803d;
            color: white;
            border: 0;
            border-radius: 6px;
            padding: 9px 14px;
            font-weight: 600;
            cursor: pointer;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 13px;
        }

        td,
        th {
            padding: 10px;
            border-bottom: 1px solid #e1eaf5;
            text-align: left;
            vertical-align: top;
        }

        input,
        select {
            padding: 8px;
            max-width: 170px;
        }

        button {
            padding: 8px 12px;
            background: #0759bd;
            color: white;
            border: 0;
            border-radius: 6px;
            cursor: pointer;
        }

        .msg {
            padding: 10px;
            background: #eaf5ff;
            border-radius: 7px;
        }

        .small {
            color: #64748b;
        }
    </style>

</head>

<body>

<header class="site-header">

    <div class="nav-wrap">

        <b>Verifikasi Peserta PPDB</b>

        <a href="<?= $user['role'] === 'admin'
            ? '../admin/dashboard.php'
            : 'dashboard.php' ?>">
            Dashboard
        </a>

    </div>

</header>

<main class="wrap">

    <h1>Data Pendaftar</h1>

    <?php if ($msg): ?>

        <p class="msg">
            <?= htmlspecialchars($msg) ?>
        </p>

    <?php endif; ?>

    <form method="get" action="cetak_laporan.php" class="export-bar">

        <strong>Export Laporan PDF:</strong>

        <select name="status" aria-label="Filter status verifikasi">
            <option value="">Semua Status</option>
            <option value="Menunggu">Menunggu</option>
            <option value="Terverifikasi">Terverifikasi</option>
            <option value="Ditolak">Ditolak</option>
        </select>

        <select name="jalur" aria-label="Filter jalur pendaftaran">
            <option value="">Semua Jalur</option>
            <option value="Zonasi">Zonasi</option>
            <option value="Prestasi">Prestasi</option>
            <option value="Afirmasi">Afirmasi</option>
            <option value="Pindah Tugas">Pindah Tugas</option>
        </select>

        <button type="submit" class="btn-pdf">
            Download Laporan PDF
        </button>

    </form>

    <table>

        <thead>

            <tr>
                <th>Peserta</th>
                <th>Identitas</th>
                <th>Jalur</th>
                <th>Foto</th>
                <th>Status &amp; Catatan</th>
                <th>Simpan</th>
            </tr>

        </thead>

        <tbody>

            <?php while ($b = $res->fetch_assoc()): ?>

                <tr>

                    <td>

                        <b>
                            <?= htmlspecialchars($b['nama_lengkap']) ?>
                        </b>

                        <br>

                        <?= htmlspecialchars($b['email']) ?>

                        <br>

                        <span class="small">
                            NISN:
                            <?= htmlspecialchars($b['nisn']) ?>
                        </span>

                    </td>

                    <td>

                        <?= htmlspecialchars($b['tempat_lahir'] ?? '-') ?>,
                        <?= htmlspecialchars($b['tanggal_lahir'] ?? '-') ?>

                        <br>

                        <?= htmlspecialchars($b['jenis_kelamin'] ?? '-') ?>

                        <br>

                        <?= htmlspecialchars($b['asal_sekolah'] ?? '-') ?>

                        <br>

                        <?= htmlspecialchars($b['alamat'] ?? '-') ?>

                        <br>

                        <?= htmlspecialchars($b['no_hp'] ?? '-') ?>

                    </td>

                    <td>
                        <?= htmlspecialchars($b['jalur_pendaftaran'] ?? '-') ?>
                    </td>

                    <td>

                        <?php if ($b['pas_foto']): ?>

                            <a
                                target="_blank"
                                href="../uploads/foto/<?= rawurlencode($b['pas_foto']) ?>"
                            >
                                Lihat foto
                            </a>

                        <?php else: ?>

                            Belum ada

                        <?php endif; ?>

                    </td>

                    <td>

                        <form method="post">

                            <input
                                type="hidden"
                                name="id"
                                value="<?= $b['id'] ?>"
                            >

                            <select name="status">

                                <?php foreach (
                                    ['Menunggu', 'Terverifikasi', 'Ditolak']
                                    as $s
                                ): ?>

                                    <option
                                        <?= $b['status_verifikasi'] === $s
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= $s ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <br>

                            <textarea
                                name="catatan"
                                placeholder="Catatan petugas"
                                rows="2"
                            ><?= htmlspecialchars(
                                $b['catatan_petugas'] ?? ''
                            ) ?></textarea>

                    </td>

                    <td>

                            <button type="submit">
                                Simpan
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endwhile; ?>

        </tbody>

    </table>

</main>

</body>
</html>