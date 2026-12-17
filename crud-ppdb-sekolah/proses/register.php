<?php

require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../register.html");
    exit;
}

// Mengambil data dari form
$nama    = trim($_POST['fullname'] ?? '');
$email   = trim($_POST['email'] ?? '');
$phone   = trim($_POST['phone'] ?? '');
$nisn    = trim($_POST['nisn'] ?? '');
$pass    = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

// Validasi data
if (
    $nama === '' ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !preg_match('/^[0-9]{10}$/', $nisn) ||
    !preg_match('/^[0-9+() -]{9,18}$/', $phone) ||
    strlen($pass) < 8
) {
    header("Location: ../register.html?error=gagal");
    exit;
}

// Memeriksa kesesuaian password
if ($pass !== $confirm) {
    header("Location: ../register.html?error=password_beda");
    exit;
}

// Memeriksa email yang sudah terdaftar
$cekEmail = $conn->prepare("
    SELECT id FROM users WHERE email = ?
");

$cekEmail->bind_param("s", $email);
$cekEmail->execute();
$cekEmail->store_result();

// Memeriksa NISN yang sudah terdaftar
$cekNisn = $conn->prepare("
    SELECT id FROM biodata_siswa WHERE nisn = ?
");

$cekNisn->bind_param("s", $nisn);
$cekNisn->execute();
$cekNisn->store_result();

// Jika email atau NISN sudah digunakan
if (
    $cekEmail->num_rows > 0 ||
    $cekNisn->num_rows > 0
) {
    header("Location: ../register.html?error=terdaftar");
    exit;
}

// Mengamankan password
$hashedPass = password_hash($pass, PASSWORD_DEFAULT);

// Menyimpan akun dan biodata dalam satu transaksi
$conn->begin_transaction();

try {

    // Membuat akun pengguna dengan role siswa
    $stmtUser = $conn->prepare("
        INSERT INTO users
        (nama_lengkap, email, password, role)
        VALUES (?, ?, ?, 'siswa')
    ");

    $stmtUser->bind_param(
        "sss",
        $nama,
        $email,
        $hashedPass
    );

    $stmtUser->execute();

    $userId = $conn->insert_id;

    // Membuat data awal biodata siswa
    $stmtBio = $conn->prepare("
        INSERT INTO biodata_siswa
        (user_id, nisn, no_hp)
        VALUES (?, ?, ?)
    ");

    $stmtBio->bind_param(
        "iss",
        $userId,
        $nisn,
        $phone
    );

    $stmtBio->execute();

    // Menyimpan seluruh perubahan
    $conn->commit();

    header("Location: ../login.html?status=register_sukses");

} catch (mysqli_sql_exception $e) {

    // Membatalkan transaksi jika terjadi error
    $conn->rollback();

    $kode = ($e->getCode() === 1062)
        ? 'terdaftar'
        : 'gagal';

    header("Location: ../register.html?error=" . $kode);
}

exit;