<?php
require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = trim($_POST['fullname']);
    $email   = trim($_POST['email']);
    $phone   = trim($_POST['phone']);
    $nisn    = trim($_POST['nisn']);
    $pass    = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if ($pass !== $confirm) {
        header("Location: ../register.html?error=password_beda");
        exit;
    }

    $cekEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $cekEmail->bind_param("s", $email);
    $cekEmail->execute();
    $cekEmail->store_result();

    $cekNisn = $conn->prepare("SELECT id FROM biodata_siswa WHERE nisn = ?");
    $cekNisn->bind_param("s", $nisn);
    $cekNisn->execute();
    $cekNisn->store_result();

    if ($cekEmail->num_rows > 0 || $cekNisn->num_rows > 0) {
        header("Location: ../register.html?error=terdaftar");
        exit;
    }

    $hashedPass = password_hash($pass, PASSWORD_DEFAULT);
    $conn->begin_transaction();

    try {
        $stmtUser = $conn->prepare("INSERT INTO users (nama_lengkap, email, password) VALUES (?, ?, ?)");
        $stmtUser->bind_param("sss", $nama, $email, $hashedPass);
        $stmtUser->execute();

        $userId = $conn->insert_id;

        $stmtBio = $conn->prepare("INSERT INTO biodata_siswa (user_id, nisn, no_hp) VALUES (?, ?, ?)");
        $stmtBio->bind_param("iss", $userId, $nisn, $phone);
        $stmtBio->execute();

        $conn->commit();
        header("Location: ../login.html?status=register_sukses");
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: ../register.html?error=gagal");
    }
    exit;
}
?>