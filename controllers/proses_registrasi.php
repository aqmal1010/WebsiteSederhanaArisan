<?php
session_start();
include './config/koneksi.php';

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    // Validasi
    if (empty($nama) || empty($no_hp) || empty($alamat) || empty($username) || empty($password) || empty($role)) {
        $error = 'Semua field harus diisi.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        // Cek username sudah ada
        $stmt_cek = $koneksi->prepare("SELECT id_aktor FROM aktor WHERE username = ? LIMIT 1");
        if (!$stmt_cek) {
            $error = 'Prepare failed: ' . $koneksi->error;
        } else {
            $stmt_cek->bind_param("s", $username);
            $stmt_cek->execute();
            $res_cek = $stmt_cek->get_result();
            if ($res_cek && $res_cek->num_rows > 0) {
                $error = 'Username sudah terdaftar. Gunakan yang lain.';
                $stmt_cek->close();
            } else {
                $stmt_cek->close();

                // Hash password
                $hashed_pwd = password_hash($password, PASSWORD_DEFAULT);
                $tanggal_gabung = date('Y-m-d');
                $status_blacklist = 'N';
                $minggu_tunggakan = 0;
                $total_denda = 0.00;

                // Insert tanpa kolom email (sesuai struktur Anda)
                $sql = "INSERT INTO aktor (nama, alamat, no_hp, username, password, role, tanggal_gabung, status_blacklist, minggu_tunggakan, total_denda)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $koneksi->prepare($sql);
                if (!$stmt) {
                    $error = 'Error prepare: ' . $koneksi->error;
                } else {
                    // types: s=nama, s=alamat, s=no_hp, s=username, s=password, s=role, s=tanggal, s=status_blacklist, i=minggu, d=total_denda
                    $stmt->bind_param(
                        "sssssssid d",
                        $nama,
                        $alamat,
                        $no_hp,
                        $username,
                        $hashed_pwd,
                        $role,
                        $tanggal_gabung,
                        $status_blacklist,
                        $minggu_tunggakan,
                        $total_denda
                    );

                    if ($stmt->execute()) {
                        $success = true;
                    } else {
                        $error = 'Gagal mendaftar: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    }
}

$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Proses Registrasi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
    body {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .card {
        max-width: 500px;
        border-radius: 20px;
    }
    </style>
</head>

<body>
    <div class="card shadow">
        <div class="card-body text-center p-5">
            <?php if ($success): ?>
            <i class="fas fa-check-circle fa-5x text-success mb-3"></i>
            <h3 class="text-success mb-3">✅ Registrasi Berhasil!</h3>
            <p class="text-muted">Akun Anda telah terdaftar. Silakan login dengan username dan password Anda.</p>
            <a href="login.php" class="btn btn-primary btn-lg mt-3">
                <i class="fas fa-sign-in-alt"></i> Menuju Login
            </a>
            <?php else: ?>
            <i class="fas fa-times-circle fa-5x text-danger mb-3"></i>
            <h3 class="text-danger mb-3">❌ Registrasi Gagal</h3>
            <div class="alert alert-danger mt-3">
                <?= htmlspecialchars($error) ?>
            </div>
            <a href="registrasi.php" class="btn btn-warning btn-lg mt-3">
                <i class="fas fa-arrow-left"></i> Kembali ke Registrasi
            </a>
            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>