<?php

session_start();

require_once '../config/koneksi.php';
require_once '../config/upload_foto.php';

// Memastikan pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.html");
    exit;
}

// Memastikan form dikirim menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../siswa/biodata.php");
    exit;
}

// Fungsi untuk kembali ke halaman biodata
function kembali(string $kunci, string $nilai): void
{
    header(
        "Location: ../siswa/biodata.php?" .
        $kunci . "=" . urlencode($nilai)
    );

    exit;
}

// Mengambil data dari form
$user_id       = (int) $_SESSION['user_id'];
$tempat_lahir  = trim($_POST['tempat_lahir'] ?? '');
$tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
$jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
$asal_sekolah  = trim($_POST['asal_sekolah'] ?? '');
$alamat        = trim($_POST['alamat'] ?? '');
$no_hp         = trim($_POST['no_hp'] ?? '');
$jalur         = $_POST['jalur_pendaftaran'] ?? '';

// Validasi data
$tgl = DateTime::createFromFormat('Y-m-d', $tanggal_lahir);

if (
    $tempat_lahir === '' ||
    $asal_sekolah === '' ||
    $alamat === '' ||
    !$tgl ||
    $tgl->format('Y-m-d') !== $tanggal_lahir ||
    !in_array(
        $jenis_kelamin,
        ['Laki-laki', 'Perempuan'],
        true
    ) ||
    !in_array(
        $jalur,
        ['Zonasi', 'Prestasi', 'Afirmasi', 'Pindah Tugas'],
        true
    )
) {
    kembali('error', 'data_tidak_valid');
}

// Validasi nomor HP
if (!preg_match('/^[0-9+() -]{9,18}$/', $no_hp)) {
    kembali('error', 'hp_tidak_valid');
}

// Mengambil foto lama dari database
$stmt = $conn->prepare("
    SELECT pas_foto
    FROM biodata_siswa
    WHERE user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$lama = $stmt->get_result()->fetch_assoc();

if (!$lama) {
    kembali('error', 'gagal_simpan');
}

$fotoLama = $lama['pas_foto'];

// Foto wajib diunggah saat pertama kali mengisi biodata
$fotoBaru = null;

$adaFile = isset($_FILES['pas_foto']) &&
    $_FILES['pas_foto']['error'] !== UPLOAD_ERR_NO_FILE;

if ($adaFile) {

    try {

        $fotoBaru = simpanPasFoto(
            $_FILES['pas_foto'],
            $user_id
        );

    } catch (RuntimeException $e) {

        kembali('error', $e->getMessage());

    }

} elseif (!$fotoLama) {

    kembali('error', 'foto_wajib');

}

// Menyimpan biodata ke database
try {

    if ($fotoBaru !== null) {

        // Update termasuk foto baru
        $stmt = $conn->prepare("
            UPDATE biodata_siswa
            SET
                tempat_lahir = ?,
                tanggal_lahir = ?,
                jenis_kelamin = ?,
                asal_sekolah = ?,
                alamat = ?,
                no_hp = ?,
                jalur_pendaftaran = ?,
                pas_foto = ?
            WHERE user_id = ?
        ");

        $stmt->bind_param(
            "ssssssssi",
            $tempat_lahir,
            $tanggal_lahir,
            $jenis_kelamin,
            $asal_sekolah,
            $alamat,
            $no_hp,
            $jalur,
            $fotoBaru,
            $user_id
        );

    } else {

        // Update tanpa mengganti foto
        $stmt = $conn->prepare("
            UPDATE biodata_siswa
            SET
                tempat_lahir = ?,
                tanggal_lahir = ?,
                jenis_kelamin = ?,
                asal_sekolah = ?,
                alamat = ?,
                no_hp = ?,
                jalur_pendaftaran = ?
            WHERE user_id = ?
        ");

        $stmt->bind_param(
            "sssssssi",
            $tempat_lahir,
            $tanggal_lahir,
            $jenis_kelamin,
            $asal_sekolah,
            $alamat,
            $no_hp,
            $jalur,
            $user_id
        );

    }

    $stmt->execute();

} catch (mysqli_sql_exception $e) {

    // Hapus foto baru jika penyimpanan database gagal
    hapusFileFoto($fotoBaru);

    kembali('error', 'gagal_simpan');

}

// Hapus foto lama setelah foto baru berhasil disimpan
if ($fotoBaru !== null) {
    hapusFileFoto($fotoLama);
}

// Kembali dengan pesan berhasil
kembali('status', 'tersimpan');