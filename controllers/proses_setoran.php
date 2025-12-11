<?php
session_start();
include './config/koneksi.php';

// Validasi Akses
if (!isset($_SESSION['loggedin']) || !in_array($_SESSION['role'], ['Anggota', 'Bendahara'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: form_setoran_baru.php");
    exit;
}

$role_penginput = $_SESSION['role'];
$nama_penginput = $_SESSION['nama'] ?? $_SESSION['username'];
$id_aktor_bayar = (int)$_POST['id_aktor'];
$tanggal_bayar = $_POST['tanggal'];
$jumlah_bayar = (float)$_POST['jumlah'];
$keterangan = $_POST['keterangan'] ?? '';

// Validasi
if ($jumlah_bayar <= 0 || $id_aktor_bayar <= 0) {
    $_SESSION['flash_error'] = "Data pembayaran tidak valid.";
    header("Location: form_setoran_baru.php");
    exit;
}

// SECURITY: Anggota hanya boleh bayar diri sendiri
if ($role_penginput === 'Anggota' && $id_aktor_bayar != $_SESSION['id_aktor']) {
    $_SESSION['flash_error'] = "Anda hanya bisa membayar tagihan diri sendiri!";
    header("Location: dashboard_anggota.php");
    exit;
}

$koneksi->begin_transaction();

try {
    // 1. Ambil data anggota saat ini (dengan lock)
    $sql_aktor = "SELECT minggu_tunggakan, total_denda FROM aktor WHERE id_aktor = ? FOR UPDATE";
    $stmt_aktor = $koneksi->prepare($sql_aktor);
    $stmt_aktor->bind_param("i", $id_aktor_bayar);
    $stmt_aktor->execute();
    $data_aktor = $stmt_aktor->get_result()->fetch_assoc();
    $stmt_aktor->close();

    if (!$data_aktor) {
        throw new Exception("Data anggota tidak ditemukan.");
    }

    // 2. Ambil nominal wajib
    $res_nom = $koneksi->query("SELECT nominal_setoran FROM pengaturan_setoran ORDER BY id_nominal DESC LIMIT 1");
    $nominal_wajib = ($res_nom && $row = $res_nom->fetch_assoc()) ? (int)$row['nominal_setoran'] : 0;

    if ($nominal_wajib <= 0) {
        throw new Exception("Nominal setoran belum diatur oleh bendahara.");
    }

    // 3. LOGIKA ALOKASI PEMBAYARAN
    $sisa_uang = $jumlah_bayar;
    $tunggakan_awal = (int)$data_aktor['minggu_tunggakan'];
    $denda_awal = (int)$data_aktor['total_denda'];

    // a. Bayar DENDA dulu
    $bayar_denda = 0;
    if ($denda_awal > 0 && $sisa_uang > 0) {
        $bayar_denda = min($denda_awal, $sisa_uang);
        $sisa_uang -= $bayar_denda;
    }
    $denda_akhir = $denda_awal - $bayar_denda;

    // b. Bayar TUNGGAKAN (Minggu)
    $minggu_terbayar = 0;
    if ($sisa_uang > 0 && $nominal_wajib > 0) {
        $minggu_terbayar = floor($sisa_uang / $nominal_wajib);
    }
    $tunggakan_akhir = max(0, $tunggakan_awal - $minggu_terbayar);

    // c. Cek Blacklist (otomatis hapus jika <3 minggu)
    $status_blacklist_baru = ($tunggakan_akhir >= 3) ? 1 : 0;

    // 4. INSERT ke pembayaran
    $sql_ins_bayar = "INSERT INTO pembayaran (id_aktor, tanggal, jumlah, keterangan, diterima_oleh) 
                      VALUES (?, ?, ?, ?, ?)";
    $stmt_ins = $koneksi->prepare($sql_ins_bayar);
    $stmt_ins->bind_param("isdss", $id_aktor_bayar, $tanggal_bayar, $jumlah_bayar, $keterangan, $nama_penginput);
    $stmt_ins->execute();
    $stmt_ins->close();

    // 5. UPDATE data aktor
    $sql_upd_aktor = "UPDATE aktor SET 
                      tanggal_terakhir_bayar = ?, 
                      minggu_tunggakan = ?, 
                      total_denda = ?, 
                      status_blacklist = ? 
                      WHERE id_aktor = ?";
    $stmt_upd = $koneksi->prepare($sql_upd_aktor);
    $stmt_upd->bind_param("siiii", $tanggal_bayar, $tunggakan_akhir, $denda_akhir, $status_blacklist_baru, $id_aktor_bayar);
    $stmt_upd->execute();
    $stmt_upd->close();

    $koneksi->commit();

    // 6. Flash success
    $_SESSION['flash_success'] = "✅ Pembayaran berhasil! Denda terlunas: Rp " . number_format($bayar_denda, 0, ',', '.') . ", Minggu: $minggu_terbayar";

    // Redirect sesuai role
    header("Location: " . ($role_penginput === 'Anggota' ? 'dashboard_anggota.php' : 'dashboard_bendahara.php'));
} catch (Exception $e) {
    $koneksi->rollback();
    $_SESSION['flash_error'] = "❌ Gagal: " . $e->getMessage();
    header("Location: form_setoran_baru.php");
}

$koneksi->close();
exit;