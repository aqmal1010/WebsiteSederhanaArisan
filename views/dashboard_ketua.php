<?php
session_start();
include './config/koneksi.php';
include './controllers/logika_hitung_tunggakan.php';


if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Ketua') {
    header("Location: login.php");
    exit;
}

$idAktor = $_SESSION['id_aktor'];


function format_rupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
$fmt = 'format_rupiah';

$sql_nama = "SELECT nama FROM aktor WHERE id_aktor = ?";
$stmt_nama = $koneksi->prepare($sql_nama);
$stmt_nama->bind_param("i", $idAktor);
$stmt_nama->execute();
$result_nama = $stmt_nama->get_result();
$user_data = $result_nama->fetch_assoc();
$nama_ketua = $user_data['nama'];
$stmt_nama->close();


$sql_pemasukan = "SELECT SUM(jumlah) AS total_pemasukan FROM pembayaran";
$total_pemasukan = $koneksi->query($sql_pemasukan)->fetch_assoc()['total_pemasukan'] ?? 0;

$sql_denda = "SELECT SUM(total_denda) AS total_denda FROM aktor";
$total_denda = $koneksi->query($sql_denda)->fetch_assoc()['total_denda'] ?? 0;


$sql_pengeluaran = "SELECT SUM(jumlah) AS total_pengeluaran FROM pengeluaran";
$total_pengeluaran = $koneksi->query($sql_pengeluaran)->fetch_assoc()['total_pengeluaran'] ?? 0;


$saldo_kas = ($total_pemasukan + $total_denda) - $total_pengeluaran;

$sql_aktif = "SELECT COUNT(*) FROM aktor WHERE role = 'Anggota' AND status_blacklist = 0";
$total_anggota_aktif = $koneksi->query($sql_aktif)->fetch_row()[0] ?? 0;

$sql_undian = "SELECT tanggal_undian FROM pengaturan_undian ORDER BY id_undian DESC LIMIT 1";
$res_undian = $koneksi->query($sql_undian);
$tanggal_undian = ($res_undian && $row_undian = $res_undian->fetch_assoc()) ? $row_undian['tanggal_undian'] : 'Belum ditentukan';
$tgl_undian_display = ($tanggal_undian !== 'Belum ditentukan') ? date('d F Y', strtotime($tanggal_undian)) : $tanggal_undian;

$bulan_ini = date('Y-m');
$sql_pemenang = "SELECT COUNT(*) FROM pengaturan_undian WHERE status_undian = 'Completed' AND DATE_FORMAT(tanggal_pelaksanaan, '%Y-%m') = '$bulan_ini'";
$jumlah_pemenang_bulan_ini = $koneksi->query($sql_pemenang)->fetch_row()[0] ?? 0;
$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Ketua - Arisan Kaduagung</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <style>
    :root {
        --navbar-bg: #0A7FAD;
        --accent-color: #FBBF24;
        --main-bg: #F9FAFB;
        --primary-card: #0A7FAD;
        --secondary-card: #14B8A6;
    }

    body {
        font-family: 'Poppins', sans-serif;
        background-color: var(--main-bg);
    }

    .navbar-custom {
        background-color: var(--navbar-bg);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    }

    .card-metric {
        border-radius: 12px;
        overflow: hidden;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        animation: fadeIn 0.8s ease-out;
    }

    .card-metric:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    }

    .border-start-primary-custom {
        border-left: 5px solid var(--primary-card) !important;
    }

    .border-start-secondary-custom {
        border-left: 5px solid var(--secondary-card) !important;
    }

    .border-start-warning-custom {
        border-left: 5px solid var(--accent-color) !important;
    }

    .border-start-danger-custom {
        border-left: 5px solid #DC2626 !important;
    }

    .text-accent {
        color: var(--accent-color) !important;
    }

    .action-button {
        border-radius: 10px;
        transition: all 0.3s ease;
        font-weight: 600;
    }

    .action-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15) !important;
    }

    .card-saldo {
        background: linear-gradient(135deg, #FFD700 0%, var(--accent-color) 100%);
        color: white;
        animation: slideIn 1s ease-out;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(-20px);
        }

        to {
            opacity: 1;
            transform: translateX(0);
        }
    }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold text-accent" href="dashboard_ketua.php">
                <i class="fas fa-user-shield me-2"></i> ARISAN KADUAGUNG (KETUA)
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard_ketua.php"><i class="fas fa-tachometer-alt me-1"></i>
                            Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="rekap_keuangan.php"><i class="fas fa-chart-bar me-1"></i> Keuangan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kelola_anggota.php"><i class="fas fa-users me-1"></i> Anggota</a>
                    </li>
                </ul>
                <span class="navbar-text text-white me-3">
                    Halo, <strong><?= htmlspecialchars($nama_ketua); ?></strong>!
                </span>
                <a class="btn btn-outline-warning btn-sm px-3 fw-bold" href="proses_logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <header class="text-center mb-5">
            <h1 class="fw-bold text-dark"><i class="fas fa-crown me-2" style="color: var(--accent-color);"></i> KONTROL
                SISTEM KETUA</h1>
            <p class="lead text-muted">Ringkasan cepat status arisan, keuangan, dan anggota. Akses penuh kontrol
                administrasi.</p>
        </header>

        <h3 class="mt-5 mb-3 text-secondary border-bottom pb-2 fw-bold"><i class="fas fa-chart-line me-2"></i> Ringkasan
            Keuangan (Verifikasi)</h3>
        <div class="row g-4 mb-5">
            <div class="col-md-6 col-lg-3">
                <div class="card card-metric h-100 border-start-secondary-custom">
                    <div class="card-body">
                        <h6 class="text-secondary-card text-uppercase mb-1 fw-bold">Total Pemasukan</h6>
                        <div class="h5 mb-0 fw-bolder text-dark"><?= $fmt($total_pemasukan) ?></div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card card-metric h-100 border-start-danger-custom">
                    <div class="card-body">
                        <h6 class="text-danger text-uppercase mb-1 fw-bold">Total Pengeluaran</h6>
                        <div class="h5 mb-0 fw-bolder text-dark"><?= $fmt($total_pengeluaran) ?></div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card card-metric h-100 border-start-warning-custom">
                    <div class="card-body">
                        <h6 class="text-warning text-uppercase mb-1 fw-bold">Total Denda</h6>
                        <div class="h5 mb-0 fw-bolder text-dark"><?= $fmt($total_denda) ?></div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card card-metric h-100 card-saldo">
                    <div class="card-body">
                        <h6 class="text-white text-uppercase mb-1 fw-bold">Saldo Kas Bersih</h6>
                        <div class="h4 mb-0 fw-bolder text-white"><?= $fmt($saldo_kas) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <h3 class="mt-5 mb-3 text-secondary border-bottom pb-2 fw-bold"><i class="fas fa-cog me-2"></i> Status Sistem
        </h3>
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="card card-metric h-100 border-start-primary-custom">
                    <div class="card-body text-center">
                        <h6 class="text-primary-card text-uppercase fw-bold">Total Anggota Aktif</h6>
                        <i class="fas fa-users fa-3x text-primary-card my-3 opacity-75"></i>
                        <h4 class="fw-bolder mb-0"><?= $total_anggota_aktif; ?> Orang</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-metric h-100 border-start-warning-custom">
                    <div class="card-body text-center">
                        <h6 class="text-warning text-uppercase fw-bold">Jadwal Undian Selanjutnya</h6>
                        <i class="fas fa-calendar-alt fa-3x text-warning my-3 opacity-75"></i>
                        <h4 class="fw-bolder mb-0"><?= $tgl_undian_display ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-metric h-100 border-start-secondary-custom">
                    <div class="card-body text-center">
                        <h6 class="text-secondary-card text-uppercase fw-bold">Jumlah Pemenang Bulan Ini</h6>
                        <i class="fas fa-trophy fa-3x text-secondary-card my-3 opacity-75"></i>
                        <h4 class="fw-bolder mb-0"><?= $jumlah_pemenang_bulan_ini ?> Orang</h4>
                    </div>
                </div>
            </div>
        </div>

        <h3 class="mt-5 mb-3 text-secondary border-bottom pb-2 fw-bold"><i class="fas fa-laptop-code me-2"></i> Menu
            Aksi
            Ketua</h3>
        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <a href="pengaturan_undian.php" class="btn btn-primary action-button btn-lg w-100 py-3 shadow">
                    <i class="fas fa-calendar-check me-2"></i> Atur Tanggal Undian
                </a>
            </div>
            <div class="col-md-6 col-lg-4">
                <a href="pengundian_arisan.php" class="btn btn-success action-button btn-lg w-100 py-3 shadow">
                    <i class="fas fa-gift me-2"></i> Kelola / Buat Undian
                </a>
            </div>
            <div class="col-md-6 col-lg-4">
                <a href="kelola_anggota.php" class="btn btn-info action-button btn-lg w-100 py-3 shadow">
                    <i class="fas fa-users me-2"></i> Daftar Anggota Lengkap
                </a>
            </div>
            <div class="col-md-6 col-lg-4">
                <a href="data_tunggakan.php" class="btn btn-warning action-button btn-lg w-100 py-3 shadow">
                    <i class="fas fa-search-dollar me-2"></i> Lihat Data Tunggakan
                </a>
            </div>
            <div class="col-md-6 col-lg-4">
                <a href="rekap_keuangan.php" class="btn btn-secondary action-button btn-lg w-100 py-3 shadow">
                    <i class="fas fa-chart-bar me-2"></i> Laporan Keuangan Bulanan
                </a>
            </div>
            <div class="col-md-6 col-lg-4">
                <a href="laporan_pemenang.php" class="btn btn-outline-danger action-button btn-lg w-100 py-3 shadow">
                    <i class="fas fa-trophy me-2"></i> Laporan Pemenang
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>