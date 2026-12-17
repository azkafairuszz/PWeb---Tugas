<?php

/**
 * Memuat library FPDF secara aman saat endpoint PDF dipanggil.
 */
function muat_fpdf(): void
{
    $fpdfPath = __DIR__ . '/../fpdf/fpdf.php';

    if (!is_file($fpdfPath)) {
        http_response_code(500);
        echo '<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Library PDF Belum Terpasang</title>
</head>
<body style="font-family:sans-serif;padding:24px;max-width:640px;margin:auto;">
    <h1>Library FPDF Belum Ditemukan</h1>
    <p>File <code>crud-ppdb-sekolah/fpdf/fpdf.php</code> belum tersedia.</p>
    <p>Silakan unduh FPDF, ekstrak, lalu letakkan <code>fpdf.php</code> beserta folder <code>font/</code> di dalam folder <code>crud-ppdb-sekolah/fpdf/</code>.</p>
    <a href="../index.html">Kembali ke beranda</a>
</body>
</html>';
        exit;
    }

    require_once $fpdfPath;
}

/**
 * Mengonversi teks UTF-8 menjadi ISO-8859-1 agar kompatibel dengan font bawaan FPDF.
 */
function pdf_text(?string $text): string
{
    $clean = trim((string) ($text ?? ''));
    if ($clean === '') {
        return '-';
    }

    $clean = str_replace(["\r\n", "\r"], "\n", $clean);

    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $clean);
        if ($converted !== false) {
            return $converted;
        }
    }

    if (function_exists('mb_convert_encoding')) {
        return mb_convert_encoding($clean, 'ISO-8859-1', 'UTF-8');
    }

    return $clean;
}

/**
 * Membentuk nomor pendaftaran dari ID biodata dan tahun pendaftaran.
 */
function format_no_daftar(int $biodataId, ?string $createdAt): string
{
    $timestamp = $createdAt ? strtotime($createdAt) : false;
    $tahun = ($timestamp !== false) ? date('Y', $timestamp) : date('Y');

    return sprintf('PPDB-%s-%04d', $tahun, $biodataId);
}

/**
 * Memformat tanggal/waktu ke bahasa Indonesia tanpa strftime().
 */
function format_tanggal_id(?string $datetime, bool $sertakanWaktu = false): string
{
    if (!$datetime) {
        return '-';
    }

    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return '-';
    }

    $bulan = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $teks = date('d', $timestamp) . ' ' . $bulan[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);

    if ($sertakanWaktu) {
        $teks .= ' ' . date('H:i', $timestamp) . ' WIB';
    }

    return $teks;
}

/**
 * Memeriksa apakah seluruh kolom wajib biodata peserta sudah lengkap.
 */
function biodata_lengkap(array $biodata): bool
{
    $kolomWajib = [
        'nisn',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'asal_sekolah',
        'alamat',
        'no_hp',
        'jalur_pendaftaran',
        'pas_foto',
    ];

    foreach ($kolomWajib as $kolom) {
        if (trim((string) ($biodata[$kolom] ?? '')) === '') {
            return false;
        }
    }

    return true;
}

/**
 * Menyiapkan file gambar JPG/PNG agar aman dimuat FPDF (mengatasi PNG transparan/interlaced).
 */
function siapkan_gambar_pdf(string $path): ?array
{
    if (!is_file($path)) {
        return null;
    }

    $info = @getimagesize($path);
    if (!$info) {
        return null;
    }

    $mimeType = $info[2];
    if (!in_array($mimeType, [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        return null;
    }

    $srcW = (int) $info[0];
    $srcH = (int) $info[1];

    if ($srcW <= 0 || $srcH <= 0) {
        return null;
    }

    $gdSiap = extension_loaded('gd')
        && function_exists('imagecreatetruecolor')
        && function_exists('imagecolorallocate')
        && function_exists('imagefill')
        && function_exists('imagecopy')
        && function_exists('imagejpeg');

    if ($gdSiap) {
        $src = null;

        if ($mimeType === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
            $src = @imagecreatefromjpeg($path);
        } elseif ($mimeType === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
            $src = @imagecreatefrompng($path);
        }

        if ($src) {
            $canvas = imagecreatetruecolor($srcW, $srcH);
            $putih = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $putih);
            imagealphablending($canvas, true);
            imagecopy($canvas, $src, 0, 0, 0, 0, $srcW, $srcH);

            $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ppdb_foto_' . bin2hex(random_bytes(8)) . '.jpg';
            $berhasil = @imagejpeg($canvas, $tmpPath, 90);

            unset($canvas, $src);

            if ($berhasil && is_file($tmpPath)) {
                return [
                    'path'    => $tmpPath,
                    'type'    => 'JPG',
                    'width'   => $srcW,
                    'height'  => $srcH,
                    'is_temp' => true,
                ];
            }
        }
    }

    return [
        'path'    => $path,
        'type'    => $mimeType === IMAGETYPE_PNG ? 'PNG' : 'JPG',
        'width'   => $srcW,
        'height'  => $srcH,
        'is_temp' => false,
    ];
}

/**
 * Menghapus file gambar sementara setelah PDF selesai dirender.
 */
function bersihkan_gambar_temp(?array $img): void
{
    if ($img && !empty($img['is_temp']) && !empty($img['path']) && is_file($img['path'])) {
        @unlink($img['path']);
    }
}

/**
 * Menghitung ukuran gambar proporsional agar tidak gepeng di dalam kotak foto.
 */
function hitung_ukuran_pas_foto(int $srcW, int $srcH, float $boxW, float $boxH): array
{
    $ratioSrc = $srcW / $srcH;
    $ratioBox = $boxW / $boxH;

    if ($ratioSrc > $ratioBox) {
        $w = $boxW;
        $h = $boxW / $ratioSrc;
    } else {
        $h = $boxH;
        $w = $boxH * $ratioSrc;
    }

    return [
        'w'  => $w,
        'h'  => $h,
        'dx' => ($boxW - $w) / 2,
        'dy' => ($boxH - $h) / 2,
    ];
}