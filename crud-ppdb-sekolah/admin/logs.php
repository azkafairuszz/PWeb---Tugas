<?php

require_once '../includes/auth.php';

require_roles(['admin']);

// Mengambil maksimal 200 aktivitas terbaru
$res = $conn->query("
    SELECT
        l.*,
        u.nama_lengkap,
        u.email
    FROM activity_logs l
    LEFT JOIN users u ON u.id = l.user_id
    ORDER BY l.created_at DESC
    LIMIT 200
");

?>

<!doctype html>
<html lang="id">

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Log Aktivitas</title>

    <link rel="stylesheet" href="../styles.css">

    <style>
        .wrap {
            max-width: 1100px;
            margin: 30px auto;
            background: #fff;
            padding: 24px;
            border-radius: 14px;
            overflow: auto;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        td,
        th {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
    </style>

</head>

<body>

<header class="site-header">

    <div class="nav-wrap">

        <b>Log Aktivitas</b>

        <a href="dashboard.php">
            Dashboard
        </a>

    </div>

</header>

<main class="wrap">

    <h1>Log Aktivitas (200 terbaru)</h1>

    <table>

        <tr>
            <th>Waktu</th>
            <th>Pengguna</th>
            <th>Aktivitas</th>
            <th>IP</th>
        </tr>

        <?php while ($r = $res->fetch_assoc()): ?>

            <tr>

                <td>
                    <?= htmlspecialchars($r['created_at']) ?>
                </td>

                <td>

                    <?= htmlspecialchars(
                        $r['nama_lengkap'] ?? 'Akun dihapus'
                    ) ?>

                    <br>

                    <?= htmlspecialchars($r['email'] ?? '') ?>

                </td>

                <td>
                    <?= htmlspecialchars($r['aktivitas']) ?>
                </td>

                <td>
                    <?= htmlspecialchars($r['ip_address'] ?? '-') ?>
                </td>

            </tr>

        <?php endwhile; ?>

    </table>

</main>

</body>
</html>