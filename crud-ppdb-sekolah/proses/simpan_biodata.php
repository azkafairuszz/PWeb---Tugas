<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.html");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id       = $_SESSION['user_id'];
    $nisn          = trim($_POST['nisn']);
    $tempat_lahir  = trim($_POST['tempat_lahir']);
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $asal_sekolah  = trim($_POST['asal_sekolah']);
    $alamat        = trim($_POST['alamat']);
    $no_hp         = trim($_POST['no_hp']);
    $jalur         = $_POST['jalur_pendaftaran'];

    try {
        $cek = $conn->prepare("SELECT id FROM biodata_siswa WHERE user_id = ?");
        $cek->bind_param("i", $user_id);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE biodata_siswa SET nisn=?, tempat_lahir=?, tanggal_lahir=?, jenis_kelamin=?, asal_sekolah=?, alamat=?, no_hp=?, jalur_pendaftaran=? WHERE user_id=?");
            $stmt->bind_param("ssssssssi", $nisn, $tempat_lahir, $tanggal_lahir, $jenis_kelamin, $asal_sekolah, $alamat, $no_hp, $jalur, $user_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO biodata_siswa (user_id, nisn, tempat_lahir, tanggal_lahir, jenis_kelamin, asal_sekolah, alamat, no_hp, jalur_pendaftaran) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssss", $user_id, $nisn, $tempat_lahir, $tanggal_lahir, $jenis_kelamin, $asal_sekolah, $alamat, $no_hp, $jalur);
        }

        $stmt->execute();
        header("Location: ../siswa/biodata.php?status=tersimpan");
    } catch (Exception $e) {
        header("Location: ../siswa/biodata.php?error=gagal_simpan");
    }
    exit;
}
?>