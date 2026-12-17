<?php

require_once '../includes/auth.php';
require_once '../includes/pdf_helper.php';

// Hanya peserta yang boleh membuka halaman ini
require_roles(['siswa']);

$user_id = (int) $_SESSION['user_id'];

// Mengambil biodata peserta
$stmt = $conn->prepare("
    SELECT *
    FROM biodata_siswa
    WHERE user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$biodata = $stmt->get_result()->fetch_assoc() ?: [];
$siapCetak = !empty($biodata) && biodata_lengkap($biodata);

// Fungsi untuk mengamankan output HTML
$v = fn(string $k) => htmlspecialchars(
    $biodata[$k] ?? ''
);

// Menentukan URL foto
$fotoUrl = !empty($biodata['pas_foto'])
    ? '../uploads/foto/' . rawurlencode($biodata['pas_foto'])
    : null;

// Daftar pesan error
$pesanError = [

    'data_tidak_valid' =>
        'Data belum lengkap atau formatnya tidak valid. Periksa kembali isian Anda.',

    'hp_tidak_valid' =>
        'Nomor HP tidak valid.',

    'foto_wajib' =>
        'Pas foto wajib diunggah.',

    'foto_besar' =>
        'Ukuran foto terlalu besar. Maksimal 2 MB.',

    'foto_format' =>
        'Format foto tidak didukung. Gunakan JPG atau PNG.',

    'foto_gagal' =>
        'Foto gagal diunggah. Coba lagi.',

    'gagal_simpan' =>
        'Biodata gagal disimpan. Coba lagi beberapa saat.',

    'biodata_belum_lengkap' =>
        'Lengkapi seluruh biodata dan unggah pas foto terlebih dahulu sebelum mengunduh bukti pendaftaran.'

];

// Mengambil pesan berdasarkan parameter URL
$error = $pesanError[$_GET['error'] ?? ''] ?? null;

$sukses = ($_GET['status'] ?? '') === 'tersimpan';

// Menentukan warna badge status verifikasi
$badgeClass = [

    'Menunggu' => 'badge-wait',

    'Terverifikasi' => 'badge-ok',

    'Ditolak' => 'badge-no'

][$biodata['status_verifikasi'] ?? ''] ?? 'badge-wait';

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Biodata Siswa | PPDB Online SMA Negeri 1 Kudus
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 24px;
            color: #1f2937;
        }

        .container {
            max-width: 720px;
            margin: 0 auto;
            background: #fff;
            padding: 32px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }

        .topbar h2 {
            margin: 0;
            font-size: 1.25rem;
        }

        .btn-logout {
            text-decoration: none;
            color: #dc2626;
            font-weight: 600;
            font-size: 0.9rem;
            white-space: nowrap;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-wait {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-ok {
            background: #dcfce7;
            color: #166534;
        }

        .badge-no {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-download {
            display: inline-block;
            background: #15803d;
            color: #fff;
            text-decoration: none;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .btn-download:hover {
            background: #166534;
        }

        .download-hint {
            font-size: 0.82rem;
            color: #64748b;
        }

        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 0.9rem;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.95rem;
            font-family: inherit;
        }

        input:focus,
        select:focus,
        textarea:focus {
            outline: 2px solid #93c5fd;
            border-color: #2563eb;
        }

        input[readonly] {
            background: #f3f4f6;
            color: #6b7280;
        }

        .hint {
            display: block;
            margin-top: 4px;
            font-size: 0.8rem;
            color: #6b7280;
            font-weight: 400;
        }

        .foto-box {
            display: flex;
            gap: 20px;
            align-items: flex-start;
            padding: 16px;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
        }

        .foto-preview {
            width: 120px;
            height: 160px;
            flex-shrink: 0;
            border-radius: 8px;
            background: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6b7280;
            font-size: 0.8rem;
            text-align: center;
            overflow: hidden;
        }

        .foto-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .foto-input {
            flex: 1;
            min-width: 0;
        }

        .foto-input input[type=file] {
            padding: 8px;
            background: #fff;
        }

        #foto-error {
            color: #b91c1c;
            font-size: 0.85rem;
            margin-top: 6px;
            display: none;
        }

        button[type="submit"] {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 8px;
        }

        button[type="submit"]:hover {
            background: #1d4ed8;
        }

        @media (max-width: 520px) {

            body {
                padding: 12px;
            }

            .container {
                padding: 20px;
            }

            .foto-box {
                flex-direction: column;
                align-items: center;
            }

            .foto-input {
                width: 100%;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <div class="topbar">

        <h2>
            Halo, <?= htmlspecialchars($_SESSION['nama']) ?>
        </h2>

        <a
            href="../proses/logout.php"
            class="btn-logout"
        >
            Logout
        </a>

    </div>

    <?php if ($sukses): ?>

        <div class="alert alert-success">
            Biodata berhasil disimpan.
        </div>

    <?php elseif ($error): ?>

        <div class="alert alert-error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <?php if (!empty($biodata)): ?>

        <div class="status-row">

            <div class="status-badge <?= $badgeClass ?>">

                Status Verifikasi:
                <?= $v('status_verifikasi') ?>

            </div>

            <?php if ($siapCetak): ?>

                <a
                    href="cetak_bukti.php"
                    class="btn-download"
                >
                    Download Bukti Pendaftaran (PDF)
                </a>

            <?php else: ?>

                <span class="download-hint">
                    Simpan biodata lengkap &amp; pas foto untuk mengunduh bukti PDF.
                </span>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <form
        action="../proses/simpan_biodata.php"
        method="POST"
        enctype="multipart/form-data"
    >

        <!-- Upload pas foto -->
        <div class="form-group">

            <label for="pas_foto">

                Pas Foto

                <?= $fotoUrl
                    ? ''
                    : '<span style="color:#dc2626">*</span>' ?>

            </label>

            <div class="foto-box">

                <div
                    class="foto-preview"
                    id="foto-preview"
                >

                    <?php if ($fotoUrl): ?>

                        <img
                            src="<?= $fotoUrl ?>"
                            alt="Pas foto <?= htmlspecialchars($_SESSION['nama']) ?>"
                        >

                    <?php else: ?>

                        Belum ada foto

                    <?php endif; ?>

                </div>

                <div class="foto-input">

                    <input
                        type="file"
                        id="pas_foto"
                        name="pas_foto"
                        accept="image/jpeg,image/png"
                        <?= $fotoUrl ? '' : 'required' ?>
                    >

                    <span class="hint">

                        Format JPG atau PNG, maksimal 2 MB.
                        Disarankan foto berlatar polos dengan rasio 3x4.

                        <?= $fotoUrl
                            ? ' Kosongkan jika tidak ingin mengganti foto.'
                            : '' ?>

                    </span>

                    <div id="foto-error"></div>

                </div>

            </div>

        </div>

        <!-- NISN -->
        <div class="form-group">

            <label for="nisn">
                NISN
            </label>

            <input
                type="text"
                id="nisn"
                value="<?= $v('nisn') ?>"
                readonly
            >

            <span class="hint">
                NISN diambil dari data registrasi dan tidak dapat diubah.
            </span>

        </div>

        <!-- Tempat lahir -->
        <div class="form-group">

            <label for="tempat_lahir">
                Tempat Lahir
            </label>

            <input
                type="text"
                id="tempat_lahir"
                name="tempat_lahir"
                value="<?= $v('tempat_lahir') ?>"
                required
            >

        </div>

        <!-- Tanggal lahir -->
        <div class="form-group">

            <label for="tanggal_lahir">
                Tanggal Lahir
            </label>

            <input
                type="date"
                id="tanggal_lahir"
                name="tanggal_lahir"
                value="<?= $v('tanggal_lahir') ?>"
                max="<?= date('Y-m-d') ?>"
                required
            >

        </div>

        <!-- Jenis kelamin -->
        <div class="form-group">

            <label for="jenis_kelamin">
                Jenis Kelamin
            </label>

            <select
                id="jenis_kelamin"
                name="jenis_kelamin"
                required
            >

                <option value="">
                    -- Pilih Jenis Kelamin --
                </option>

                <?php foreach (
                    ['Laki-laki', 'Perempuan'] as $jk
                ): ?>

                    <option
                        value="<?= $jk ?>"
                        <?= ($biodata['jenis_kelamin'] ?? '') === $jk
                            ? 'selected'
                            : '' ?>
                    >
                        <?= $jk ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <!-- Asal sekolah -->
        <div class="form-group">

            <label for="asal_sekolah">
                Asal Sekolah
            </label>

            <input
                type="text"
                id="asal_sekolah"
                name="asal_sekolah"
                value="<?= $v('asal_sekolah') ?>"
                required
            >

        </div>

        <!-- Alamat -->
        <div class="form-group">

            <label for="alamat">
                Alamat Lengkap
            </label>

            <textarea
                id="alamat"
                name="alamat"
                rows="3"
                required
            ><?= $v('alamat') ?></textarea>

        </div>

        <!-- Nomor HP -->
        <div class="form-group">

            <label for="no_hp">
                Nomor HP / WhatsApp
            </label>

            <input
                type="tel"
                id="no_hp"
                name="no_hp"
                value="<?= $v('no_hp') ?>"
                pattern="[0-9+() \-]{9,18}"
                required
            >

        </div>

        <!-- Jalur pendaftaran -->
        <div class="form-group">

            <label for="jalur_pendaftaran">
                Jalur Pendaftaran
            </label>

            <select
                id="jalur_pendaftaran"
                name="jalur_pendaftaran"
                required
            >

                <option value="">
                    -- Pilih Jalur --
                </option>

                <?php foreach (
                    ['Zonasi', 'Prestasi', 'Afirmasi', 'Pindah Tugas'] as $j
                ): ?>

                    <option
                        value="<?= $j ?>"
                        <?= ($biodata['jalur_pendaftaran'] ?? '') === $j
                            ? 'selected'
                            : '' ?>
                    >
                        <?= $j ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <button type="submit">
            Simpan Biodata
        </button>

    </form>

</div>

<script>

    // Preview foto dan validasi awal di browser.
    // Server tetap melakukan validasi ulang.

    const input = document.getElementById('pas_foto');

    const preview = document.getElementById('foto-preview');

    const errBox = document.getElementById('foto-error');

    const MAKS = 2 * 1024 * 1024;

    input.addEventListener('change', () => {

        const file = input.files[0];

        errBox.style.display = 'none';

        if (!file) return;

        let pesan = '';

        if (
            !['image/jpeg', 'image/png'].includes(file.type)
        ) {

            pesan = 'Format harus JPG atau PNG.';

        } else if (file.size > MAKS) {

            pesan = 'Ukuran foto melebihi 2 MB.';

        }

        if (pesan) {

            errBox.textContent = pesan;

            errBox.style.display = 'block';

            input.value = '';

            return;

        }

        const img = document.createElement('img');

        img.alt = 'Preview pas foto';

        img.src = URL.createObjectURL(file);

        preview.replaceChildren(img);

    });

</script>

</body>
</html>