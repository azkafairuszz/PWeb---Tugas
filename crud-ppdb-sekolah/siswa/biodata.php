<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.html");
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM biodata_siswa WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$biodata = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biodata Siswa - PPDB</title>
    <link rel="stylesheet" href="../styles.css">
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f4f6f9; margin: 0; padding: 24px; color: #1f2937; }
        .container { max-width: 680px; margin: 0 auto; background: #fff; padding: 32px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); }
        .topbar { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e5e7eb; padding-bottom: 16px; margin-bottom: 24px; }
        .topbar h2 { margin: 0; font-size: 1.25rem; }
        .btn-logout { text-decoration: none; color: #dc2626; font-weight: 600; font-size: 0.9rem; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9rem; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .status-badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.8rem; font-weight: 600; background: #e0f2fe; color: #075985; margin-bottom: 20px; text-transform: uppercase; }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 0.9rem; }
        input, select, textarea { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.95rem; box-sizing: border-box; }
        button[type="submit"] { background: #2563eb; color: #fff; border: none; padding: 12px 20px; border-radius: 6px; font-size: 1rem; font-weight: 600; cursor: pointer; width: 100%; margin-top: 8px; }
        button[type="submit"]:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <div class="container">
        <div class="topbar">
            <h2>Halo, <?= htmlspecialchars($_SESSION['nama']) ?></h2>
            <a href="../proses/logout.php" class="btn-logout">Logout</a>
        </div>

        <?php if (isset($_GET['status']) && $_GET['status'] === 'tersimpan'): ?>
            <div class="alert alert-success">Biodata berhasil disimpan.</div>
        <?php elseif (isset($_GET['error'])): ?>
            <div class="alert alert-error">Gagal menyimpan biodata. Pastikan NISN belum dipakai akun lain.</div>
        <?php endif; ?>

        <?php if ($biodata): ?>
            <div class="status-badge">Status Verifikasi: <?= htmlspecialchars($biodata['status_verifikasi']) ?></div>
        <?php endif; ?>

        <form action="../proses/simpan_biodata.php" method="POST">
            <div class="form-group">
                <label for="nisn">NISN</label>
                <input type="text" id="nisn" name="nisn" value="<?= htmlspecialchars($biodata['nisn'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="tempat_lahir">Tempat Lahir</label>
                <input type="text" id="tempat_lahir" name="tempat_lahir" value="<?= htmlspecialchars($biodata['tempat_lahir'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="tanggal_lahir">Tanggal Lahir</label>
                <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?= htmlspecialchars($biodata['tanggal_lahir'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="jenis_kelamin">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin" required>
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    <option value="Laki-laki" <?= ($biodata['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="Perempuan" <?= ($biodata['jenis_kelamin'] ?? '') === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>

            <div class="form-group">
                <label for="asal_sekolah">Asal Sekolah</label>
                <input type="text" id="asal_sekolah" name="asal_sekolah" value="<?= htmlspecialchars($biodata['asal_sekolah'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="alamat">Alamat Lengkap</label>
                <textarea id="alamat" name="alamat" rows="3" required><?= htmlspecialchars($biodata['alamat'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="no_hp">Nomor HP / WhatsApp</label>
                <input type="text" id="no_hp" name="no_hp" value="<?= htmlspecialchars($biodata['no_hp'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="jalur_pendaftaran">Jalur Pendaftaran</label>
                <select id="jalur_pendaftaran" name="jalur_pendaftaran" required>
                    <option value="">-- Pilih Jalur --</option>
                    <option value="Zonasi" <?= ($biodata['jalur_pendaftaran'] ?? '') === 'Zonasi' ? 'selected' : '' ?>>Zonasi</option>
                    <option value="Prestasi" <?= ($biodata['jalur_pendaftaran'] ?? '') === 'Prestasi' ? 'selected' : '' ?>>Prestasi</option>
                    <option value="Afirmasi" <?= ($biodata['jalur_pendaftaran'] ?? '') === 'Afirmasi' ? 'selected' : '' ?>>Afirmasi</option>
                    <option value="Pindah Tugas" <?= ($biodata['jalur_pendaftaran'] ?? '') === 'Pindah Tugas' ? 'selected' : '' ?>>Pindah Tugas</option>
                </select>
            </div>

            <button type="submit">Simpan Biodata</button>
        </form>
    </div>
</body>
</html>