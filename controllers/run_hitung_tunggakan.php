<?php
session_start();
header('Content-Type: application/json');

// Pengecekan Akses
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Ketua', 'Bendahara'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'msg' => 'Akses ditolak. Anda tidak memiliki izin untuk menjalankan proses ini.']);
    exit;
}

// Logika perhitungan ada di sini. Variabel $results akan diisi oleh logika tersebut.
include 'logika_hitung_tunggakan.php';

// Cek jika logika hitung menghasilkan error
if (isset($error_message)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => $error_message]);
} else {
    // Jika $results tidak ada (misal, karena hari ini sudah pernah dijalankan), inisialisasi sebagai array kosong
    $results = $results ?? [];
    echo json_encode(['status' => 'ok', 'msg' => 'Proses perhitungan tunggakan selesai. Periksa hasilnya di bawah ini.', 'results' => $results]);
}
