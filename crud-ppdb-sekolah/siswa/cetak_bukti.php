<?php

date_default_timezone_set('Asia/Jakarta');

require_once '../includes/auth.php';
require_once '../config/upload_foto.php';
require_once '../includes/pdf_helper.php';

// Hanya peserta yang boleh mengakses dan identitas selalu diambil dari session login
$user = require_roles(['siswa']);
$userId = (int) $user['id'];

$stmt = $conn->prepare("
    SELECT
        u.nama_lengkap,
        u.email,
        b.id,
        b.nisn,
        b.tempat_lahir,
        b.tanggal_lahir,
        b.jenis_kelamin,
        b.asal_sekolah,
        b.alamat,
        b.no_hp,
        b.jalur_pendaftaran,
        b.pas_foto,
        b.status_verifikasi,
        b.catatan_petugas,
        b.created_at,
        b.updated_at
    FROM biodata_siswa b
    INNER JOIN users u ON u.id = b.user_id
    WHERE b.user_id = ?
    LIMIT 1
");

$stmt->bind_param('i', $userId);
$stmt->execute();

$data = $stmt->get_result()->fetch_assoc();

if (!$data || !biodata_lengkap($data)) {
    header('Location: biodata.php?error=biodata_belum_lengkap');
    exit;
}

muat_fpdf();
log_activity('Mengunduh bukti pendaftaran PDF');

class BuktiPDF extends FPDF
{
    public string $dicetakPada = '';

    public function Footer(): void
    {
        $this->SetY(-13);
        $this->SetDrawColor(203, 213, 225);
        $this->Line(15, $this->GetY() - 1, 195, $this->GetY() - 1);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(120, 6, pdf_text('Dicetak dari sistem PPDB Online SMA Negeri 1 Kudus | ' . $this->dicetakPada), 0, 0, 'L');
        $this->Cell(0, 6, pdf_text('Dokumen Sah Peserta'), 0, 0, 'R');
    }

    public function drawField(string $label, string $value, float $x = 15, float $labelW = 40, float $valueW = 96): void
    {
        $y = $this->GetY();
        $lineH = 5.2;

        $this->SetXY($x, $y + 1.2);
        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(51, 65, 85);
        $this->Cell($labelW, $lineH, pdf_text($label), 0, 0, 'L');

        $this->SetFont('Arial', '', 9);
        $this->Cell(4, $lineH, ':', 0, 0, 'C');

        $this->SetXY($x + $labelW + 4, $y + 1.2);
        $this->SetTextColor(15, 23, 42);
        $this->MultiCell($valueW, $lineH, $value, 0, 'L');

        $yAkhir = max($y + 7.2, $this->GetY() + 1.2);

        $this->SetDrawColor(226, 232, 240);
        $this->Line($x, $yAkhir, $x + $labelW + 4 + $valueW, $yAkhir);

        $this->SetXY($x, $yAkhir);
    }
}

$waktuCetak = format_tanggal_id(date('Y-m-d H:i:s'), true);
$noDaftar = format_no_daftar((int) $data['id'], $data['created_at'] ?? null);
$tglDaftar = format_tanggal_id($data['created_at'] ?? null, true);
$status = $data['status_verifikasi'] ?? 'Menunggu';

$warnaStatus = match ($status) {
    'Terverifikasi' => [220, 252, 231, 22, 101, 52],
    'Ditolak'       => [254, 226, 226, 153, 27, 27],
    default         => [254, 243, 199, 146, 64, 14],
};

$gambar = null;
$namaFoto = (string) ($data['pas_foto'] ?? '');
if (preg_match('/^foto_[0-9]+_[a-f0-9]+\.(jpg|png)$/', $namaFoto)) {
    $gambar = siapkan_gambar_pdf(FOTO_DIR . $namaFoto);
}

try {
    $pdf = new BuktiPDF('P', 'mm', 'A4');
    $pdf->dicetakPada = $waktuCetak;
    $pdf->SetTitle(pdf_text('Bukti Pendaftaran ' . $noDaftar));
    $pdf->SetMargins(15, 14, 15);
    $pdf->SetAutoPageBreak(true, 18);
    $pdf->AddPage();

    // Kop Sekolah
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->SetTextColor(15, 23, 42);
    $pdf->Cell(0, 5.5, pdf_text('PANITIA PENERIMAAN PESERTA DIDIK BARU (PPDB)'), 0, 1, 'C');

    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetTextColor(7, 89, 189);
    $pdf->Cell(0, 7.5, pdf_text('SMA NEGERI 1 KUDUS'), 0, 1, 'C');

    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->Cell(0, 4.5, pdf_text('Sistem Informasi PPDB Online · Dokumen Resmi Peserta'), 0, 1, 'C');

    $pdf->Ln(3);
    $yGaris = $pdf->GetY();
    $pdf->SetDrawColor(7, 89, 189);
    $pdf->SetLineWidth(0.8);
    $pdf->Line(15, $yGaris, 195, $yGaris);
    $pdf->SetLineWidth(0.25);
    $pdf->Line(15, $yGaris + 1.3, 195, $yGaris + 1.3);
    $pdf->Ln(7);

    // Judul Dokumen
    $pdf->SetFont('Arial', 'B', 13);
    $pdf->SetTextColor(15, 23, 42);
    $pdf->Cell(0, 6.5, pdf_text('BUKTI PENDAFTARAN PESERTA'), 0, 1, 'C');
    $pdf->Ln(4);

    // Kotak Ringkasan Nomor Pendaftaran, Tanggal, dan Status
    $yBox = $pdf->GetY();
    $pdf->SetFillColor(241, 245, 249);
    $pdf->SetDrawColor(203, 213, 225);
    $pdf->Rect(15, $yBox, 180, 17, 'DF');

    $pdf->SetXY(19, $yBox + 2.5);
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->Cell(58, 4.5, pdf_text('Nomor Pendaftaran'), 0, 0, 'L');
    $pdf->Cell(66, 4.5, pdf_text('Tanggal Pendaftaran'), 0, 0, 'L');
    $pdf->Cell(48, 4.5, pdf_text('Status Verifikasi'), 0, 1, 'C');

    $pdf->SetX(19);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->SetTextColor(7, 89, 189);
    $pdf->Cell(58, 7, pdf_text($noDaftar), 0, 0, 'L');

    $pdf->SetFont('Arial', 'B', 9.5);
    $pdf->SetTextColor(15, 23, 42);
    $pdf->Cell(66, 7, pdf_text($tglDaftar), 0, 0, 'L');

    // Badge Status
    $pdf->SetFillColor($warnaStatus[0], $warnaStatus[1], $warnaStatus[2]);
    $pdf->SetTextColor($warnaStatus[3], $warnaStatus[4], $warnaStatus[5]);
    $pdf->SetDrawColor($warnaStatus[3], $warnaStatus[4], $warnaStatus[5]);
    $pdf->SetXY(145, $yBox + 7.2);
    $pdf->SetFont('Arial', 'B', 8.5);
    $pdf->Cell(45, 6.8, pdf_text(strtoupper($status)), 1, 1, 'C', true);

    // Bagian Identitas Peserta + Pas Foto
    $yKonten = $yBox + 24;
    $pdf->SetXY(15, $yKonten);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(7, 89, 189);
    $pdf->Cell(140, 6, pdf_text('IDENTITAS CALON PESERTA DIDIK'), 0, 1, 'L');
    $pdf->SetDrawColor(7, 89, 189);
    $pdf->SetLineWidth(0.4);
    $pdf->Line(15, $pdf->GetY(), 155, $pdf->GetY());
    $pdf->SetLineWidth(0.2);
    $pdf->Ln(1.5);

    $ttl = trim((string) ($data['tempat_lahir'] ?? '')) . ', ' . format_tanggal_id($data['tanggal_lahir'] ?? null);

    $pdf->drawField('Nama Lengkap', pdf_text($data['nama_lengkap'] ?? '-'));
    $pdf->drawField('NISN', pdf_text($data['nisn'] ?? '-'));
    $pdf->drawField('Email Akun', pdf_text($data['email'] ?? '-'));
    $pdf->drawField('Nomor HP / WA', pdf_text($data['no_hp'] ?? '-'));
    $pdf->drawField('Tempat, Tgl. Lahir', pdf_text($ttl));
    $pdf->drawField('Jenis Kelamin', pdf_text($data['jenis_kelamin'] ?? '-'));
    $pdf->drawField('Asal Sekolah', pdf_text($data['asal_sekolah'] ?? '-'));
    $pdf->drawField('Alamat Lengkap', pdf_text($data['alamat'] ?? '-'));
    $pdf->drawField('Jalur Pendaftaran', pdf_text($data['jalur_pendaftaran'] ?? '-'));

    $yAkhirTabel = $pdf->GetY();

    // Bingkai Pas Foto 3x4 di sebelah kanan
    $boxX = 162;
    $boxY = $yKonten + 1;
    $boxW = 33;
    $boxH = 44;

    $pdf->SetFillColor(248, 250, 252);
    $pdf->SetDrawColor(148, 163, 184);
    $pdf->Rect($boxX, $boxY, $boxW, $boxH, 'DF');

    $fotoTampil = false;
    if ($gambar) {
        $dim = hitung_ukuran_pas_foto($gambar['width'], $gambar['height'], $boxW - 2, $boxH - 2);
        try {
            $pdf->Image(
                $gambar['path'],
                $boxX + 1 + $dim['dx'],
                $boxY + 1 + $dim['dy'],
                $dim['w'],
                $dim['h'],
                $gambar['type']
            );
            $fotoTampil = true;
        } catch (Throwable $e) {
            $fotoTampil = false;
        }
    }

    if (!$fotoTampil) {
        $pdf->SetXY($boxX + 2, $boxY + 16);
        $pdf->SetFont('Arial', 'I', 7.5);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->MultiCell($boxW - 4, 4, pdf_text('Pas foto tidak dapat dimuat'), 0, 'C');
    }

    $pdf->SetXY($boxX, $boxY + $boxH + 2);
    $pdf->SetFont('Arial', '', 7.5);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->Cell($boxW, 4, pdf_text('Pas Foto Peserta 3x4'), 0, 1, 'C');

    // Catatan Petugas
    $yCatatan = max($yAkhirTabel, $boxY + $boxH + 8) + 6;
    $pdf->SetXY(15, $yCatatan);
    $pdf->SetFont('Arial', 'B', 9.5);
    $pdf->SetTextColor(7, 89, 189);
    $pdf->Cell(180, 6, pdf_text('CATATAN VERIFIKASI PETUGAS'), 0, 1, 'L');

    $catatan = trim((string) ($data['catatan_petugas'] ?? ''));
    $teksCatatan = $catatan !== ''
        ? pdf_text($catatan)
        : pdf_text('Belum ada catatan dari petugas verifikasi.');

    $pdf->SetFillColor(248, 250, 252);
    $pdf->SetDrawColor(203, 213, 225);
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(30, 41, 59);
    $pdf->MultiCell(180, 6, $teksCatatan, 1, 'L', true);

    // Keterangan untuk peserta
    $pdf->Ln(6);
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetTextColor(15, 23, 42);
    $pdf->Cell(0, 5, pdf_text('Keterangan:'), 0, 1, 'L');

    $pdf->SetFont('Arial', '', 8.5);
    $pdf->SetTextColor(51, 65, 85);
    $pdf->MultiCell(
        180,
        4.6,
        pdf_text(
            "1. Simpan bukti pendaftaran ini dengan baik dan tunjukkan saat proses verifikasi berkas atau daftar ulang di sekolah.\n" .
            "2. Apabila status verifikasi berubah atau terdapat catatan perbaikan dari petugas, silakan perbarui data melalui akun PPDB Anda."
        ),
        0,
        'L'
    );

    // Tanda tangan
    $pdf->Ln(10);
    $yTtd = $pdf->GetY();
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(15, 23, 42);

    $pdf->SetXY(15, $yTtd);
    $pdf->Cell(80, 5, pdf_text('Calon Peserta Didik,'), 0, 0, 'C');
    $pdf->SetXY(115, $yTtd);
    $pdf->Cell(80, 5, pdf_text('Kudus, ' . format_tanggal_id(date('Y-m-d'))), 0, 1, 'C');

    $pdf->SetX(115);
    $pdf->Cell(80, 5, pdf_text('Panitia PPDB SMA Negeri 1 Kudus'), 0, 1, 'C');

    $pdf->Ln(16);
    $yNama = $pdf->GetY();
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetXY(15, $yNama);
    $pdf->Cell(80, 5, pdf_text($data['nama_lengkap'] ?? '-'), 0, 0, 'C');

    $pdf->SetXY(115, $yNama);
    $pdf->Cell(80, 5, pdf_text('( ........................................ )'), 0, 1, 'C');

    $pdf->SetFont('Arial', '', 8);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->SetXY(15, $yNama + 4.8);
    $pdf->Cell(80, 4, pdf_text('NISN: ' . ($data['nisn'] ?? '-')), 0, 0, 'C');

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $namaFile = 'bukti_pendaftaran_' . $noDaftar . '.pdf';
    $pdf->Output('D', $namaFile);
} finally {
    bersihkan_gambar_temp($gambar);
}

exit;