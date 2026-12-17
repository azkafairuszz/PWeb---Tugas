<?php

const FOTO_MAKS_BYTE = 2 * 1024 * 1024; // 2 MB

const FOTO_DIR = __DIR__ . '/../uploads/foto/';

function simpanPasFoto(array $file, int $userId): string
{
    // Memeriksa ukuran file berdasarkan konfigurasi PHP
    if (
        $file['error'] === UPLOAD_ERR_INI_SIZE ||
        $file['error'] === UPLOAD_ERR_FORM_SIZE
    ) {
        throw new RuntimeException('foto_besar');
    }

    // Memeriksa error upload lainnya
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('foto_gagal');
    }

    // Memeriksa ukuran maksimal 2 MB
    if ($file['size'] > FOTO_MAKS_BYTE) {
        throw new RuntimeException('foto_besar');
    }

    // Memeriksa MIME type file sebenarnya
    $mime = (new finfo(FILEINFO_MIME_TYPE))
        ->file($file['tmp_name']);

    $ekstensi = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png'
    ][$mime] ?? null;

    if (
        $ekstensi === null ||
        @getimagesize($file['tmp_name']) === false
    ) {
        throw new RuntimeException('foto_format');
    }

    // Membuat folder jika belum tersedia
    if (
        !is_dir(FOTO_DIR) &&
        !mkdir(FOTO_DIR, 0755, true)
    ) {
        throw new RuntimeException('foto_gagal');
    }

    // Membuat nama file acak
    $namaBaru = 'foto_' .
        $userId . '_' .
        bin2hex(random_bytes(8)) .
        '.' . $ekstensi;

    // Memindahkan foto ke folder uploads
    if (
        !move_uploaded_file(
            $file['tmp_name'],
            FOTO_DIR . $namaBaru
        )
    ) {
        throw new RuntimeException('foto_gagal');
    }

    return $namaBaru;
}

// Menghapus foto lama
function hapusFileFoto(?string $nama): void
{
    if (
        $nama &&
        preg_match(
            '/^foto_[0-9]+_[a-f0-9]+\.(jpg|png)$/',
            $nama
        )
    ) {

        $path = FOTO_DIR . $nama;

        if (is_file($path)) {
            unlink($path);
        }

    }
}