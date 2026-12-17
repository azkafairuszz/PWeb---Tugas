<?php

require_once '../includes/auth.php';

$admin = require_roles(['admin']);

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // Membuat akun baru
    if ($action === 'create') {

        $name  = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $role  = $_POST['role'] ?? '';
        $nisn  = trim($_POST['nisn'] ?? '');

        if (
            $name &&
            filter_var($email, FILTER_VALIDATE_EMAIL) &&
            strlen($pass) >= 8 &&
            in_array($role, ['admin', 'petugas', 'siswa'], true) &&
            ($role !== 'siswa' || preg_match('/^[0-9]{10}$/', $nisn))
        ) {

            try {

                $conn->begin_transaction();

                $hash = password_hash($pass, PASSWORD_DEFAULT);

                // Membuat akun pengguna
                $st = $conn->prepare("
                    INSERT INTO users
                    (nama_lengkap, email, password, role)
                    VALUES (?, ?, ?, ?)
                ");

                $st->bind_param(
                    "ssss",
                    $name,
                    $email,
                    $hash,
                    $role
                );

                $st->execute();

                $uid = $conn->insert_id;

                // Jika role siswa, buat biodata awal
                if ($role === 'siswa') {

                    $b = $conn->prepare("
                        INSERT INTO biodata_siswa
                        (user_id, nisn)
                        VALUES (?, ?)
                    ");

                    $b->bind_param("is", $uid, $nisn);
                    $b->execute();

                }

                $conn->commit();

                log_activity(
                    "Admin menambahkan akun: " . $email
                );

                $msg = 'Akun berhasil dibuat.';

            } catch (Throwable $e) {

                $conn->rollback();

                $msg = 'Gagal membuat akun. Pastikan email/NISN belum digunakan dan data valid.';

            }

        } else {

            $msg = 'Periksa kembali input. Password minimal 8 karakter dan NISN peserta wajib 10 digit.';

        }

    }

    // Mengubah status akun
    elseif ($action === 'toggle') {

        $id = (int) ($_POST['id'] ?? 0);

        if ($id !== (int) $admin['id']) {

            $st = $conn->prepare("
                UPDATE users
                SET is_active = 1 - is_active
                WHERE id = ?
            ");

            $st->bind_param("i", $id);
            $st->execute();

            log_activity(
                "Admin mengubah status akun ID " . $id
            );

            $msg = 'Status akun diperbarui.';

        } else {

            $msg = 'Admin tidak dapat menonaktifkan akunnya sendiri.';

        }

    }

    // Menghapus akun
    elseif ($action === 'delete') {

        $id = (int) ($_POST['id'] ?? 0);

        if ($id !== (int) $admin['id']) {

            $st = $conn->prepare("
                DELETE FROM users
                WHERE id = ?
            ");

            $st->bind_param("i", $id);
            $st->execute();

            log_activity(
                "Admin menghapus akun ID " . $id
            );

            $msg = 'Akun dihapus.';

        } else {

            $msg = 'Admin tidak dapat menghapus akunnya sendiri.';

        }

    }

}

// Mengambil seluruh akun pengguna
$users = $conn->query("
    SELECT id, nama_lengkap, email, role, is_active, created_at
    FROM users
    ORDER BY created_at DESC
");

?>

<!doctype html>
<html lang="id">

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Manajemen Pengguna</title>

    <link rel="stylesheet" href="../styles.css">

    <style>
        .wrap {
            max-width: 1150px;
            margin: 30px auto;
            padding: 24px;
            background: white;
            border-radius: 14px;
            overflow: auto;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 14px;
        }

        th,
        td {
            padding: 11px;
            border-bottom: 1px solid #e3ebf5;
            text-align: left;
        }

        input,
        select {
            padding: 9px;
            border: 1px solid #ccd8e8;
            border-radius: 7px;
        }

        button {
            padding: 8px 11px;
            border: 0;
            border-radius: 7px;
            background: #0759bd;
            color: #fff;
            cursor: pointer;
        }

        .form {
            display: flex;
            gap: 9px;
            flex-wrap: wrap;
            margin: 15px 0 25px;
        }

        .msg {
            background: #eaf5ff;
            padding: 10px;
            border-radius: 8px;
        }
    </style>

</head>

<body>

<header class="site-header">

    <div class="nav-wrap">

        <b>Manajemen Pengguna</b>

        <a href="dashboard.php">
            Dashboard
        </a>

    </div>

</header>

<main class="wrap">

    <h1>Manajemen Pengguna</h1>

    <?php if ($msg): ?>

        <p class="msg">
            <?= htmlspecialchars($msg) ?>
        </p>

    <?php endif; ?>

    <h2>Tambah akun</h2>

    <form method="post" class="form">

        <input type="hidden" name="action" value="create">

        <input
            name="nama"
            placeholder="Nama lengkap"
            required
        >

        <input
            name="email"
            type="email"
            placeholder="Email"
            required
        >

        <input
            name="password"
            type="password"
            placeholder="Password (min. 8)"
            minlength="8"
            required
        >

        <select name="role">

            <option value="petugas">Petugas</option>
            <option value="admin">Admin</option>
            <option value="siswa">Peserta</option>

        </select>

        <input
            name="nisn"
            placeholder="NISN (wajib jika peserta)"
            pattern="[0-9]{10}"
            maxlength="10"
        >

        <button type="submit">
            Tambah akun
        </button>

    </form>

    <h2>Daftar akun</h2>

    <table>

        <thead>

            <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>

        </thead>

        <tbody>

            <?php while ($u = $users->fetch_assoc()): ?>

                <tr>

                    <td><?= $u['id'] ?></td>

                    <td>
                        <?= htmlspecialchars($u['nama_lengkap']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($u['email']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($u['role']) ?>
                    </td>

                    <td>
                        <?= $u['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                    </td>

                    <td>

                        <?php if ($u['id'] != $admin['id']): ?>

                            <form method="post" style="display:inline">

                                <input
                                    type="hidden"
                                    name="action"
                                    value="toggle"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= $u['id'] ?>"
                                >

                                <button type="submit">
                                    <?= $u['is_active']
                                        ? 'Nonaktifkan'
                                        : 'Aktifkan' ?>
                                </button>

                            </form>

                            <form
                                method="post"
                                style="display:inline"
                                onsubmit="return confirm('Hapus akun ini?')"
                            >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="delete"
                                >

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= $u['id'] ?>"
                                >

                                <button type="submit">
                                    Hapus
                                </button>

                            </form>

                        <?php else: ?>

                            Akun aktif saat ini

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endwhile; ?>

        </tbody>

    </table>

</main>

</body>
</html>