<?php

mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_ppdb";

try {

    $conn = new mysqli(
        $host,
        $user,
        $pass,
        $db
    );

    $conn->set_charset("utf8mb4");

} catch (mysqli_sql_exception $e) {

    http_response_code(500);

    die(
        "Koneksi database gagal. Pastikan MySQL di XAMPP menyala " .
        "dan database 'db_ppdb' sudah di-import."
    );

}