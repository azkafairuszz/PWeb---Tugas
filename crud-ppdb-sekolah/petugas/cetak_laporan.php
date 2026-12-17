<?php

date_default_timezone_set('Asia/Jakarta');

require_once '../includes/auth.php';
require_once '../includes/pdf_helper.php';

$user = require_roles(['admin', 'petugas']);
muat_fpdf();

$statusValid = ['Menunggu', 'Terverifikasi', 'Ditolak'];
$jalurValid = ['Zonasi', 'Prestasi', 'Afirmasi', 'Pindah Tugas'];

$statusFilter = trim($_GET['status'] ?? '');
$jalurFilter = trim($_GET['jalur'] ?? '');

if (!in_array($statusFilter, $statusValid, true)) {
    $statusFilter = '';
}

if (!in_array($jalurFilter, $jalurValid, true)) {
    $jalurFilter = '';
}

$where = ["u.role = 'siswa'"];
$types = '';
$params = [];

if ($statusFilter !== '') {
    $where[] = 'b.status_verifikasi = ?';
    $types .= 's';
    $params[] = $statusFilter;
}

if ($jalurFilter !== '') {
    $where[] = 'b.jalur_pendaftaran = ?';
    $types .= 's';
    $params[] = $jalurFilter;
}

$sql = "
    SELECT
        b.id,
        u.nama_lengkap,
        b.nisn,
        b.jenis_kelamin,
        b.asal_sekolah,
        b.jalur_pendaftaran,
        b.no_hp,
        b.status_verifikasi,
        b.catatan_petugas,
        b.created_at
    FROM biodata_siswa b
    INNER JOIN users u ON u.id = b.user_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY b.created_at DESC, b.id DESC
";

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();

$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$ringkasan = [
    'total'         => count($rows),
    'Menunggu'      => 0,
    'Terverifikasi' => 0,
    'Ditolak'       => 0,
];

foreach ($rows as $r) {
    $st = $r['status_verifikasi'] ?? '';
    if (isset($ringkasan[$st])) {
        $ringkasan[$st]++;
    }
}

$labelFilter = [];
if ($statusFilter !== '') {
    $labelFilter[] = 'status ' . $statusFilter;
}
if ($jalurFilter !== '') {
    $labelFilter[] = 'jalur ' . $jalurFilter;
}
$ketLog = $labelFilter ? ' (' . implode(', ', $labelFilter) . ')' : ' (semua data)';
log_activity('Mengunduh laporan PDF pendaftar PPDB' . $ketLog);

class LaporanPDF extends FPDF
{
    public string $dicetakPada = '';
    public array $widths = [8, 28, 22, 40, 10, 42, 24, 26, 21, 23, 33];
    public array $headers = [
        'No',
        'No. Daftar',
        'NISN',
        'Nama Lengkap',
        'L/P',
        'Asal Sekolah',
        'Jalur',
        'No. HP',
        'Tgl. Daftar',
        'Status',
        'Catatan Petugas',
    ];
    public array $aligns = ['C', 'C', 'C', 'L', 'C', 'L', 'C', 'L', 'C', 'C', 'L'];

    public function Header(): void
    {
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(15, 23, 42);
        $this->Cell(0, 5.5, pdf_text('PANITIA PENERIMAAN PESERTA DIDIK BARU (PPDB)'), 0, 1, 'C');

        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(7, 89, 189);
        $this->Cell(0, 7, pdf_text('SMA NEGERI 1 KUDUS'), 0, 1, 'C');

        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(71, 85, 105);
        $this->Cell(0, 4.5, pdf_text('Laporan Data Pendaftar PPDB Online'), 0, 1, 'C');

        $this->Ln(2);
        $y = $this->GetY();
        $this->SetDrawColor(7, 89, 189);
        $this->SetLineWidth(0.7);
        $this->Line(10, $y, 287, $y);
        $this->SetLineWidth(0.2);
        $this->Line(10, $y + 1.2, 287, $y + 1.2);
        $this->Ln(4.5);
    }

    public function Footer(): void
    {
        $this->SetY(-12);
        $this->SetDrawColor(203, 213, 225);
        $this->Line(10, $this->GetY() - 1, 287, $this->GetY() - 1);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(180, 6, pdf_text('PPDB SMA Negeri 1 Kudus | Dicetak: ' . $this->dicetakPada), 0, 0, 'L');
        $this->Cell(0, 6, pdf_text('Halaman ' . $this->PageNo() . ' / {nb}'), 0, 0, 'R');
    }

    public function drawTableHeader(): void
    {
        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(7, 89, 189);
        $this->SetTextColor(255, 255, 255);
        $this->SetDrawColor(7, 89, 189);

        foreach ($this->headers as $i => $label) {
            $this->Cell($this->widths[$i], 8, pdf_text($label), 1, 0, 'C', true);
        }
        $this->Ln();

        $this->SetFont('Arial', '', 7.6);
        $this->SetTextColor(30, 41, 59);
        $this->SetDrawColor(203, 213, 225);
    }

    public function nbLines(float $w, string $txt): int
    {
        $cw = $this->CurrentFont['cw'] ?? [];
        if ($w == 0) {
            $w = $this->w - $this->rMargin - $this->x;
        }

        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);

        if ($nb > 0 && $s[$nb - 1] === "\n") {
            $nb--;
        }

        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $nl = 1;

        while ($i < $nb) {
            $c = $s[$i];
            if ($c === "\n") {
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
                continue;
            }
            if ($c === ' ') {
                $sep = $i;
            }
            $l += $cw[$c] ?? 500;
            if ($l > $wmax) {
                if ($sep === -1) {
                    if ($i === $j) {
                        $i++;
                    }
                } else {
                    $i = $sep + 1;
                }
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
            } else {
                $i++;
            }
        }

        return $nl;
    }

    public function drawTableRow(array $data, float $lineHeight = 4.4, bool $fill = false): void
    {
        $maxLines = 1;
        foreach ($data as $i => $text) {
            $lines = $this->nbLines($this->widths[$i], $text);
            if ($lines > $maxLines) {
                $maxLines = $lines;
            }
        }

        $h = max(6.8, $maxLines * $lineHeight + 2);

        if ($this->GetY() + $h > $this->PageBreakTrigger) {
            $this->AddPage($this->CurOrientation);
            $this->drawTableHeader();
        }

        if ($fill) {
            $this->SetFillColor(248, 250, 252);
        } else {
            $this->SetFillColor(255, 255, 255);
        }

        $xStart = $this->GetX();
        $yStart = $this->GetY();

        foreach ($data as $i => $text) {
            $w = $this->widths[$i];
            $a = $this->aligns[$i] ?? 'L';
            $x = $this->GetX();
            $y = $this->GetY();

            $this->Rect($x, $y, $w, $h, $fill ? 'DF' : 'D');
            $this->SetXY($x, $y + 1);
            $this->MultiCell($w, $lineHeight, $text, 0, $a);
            $this->SetXY($x + $w, $y);
        }

        $this->SetXY($xStart, $yStart + $h);
    }

    public function hasSpace(float $height): bool
    {
        return ($this->GetY() + $height) <= $this->PageBreakTrigger;
    }
}

$waktuCetak = format_tanggal_id(date('Y-m-d H:i:s'), true);

$pdf = new LaporanPDF('L', 'mm', 'A4');
$pdf->dicetakPada = $waktuCetak;
$pdf->AliasNbPages();
$pdf->SetTitle(pdf_text('Laporan Pendaftar PPDB SMA Negeri 1 Kudus'));
$pdf->SetMargins(10, 12, 10);
$pdf->SetAutoPageBreak(true, 16);
$pdf->AddPage();

// Judul laporan & metadata filter
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetTextColor(15, 23, 42);
$pdf->Cell(0, 6, pdf_text('LAPORAN DATA PENDAFTAR PPDB'), 0, 1, 'L');

$pdf->SetFont('Arial', '', 8.5);
$pdf->SetTextColor(51, 65, 85);

$teksStatus = $statusFilter !== '' ? $statusFilter : 'Semua Status';
$teksJalur = $jalurFilter !== '' ? $jalurFilter : 'Semua Jalur';
$roleLabel = ucfirst($user['role']);

$pdf->Cell(140, 5, pdf_text('Filter Status: ' . $teksStatus . '   |   Filter Jalur: ' . $teksJalur), 0, 0, 'L');
$pdf->Cell(0, 5, pdf_text('Dicetak oleh: ' . $user['nama_lengkap'] . ' (' . $roleLabel . ')'), 0, 1, 'R');

$pdf->Cell(140, 5, pdf_text('Tanggal Cetak: ' . $waktuCetak), 0, 0, 'L');
$pdf->Cell(
    0,
    5,
    pdf_text(
        'Total: ' . $ringkasan['total'] .
        '   |   Menunggu: ' . $ringkasan['Menunggu'] .
        '   |   Terverifikasi: ' . $ringkasan['Terverifikasi'] .
        '   |   Ditolak: ' . $ringkasan['Ditolak']
    ),
    0,
    1,
    'R'
);

$pdf->Ln(3);
$pdf->drawTableHeader();

if (empty($rows)) {
    $pdf->SetFont('Arial', 'I', 9);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->Cell(277, 10, pdf_text('Tidak ada data pendaftar yang sesuai dengan filter.'), 1, 1, 'C');
} else {
    $no = 1;
    foreach ($rows as $row) {
        $jkSingkat = '-';
        if (($row['jenis_kelamin'] ?? '') === 'Laki-laki') {
            $jkSingkat = 'L';
        } elseif (($row['jenis_kelamin'] ?? '') === 'Perempuan') {
            $jkSingkat = 'P';
        }

        $tglDaftar = '-';
        if (!empty($row['created_at']) && strtotime($row['created_at']) !== false) {
            $tglDaftar = date('d/m/Y', strtotime($row['created_at']));
        }

        $dataBaris = [
            (string) $no,
            pdf_text(format_no_daftar((int) $row['id'], $row['created_at'] ?? null)),
            pdf_text($row['nisn'] ?? '-'),
            pdf_text($row['nama_lengkap'] ?? '-'),
            $jkSingkat,
            pdf_text($row['asal_sekolah'] ?? '-'),
            pdf_text($row['jalur_pendaftaran'] ?? '-'),
            pdf_text($row['no_hp'] ?? '-'),
            $tglDaftar,
            pdf_text($row['status_verifikasi'] ?? '-'),
            pdf_text($row['catatan_petugas'] ?? '-'),
        ];

        $pdf->drawTableRow($dataBaris, 4.4, ($no % 2 === 0));
        $no++;
    }
}

// Blok tanda tangan
$pdf->Ln(6);
if (!$pdf->hasSpace(32)) {
    $pdf->AddPage();
}

$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(15, 23, 42);
$pdf->SetX(205);
$pdf->Cell(80, 5, pdf_text('Kudus, ' . format_tanggal_id(date('Y-m-d'))), 0, 1, 'C');
$pdf->SetX(205);
$pdf->Cell(80, 5, pdf_text('Mengetahui, Panitia PPDB'), 0, 1, 'C');
$pdf->Ln(15);
$pdf->SetX(205);
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(80, 5, pdf_text($user['nama_lengkap']), 0, 1, 'C');
$pdf->SetX(205);
$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(71, 85, 105);
$pdf->Cell(80, 4, pdf_text($roleLabel . ' PPDB SMA Negeri 1 Kudus'), 0, 1, 'C');

while (ob_get_level() > 0) {
    ob_end_clean();
}

$namaFile = 'laporan_pendaftar_ppdb_' . date('Ymd_His') . '.pdf';
$pdf->Output('D', $namaFile);
exit;