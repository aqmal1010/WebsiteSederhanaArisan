<?php
session_start();
include './config/koneksi.php';
require './utils/fpdf.php';

// Hanya Bendahara & Ketua
if (!isset($_SESSION['loggedin']) || ($_SESSION['role'] !== 'Bendahara' && $_SESSION['role'] !== 'Ketua')) {
    die("Akses ditolak.");
}

// === Helper Rupiah ===
function rupiah($angka)
{
    return "Rp " . number_format($angka, 0, ',', '.');
}

// === Ambil Data Global ===
$total_pemasukan = $koneksi->query("SELECT SUM(jumlah) AS x FROM pembayaran")->fetch_assoc()['x'] ?? 0;
$total_denda     = $koneksi->query("SELECT SUM(total_denda) AS x FROM aktor")->fetch_assoc()['x'] ?? 0;
$total_pengeluaran = $koneksi->query("SELECT SUM(jumlah) AS x FROM pengeluaran")->fetch_assoc()['x'] ?? 0;

$saldo_kas = ($total_pemasukan + $total_denda) - $total_pengeluaran;

// === Data Rekap 6 Bulan ===
$rekap = [];
for ($i = 5; $i >= 0; $i--) {
    $bulan_tahun = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("$bulan_tahun-01"));

    $setoran = $koneksi->query("SELECT SUM(jumlah) AS x FROM pembayaran 
                                WHERE DATE_FORMAT(tanggal,'%Y-%m')='$bulan_tahun'")
        ->fetch_assoc()['x'] ?? 0;

    $keluar = $koneksi->query("SELECT SUM(jumlah) AS x FROM pengeluaran 
                                WHERE DATE_FORMAT(tanggal,'%Y-%m')='$bulan_tahun'")
        ->fetch_assoc()['x'] ?? 0;

    $rekap[] = [
        'bulan' => $label,
        'pemasukan' => $setoran,
        'pengeluaran' => $keluar,
        'net' => $setoran - $keluar
    ];
}

// ====================================================================
//                      GENERATE PDF
// ====================================================================
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetTitle("Laporan Keuangan Detail");

// HEADER
$pdf->SetFont("Arial", "B", 16);
$pdf->Cell(0, 10, "LAPORAN KEUANGAN LENGKAP", 0, 1, "C");
$pdf->SetFont("Arial", "", 11);
$pdf->Cell(0, 7, "Dicetak pada: " . date('d M Y H:i'), 0, 1, "C");
$pdf->Ln(5);

// =====================
// SALDO GLOBAL
// =====================
$pdf->SetFont("Arial", "B", 13);
$pdf->Cell(0, 8, "Ringkasan Saldo Kas", 0, 1);
$pdf->SetFont("Arial", "", 11);

$pdf->Cell(80, 8, "Total Pemasukan", 0, 0);
$pdf->Cell(0, 8, rupiah($total_pemasukan + $total_denda), 0, 1);

$pdf->Cell(80, 8, "  - Termasuk Denda", 0, 0);
$pdf->Cell(0, 8, rupiah($total_denda), 0, 1);

$pdf->Cell(80, 8, "Total Pengeluaran", 0, 0);
$pdf->Cell(0, 8, rupiah($total_pengeluaran), 0, 1);

$pdf->SetFont("Arial", "B", 12);
$pdf->Cell(80, 8, "Saldo Kas Akhir", 0, 0);
$pdf->Cell(0, 8, rupiah($saldo_kas), 0, 1);

$pdf->Ln(5);

// =====================
// REKAP BULANAN
// =====================
$pdf->SetFont("Arial", "B", 13);
$pdf->Cell(0, 10, "Rekap 6 Bulan Terakhir", 0, 1);
$pdf->SetFont("Arial", "B", 11);

$pdf->Cell(40, 8, "Bulan", 1, 0, "C");
$pdf->Cell(50, 8, "Pemasukan", 1, 0, "C");
$pdf->Cell(50, 8, "Pengeluaran", 1, 0, "C");
$pdf->Cell(50, 8, "Saldo Net", 1, 1, "C");

$pdf->SetFont("Arial", "", 11);

foreach ($rekap as $r) {
    $pdf->Cell(40, 8, $r['bulan'], 1, 0);
    $pdf->Cell(50, 8, rupiah($r['pemasukan']), 1, 0, "R");
    $pdf->Cell(50, 8, rupiah($r['pengeluaran']), 1, 0, "R");
    $pdf->Cell(50, 8, rupiah($r['net']), 1, 1, "R");
}

$pdf->Ln(4);

$pdf->SetFont("Arial", "I", 10);
$pdf->Cell(0, 8, "Dokumen ini dicetak otomatis melalui Sistem Keuangan.", 0, 1, "L");

// Output PDF
$pdf->Output("I", "Laporan_Keuangan.pdf");
exit;