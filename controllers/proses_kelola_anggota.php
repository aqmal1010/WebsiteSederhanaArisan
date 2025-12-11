<?php
session_start();
include './config/koneksi.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Ketua') {
    header("Location: login.php");
    exit;
}

if (!$koneksi) {
    die("Koneksi database gagal.");
}

$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? '';

$id_aktor = $_POST['id_aktor'] ?? $_GET['id'] ?? null;

$nama = $_POST['nama'] ?? '';
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$no_hp = $_POST['noHp'] ?? '';
$alamat = $_POST['alamat'] ?? '';
$status_blacklist = $_POST['status_blacklist'] ?? '0';

$role = 'Anggota';

function redirect_with_message($message, $type = 'success')
{
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];

    header("Location: kelola_anggota.php");
    exit;
}

if (!empty($aksi)) {
    // Sanitize input
    $nama_s = $koneksi->real_escape_string($nama);
    $no_hp_s = $koneksi->real_escape_string($no_hp);
    $alamat_s = $koneksi->real_escape_string($alamat);
    $status_blacklist_s = (int)$status_blacklist;

    if ($aksi === 'tambah' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (empty($username) || empty($password)) {
            redirect_with_message("Username dan Password wajib diisi untuk anggota baru.", "error");
        }
        $username_s = $koneksi->real_escape_string($username);
        $password_hashed = password_hash($password, PASSWORD_BCRYPT);
        $tanggal_gabung = date('Y-m-d');

        $check_sql = "SELECT id_aktor FROM aktor WHERE username = '$username_s'";
        if ($koneksi->query($check_sql)->num_rows > 0) {
            redirect_with_message("Username sudah digunakan. Silakan pilih username lain.", "error");
        }

        $sql_tambah = "INSERT INTO aktor (nama, username, password, role, no_hp, alamat, tanggal_gabung, status_blacklist) 
                       VALUES ('$nama_s', '$username_s', '$password_hashed', '$role', '$no_hp_s', '$alamat_s', '$tanggal_gabung', 0)";

        if ($koneksi->query($sql_tambah) === TRUE) {
            redirect_with_message("Anggota baru dengan nama '$nama' berhasil ditambahkan.", "success");
        } else {
            redirect_with_message("Gagal menambahkan anggota: " . $koneksi->error, "error");
        }
    } elseif ($aksi === 'edit' && $id_aktor && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id_aktor_s = (int)$id_aktor;

        $sql_update = "UPDATE aktor SET nama = '$nama_s', no_hp = '$no_hp_s', alamat = '$alamat_s', status_blacklist = $status_blacklist_s";

        if (!empty($password)) {
            $password_hashed = password_hash($password, PASSWORD_BCRYPT);
            $sql_update .= ", password = '$password_hashed'";
        }

        $sql_update .= " WHERE id_aktor = $id_aktor_s AND role = 'Anggota'";

        if ($koneksi->query($sql_update) === TRUE) {
            redirect_with_message("Data anggota '$nama' berhasil diperbarui.", "success");
        } else {
            redirect_with_message("Gagal memperbarui data anggota: " . $koneksi->error, "error");
        }
    } elseif ($aksi === 'hapus' && $id_aktor && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $id_aktor_s = (int)$id_aktor;

        $nama_anggota = '';
        $res = $koneksi->query("SELECT nama FROM aktor WHERE id_aktor = $id_aktor_s");
        if ($res && $res->num_rows > 0) {
            $nama_anggota = $res->fetch_assoc()['nama'];
        }
        $sql_hapus_pembayaran = "DELETE FROM pembayaran WHERE id_aktor = $id_aktor_s";

        if (!$koneksi->query($sql_hapus_pembayaran)) {
            redirect_with_message("Gagal menghapus data pembayaran terkait: " . $koneksi->error, "error");
        }
        $sql_hapus_aktor = "DELETE FROM aktor WHERE id_aktor = $id_aktor_s AND role = 'Anggota'";

        if ($koneksi->query($sql_hapus_aktor) === TRUE) {
            redirect_with_message("Anggota '$nama_anggota' berhasil dihapus.", "success");
        } else {
            redirect_with_message("Gagal menghapus anggota: " . $koneksi->error, "error");
        }
    } else {
        redirect_with_message("Aksi tidak valid atau data tidak lengkap.", "error");
    }
    $koneksi->close();
} else {
    // Jika diakses langsung tanpa aksi, redirect
    header("Location: kelola_anggota.php");
    exit;
}