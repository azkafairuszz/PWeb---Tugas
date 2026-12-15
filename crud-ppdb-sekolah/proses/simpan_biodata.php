<?php
session_start();
require_once '../config/koneksi.php';
require_once '../config/upload_foto.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.html");
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../siswa/biodata.php");
    exit;
}

function kembali(string $kunci, string $nilai): void
{
    header("Location: ../siswa/biodata.php?" . $kunci . "=" . urlencode($nilai));
    exit;
}

$user_id       = (int) $_SESSION['user_id'];
$tempat_lahir  = trim($_POST['tempat_lahir'] ?? '');
$tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
$jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
$asal_sekolah  = trim($_POST['asal_sekolah'] ?? '');
$alamat        = trim($_POST['alamat'] ?? '');
$no_hp         = trim($_POST['no_hp'] ?? '');
$jalur         = $_POST['jalur_pendaftaran'] ?? '';

// Validasi sisi server (validasi HTML bisa dilewati)
$tgl = DateTime::createFromFormat('Y-m-d', $tanggal_lahir);
if ($tempat_lahir === '' || $asal_sekolah === '' || $alamat === ''
    || !$tgl || $tgl->format('Y-m-d') !== $tanggal_lahir
    || !in_array($jenis_kelamin, ['Laki-laki', 'Perempuan'], true)
    || !in_array($jalur, ['Zonasi', 'Prestasi', 'Afirmasi', 'Pindah Tugas'], true)) {
    kembali('error', 'data_tidak_valid');
}
if (!preg_match('/^[0-9+() -]{9,18}$/', $no_hp)) {
    kembali('error', 'hp_tidak_valid');
}

// Ambil data lama untuk tahu foto lama
$stmt = $conn->prepare("SELECT pas_foto FROM biodata_siswa WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$lama = $stmt->get_result()->fetch_assoc();
if (!$lama) {
    kembali('error', 'gagal_simpan'); // baris biodata dibuat saat registrasi
}
$fotoLama = $lama['pas_foto'];

// Foto wajib di pengiriman pertama, opsional setelahnya
$fotoBaru = null;
$adaFile  = isset($_FILES['pas_foto']) && $_FILES['pas_foto']['error'] !== UPLOAD_ERR_NO_FILE;

if ($adaFile) {
    try {
        $fotoBaru = simpanPasFoto($_FILES['pas_foto'], $user_id);
    } catch (RuntimeException $e) {
        kembali('error', $e->getMessage());
    }
} elseif (!$fotoLama) {
    kembali('error', 'foto_wajib');
}

// Simpan ke database
try {
    if ($fotoBaru !== null) {
        $stmt = $conn->prepare("UPDATE biodata_siswa SET tempat_lahir=?, tanggal_lahir=?, jenis_kelamin=?, asal_sekolah=?, alamat=?, no_hp=?, jalur_pendaftaran=?, pas_foto=? WHERE user_id=?");
        $stmt->bind_param("ssssssssi", $tempat_lahir, $tanggal_lahir, $jenis_kelamin, $asal_sekolah, $alamat, $no_hp, $jalur, $fotoBaru, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE biodata_siswa SET tempat_lahir=?, tanggal_lahir=?, jenis_kelamin=?, asal_sekolah=?, alamat=?, no_hp=?, jalur_pendaftaran=? WHERE user_id=?");
        $stmt->bind_param("sssssssi", $tempat_lahir, $tanggal_lahir, $jenis_kelamin, $asal_sekolah, $alamat, $no_hp, $jalur, $user_id);
    }
    $stmt->execute();
} catch (mysqli_sql_exception $e) {
    hapusFileFoto($fotoBaru);
    kembali('error', 'gagal_simpan');
}

if ($fotoBaru !== null) {
    hapusFileFoto($fotoLama);
}
kembali('status', 'tersimpan');