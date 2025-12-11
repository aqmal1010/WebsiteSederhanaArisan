<?php
session_start();
include './config/koneksi.php';
include './controllers/logika_hitung_tunggakan.php';


if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Bendahara') {
    header("Location: login.php");
    exit;
}

$idAktor = $_SESSION['id_aktor'];


function format_rupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}


$sql_pemasukan = "SELECT SUM(jumlah) AS total_pemasukan FROM pembayaran";
$total_pemasukan = $koneksi->query($sql_pemasukan)->fetch_assoc()['total_pemasukan'] ?? 0;


$sql_denda = "SELECT SUM(total_denda) AS total_denda FROM aktor";
$total_denda = $koneksi->query($sql_denda)->fetch_assoc()['total_denda'] ?? 0;

$sql_pengeluaran = "SELECT SUM(jumlah) AS total_pengeluaran FROM pengeluaran";
$total_pengeluaran = $koneksi->query($sql_pengeluaran)->fetch_assoc()['total_pengeluaran'] ?? 0;


$saldo_kas = ($total_pemasukan + $total_denda) - $total_pengeluaran;

$sql_aktif = "SELECT COUNT(*) FROM aktor WHERE role = 'Anggota' AND status_blacklist = 0";
$total_aktif = $koneksi->query($sql_aktif)->fetch_row()[0] ?? 0;


$sql_blacklist = "SELECT COUNT(*) FROM aktor WHERE role = 'Anggota' AND status_blacklist = 1";
$total_blacklist = $koneksi->query($sql_blacklist)->fetch_row()[0] ?? 0;


$sql_lunas = "SELECT COUNT(*) FROM aktor WHERE role = 'Anggota' AND minggu_tunggakan = 0";
$total_lunas = $koneksi->query($sql_lunas)->fetch_row()[0] ?? 0;

$sql_tunggakan = "SELECT COUNT(*) FROM aktor WHERE role = 'Anggota' AND minggu_tunggakan > 0";
$total_tunggakan = $koneksi->query($sql_tunggakan)->fetch_row()[0] ?? 0;

$sql_nama = "SELECT nama FROM aktor WHERE id_aktor = ?";
$stmt_nama = $koneksi->prepare($sql_nama);
$stmt_nama->bind_param("i", $idAktor);
$stmt_nama->execute();
$user_data = $stmt_nama->get_result()->fetch_assoc();
$nama_bendahara = $user_data['nama'];
$stmt_nama->close();

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Bendahara - Sistem Keuangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
    <style>
    :root {
        --primary-color: #00796B;
        --secondary-color: #4DB6AC;
        --bg-color: #F4F6F9;
    }

    body {
        background-color: var(--bg-color);
        font-family: 'Poppins', sans-serif;
    }

    .navbar-custom {
        background-color: var(--primary-color);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .card-custom {
        border-radius: 15px;
        overflow: hidden;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        animation: fadeIn 0.8s ease-out;
    }

    .card-custom:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    }

    .card-header-custom {
        background-color: var(--secondary-color);
        color: white;
        padding: 1rem;
        font-weight: bold;
    }

    .card-ringkasan-keuangan .icon {
        color: var(--primary-color);
    }

    .card-ringkasan-anggota .icon {
        color: var(--secondary-color);
    }

    .card-saldo {
        background: linear-gradient(135deg, #1DE9B6 0%, #00BFA5 100%);
        color: white;
        animation: slideIn 1s ease-out;
    }

    .action-button {
        border-radius: 10px;
        transition: all 0.3s ease;
        font-weight: 600;
    }

    .action-button:hover {
        transform: scale(1.03);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15) !important;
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
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">
                <i class="fas fa-cash-register me-2"></i> KASIR KEUANGAN
            </a>
            <span class="navbar-text text-white">
                Selamat Datang, <?= htmlspecialchars($nama_bendahara) ?>! (Bendahara)
            </span>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link btn btn-outline-light btn-sm px-3" href="proses_logout.php">
                        <i class="fas fa-sign-out-alt me-1"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="container my-5">
        <h1 class="mb-4 fw-bold text-center" style="color: var(--primary-color);">DASHBOARD BENDAHARA</h1>
        <p class="text-center text-muted">Ringkasan cepat status keuangan dan anggota.</p>

        <h3 class="mt-5 mb-3 text-secondary border-bottom pb-2"><i class="fas fa-chart-line me-2"></i> Ringkasan
            Keuangan
        </h3>
        <div class="row g-4 mb-5">
            <div class="col-md-6 col-lg-3">
                <div class="card card-custom h-100 card-ringkasan-keuangan border-start border-success border-5">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h6 class="text-success text-uppercase mb-1 fw-bold">Total Pemasukan</h6>
                                <div class="h5 mb-0 fw-bolder text-dark"><?= format_rupiah($total_pemasukan) ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-wallet fa-2x text-success opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card card-custom h-100 card-ringkasan-keuangan border-start border-warning border-5">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h6 class="text-warning text-uppercase mb-1 fw-bold">Total Denda Terkumpul</h6>
                                <div class="h5 mb-0 fw-bolder text-dark"><?= format_rupiah($total_denda) ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-money-bill-wave fa-2x text-warning opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card card-custom h-100 card-ringkasan-keuangan border-start border-danger border-5">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h6 class="text-danger text-uppercase mb-1 fw-bold">Total Pengeluaran</h6>
                                <div class="h5 mb-0 fw-bolder text-dark"><?= format_rupiah($total_pengeluaran) ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-hand-holding-usd fa-2x text-danger opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card card-custom h-100 card-saldo">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h6 class="text-white text-uppercase mb-1 fw-bold">Saldo Kas Bersih</h6>
                                <div class="h4 mb-0 fw-bolder text-white"><?= format_rupiah($saldo_kas) ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-coins fa-2x text-white opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <h3 class="mt-5 mb-3 text-secondary border-bottom pb-2"><i class="fas fa-users me-2"></i> Status Anggota</h3>
        <div class="row g-4 mb-5">

            <div class="col-md-6 col-lg-3">
                <div class="card card-custom h-100 card-ringkasan-anggota border-start border-info border-5">
                    <div class="card-body">
                        <h6 class="text-info text-uppercase mb-1 fw-bold">Total Anggota Aktif</h6>
                        <div class="h5 mb-0 fw-bolder text-dark"><?= $total_aktif ?> Orang</div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card card-custom h-100 card-ringkasan-anggota border-start border-secondary border-5">
                    <div class="card-body">
                        <h6 class="text-secondary text-uppercase mb-1 fw-bold">Total Anggota Blacklist</h6>
                        <div class="h5 mb-0 fw-bolder text-dark"><?= $total_blacklist ?> Orang</div>
                    </div>
                </div>
            </div>


            <div class="col-md-6 col-lg-3">
                <div class="card card-custom h-100 card-ringkasan-anggota border-start border-success border-5">
                    <div class="card-body">
                        <h6 class="text-success text-uppercase mb-1 fw-bold">Total Sudah Bayar</h6>
                        <div class="h5 mb-0 fw-bolder text-dark"><?= $total_lunas ?> Orang</div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card card-custom h-100 card-ringkasan-anggota border-start border-danger border-5">
                    <div class="card-body">
                        <h6 class="text-danger text-uppercase mb-1 fw-bold">Total Belum Bayar</h6>
                        <div class="h5 mb-0 fw-bolder text-dark"><?= $total_tunggakan ?> Orang</div>
                    </div>
                </div>
            </div>
        </div>

        <h3 class="mt-5 mb-3 text-secondary border-bottom pb-2"><i class="fas fa-cogs me-2"></i> Menu Aksi Bendahara
        </h3>
        <div class="row g-3">

            <div class="col-md-6 col-lg-4">
                <a href="form_setoran_baru.php" class="btn btn-success action-button btn-lg w-100 py-3 shadow-sm">
                    <i class="fas fa-plus-circle me-2"></i> Input Setoran Baru
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="data_pembayaran_all.php" class="btn btn-info action-button btn-lg w-100 py-3 shadow-sm">
                    <i class="fas fa-file-invoice-dollar me-2"></i> Lihat Riwayat Pembayaran
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="data_tunggakan.php" class="btn btn-warning action-button btn-lg w-100 py-3 shadow-sm">
                    <i class="fas fa-search-dollar me-2"></i> Lihat Data Tunggakan
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="pengaturan_setoran.php" class="btn btn-primary action-button btn-lg w-100 py-3 shadow-sm">
                    <i class="fas fa-cog me-2"></i> Atur Nominal Setoran
                </a>
            </div>

            <div class="col-md-6 col-lg-4">
                <a href="rekap_keuangan.php" class="btn btn-secondary action-button btn-lg w-100 py-3 shadow-sm">
                    <i class="fas fa-chart-bar me-2"></i> Laporan Keuangan
                </a>
            </div>
            <div class="col-md-6 col-lg-4">
                <button id="btn-hitung-tunggakan" class="btn btn-danger action-button btn-lg w-100 py-3 shadow-sm">
                    <i class="fas fa-hourglass-start me-2"></i> Jalankan Hitung Tunggakan
                </button>
            </div>
        </div>

        <h3 class="mt-5 mb-3 text-secondary border-bottom pb-2">
            <i class="fas fa-chart-pie me-2"></i> Grafik Ringkasan
        </h3>
        <div class="card card-custom p-4 mb-5">
            <h5 class="text-center fw-bold" style="color: var(--primary-color);">Grafik Pembayaran 5 Bulan Terakhir</h5>
            <canvas id="chartPembayaran" style="max-height: 400px;"></canvas>
            <p class="text-muted small text-center mt-3">Data ini diisi melalui script PHP dan JavaScript untuk
                visualisasi
                real-time.</p>
        </div>

    </div>

    <div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="statusModalLabel">Hasil Hitung Tunggakan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="modal-message"></p>
                    <ul id="modal-results-list" class="list-group">
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    const labels = ['Bulan -5', 'Bulan -4', 'Bulan -3', 'Bulan -2', 'Bulan Lalu', 'Bulan Ini'];
    const dataPembayaran = [3000000, 4500000, 3200000, 5000000, 6100000, 5500000];

    const ctx = document.getElementById('chartPembayaran').getContext('2d');
    const chartPembayaran = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Total Pembayaran (Rp)',
                data: dataPembayaran,
                backgroundColor: 'rgba(0, 150, 136, 0.8)', // Teal
                borderColor: 'rgba(0, 150, 136, 1)',
                borderWidth: 1,
                borderRadius: 5,
                hoverBackgroundColor: 'rgba(0, 200, 180, 1)',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        display: true,
                        color: 'rgba(0, 0, 0, 0.05)'
                    },
                    ticks: {
                        callback: function(value, index, values) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.parsed.y !== null) {
                                label += 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                            return label;
                        }
                    }
                }
            }
        }
    });

    document.getElementById('btn-hitung-tunggakan').addEventListener('click', function() {
        const button = this;
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Memproses...';

        fetch('run_hitung_tunggakan.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Gagal memproses request.');
                }
                return response.json();
            })
            .then(data => {
                const modalMsg = document.getElementById('modal-message');
                const modalList = document.getElementById('modal-results-list');
                modalList.innerHTML = '';

                if (data.status === 'ok') {
                    modalMsg.innerHTML =
                        `<span class="text-success fw-bold"><i class="fas fa-check-circle me-1"></i> ${data.msg}</span>`;
                    if (data.results && data.results.length > 0) {
                        data.results.forEach(res => {
                            const li = document.createElement('li');
                            li.className = 'list-group-item';
                            li.textContent = `${res.nama}: ${res.status}` + (res.tunggakan_baru ?
                                ` (tunggakan ${res.tunggakan_baru})` : '');
                            modalList.appendChild(li);
                        });
                    } else {
                        modalList.innerHTML =
                            '<li class="list-group-item text-muted">Tidak ada perubahan.</li>';
                    }
                } else {
                    modalMsg.innerHTML =
                        `<span class="text-danger fw-bold">${data.msg || 'Terjadi error'}</span>`;
                }
                const statusModal = new bootstrap.Modal(document.getElementById('statusModal'));
                statusModal.show();
            })
            .catch(error => {
                const modalMsg = document.getElementById('modal-message');
                modalMsg.innerHTML =
                    `<span class="text-danger fw-bold"><i class="fas fa-exclamation-triangle me-1"></i> Terjadi kesalahan: ${error.message}</span>`;
                const statusModal = new bootstrap.Modal(document.getElementById('statusModal'));
                statusModal.show();
            })
            .finally(() => {
                button.disabled = false;
                button.innerHTML = '<i class="fas fa-hourglass-start me-2"></i> Jalankan Hitung Tunggakan';
            });
    });
    </script>
</body>

</html>
<?php $koneksi->close(); ?>