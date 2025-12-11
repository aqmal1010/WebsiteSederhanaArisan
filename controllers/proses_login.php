<?php
session_start(); // Mulai sesi PHP
include './config/koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Ambil dan bersihkan data dari form
    $username = $koneksi->real_escape_string($_POST['username']);
    $password = $_POST['password'];
    $role     = $koneksi->real_escape_string($_POST['role']);

    // 2. Ambil data pengguna dari database berdasarkan username dan role
    $sql = "SELECT id_aktor, username, password, role FROM aktor WHERE username = ? AND role = ?";

    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("ss", $username, $role);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // 3. Verifikasi Password yang di-hash
        if (password_verify($password, $user['password'])) {

            // Login Berhasil!

            // 4. Buat variabel sesi
            $_SESSION['loggedin'] = TRUE;
            $_SESSION['id_aktor']  = $user['id_aktor'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            // 5. Arahkan ke Dashboard yang sesuai
            if ($user['role'] == 'Ketua') {
                header("Location: dashboard_ketua.php");
            } elseif ($user['role'] == 'Bendahara') {
                header("Location: dashboard_bendahara.php");
            } else { // Anggota
                header("Location: dashboard_anggota.php");
            }

            $stmt->close();
            $koneksi->close();
            exit();
        } else {
            // Password salah
            echo "<script>alert('Login Gagal: Password salah!'); window.location.href='login.php';</script>";
        }
    } else {
        // Username atau Role tidak cocok
        echo "<script>alert('Login Gagal: Username atau Role tidak ditemukan!'); window.location.href='login.php';</script>";
    }

    $stmt->close();
    $koneksi->close();
} else {
    // Jika diakses tanpa submit form
    header("Location: login.php");
    exit();
}