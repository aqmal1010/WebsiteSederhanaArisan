<?php
session_start();
include './config/koneksi.php';

if (!isset($_SESSION['loggedin']) || ($_SESSION['role'] !== 'Bendahara' && $_SESSION['role'] !== 'Ketua')) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$idAktor = $_SESSION['id_aktor'];

function format_rupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

$sql_nama = "SELECT nama FROM aktor WHERE id_aktor = ?";
$stmt_nama = $koneksi->prepare($sql_nama);
$stmt_nama->bind_param("i", $idAktor);
$stmt_nama->execute();
$user_data = $stmt_nama->get_result()->fetch_assoc();
$nama_user = $user_data['nama'];
$stmt_nama->close();
$sql_pemasukan = "SELECT SUM(jumlah) AS total_pemasukan FROM pembayaran";
$total_pemasukan = $koneksi->query($sql_pemasukan)->fetch_assoc()['total_pemasukan'] ?? 0;

$sql_denda = "SELECT SUM(total_denda) AS total_denda FROM aktor";
$result_denda = $koneksi->query($sql_denda);
$total_denda = $result_denda ? ($result_denda->fetch_assoc()['total_denda'] ?? 0) : 0;

$sql_pengeluaran = "SELECT SUM(jumlah) AS total_pengeluaran FROM pengeluaran";
$result_pengeluaran = $koneksi->query($sql_pengeluaran);
$total_pengeluaran = $result_pengeluaran ? ($result_pengeluaran->fetch_assoc()['total_pengeluaran'] ?? 0) : 0;

$saldo_kas = ($total_pemasukan + $total_denda) - $total_pengeluaran;

$sql_anggota = "SELECT 
    COUNT(CASE WHEN role = 'Anggota' AND status_blacklist = 0 THEN 1 END) AS total_aktif,
    COUNT(CASE WHEN role = 'Anggota' AND status_blacklist = 1 THEN 1 END) AS total_blacklist,
    COUNT(CASE WHEN role = 'Anggota' AND minggu_tunggakan = 0 THEN 1 END) AS total_lunas,
    COUNT(CASE WHEN role = 'Anggota' AND minggu_tunggakan > 0 THEN 1 END) AS total_tunggakan
FROM aktor";

$data_anggota = $koneksi->query($sql_anggota)->fetch_assoc();

$bulan_list = [];
for ($i = 5; $i >= 0; $i--) {
    $bulan_list[] = date('Y-m', strtotime("-$i months"));
}

$rekap_bulanan = [];
foreach ($bulan_list as $bulan_tahun) {
    $bulan_nama = date('M Y', strtotime($bulan_tahun . '-01'));

    $sql_in = "SELECT SUM(jumlah) AS in_bulan FROM pembayaran WHERE DATE_FORMAT(tanggal, '%Y-%m') = '{$bulan_tahun}'";
    $pemasukan_bulan = $koneksi->query($sql_in)->fetch_assoc()['in_bulan'] ?? 0;

    $sql_out = "SELECT SUM(jumlah) AS out_bulan FROM pengeluaran WHERE DATE_FORMAT(tanggal, '%Y-%m') = '{$bulan_tahun}'";
    $pengeluaran_bulan = $koneksi->query($sql_out)->fetch_assoc()['out_bulan'] ?? 0;

    $rekap_bulanan[] = [
        'bulan_label' => $bulan_nama,
        'pemasukan' => $pemasukan_bulan,
        'pengeluaran' => $pengeluaran_bulan,
        'saldo_net' => $pemasukan_bulan - $pengeluaran_bulan
    ];
}


?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Keuangan - Sistem Keuangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
    <style>
    :root {
        --primary-color: #00796B;
        --bg-color: #F4F6F9;
    }

    body {
        background-color: var(--bg-color);
    }

    .navbar-custom {
        background-color: var(--primary-color);
    }

    .card-custom {
        border-radius: 15px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    }

    .summary-card {
        border-left: 5px solid;
        transition: all 0.3s ease;
    }

    .summary-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
    }

    .card-saldo {
        background: linear-gradient(135deg, #1DE9B6 0%, #00BFA5 100%);
        color: white;
        box-shadow: 0 6px 20px rgba(0, 180, 160, 0.4) !important;
    }

    .card-saldo .display-4 {
        font-weight: 700;
    }

    .table-rekap th {
        background-color: #004D40;
        color: white;
    }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold"
                href="<?= $role === 'Ketua' ? 'dashboard_ketua.php' : 'dashboard_bendahara.php' ?>">
                <i class="fas fa-arrow-left me-2"></i> KEMBALI
            </a>
            <span class="navbar-text text-white">
                Pengguna: <?= htmlspecialchars($nama_user) ?> (<?= $role ?>)
            </span>
        </div>
    </nav>

    <div class="container my-5">
        <h1 class="mb-4 text-center fw-bold" style="color: var(--primary-color);">REKAPITULASI KEUANGAN</h1>
        <p class="text-center text-muted">Ringkasan detail Kas dan Tren Keuangan (6 Bulan Terakhir).</p>
        <h3 class="mt-5 mb-3 text-secondary border-bottom pb-2"><i class="fas fa-money-check-alt me-2"></i> Saldo Kas
            Global</h3>
        <div class="row g-4 mb-5">
            <div class="col-md-6 col-lg-4 mx-auto">
                <div class="card card-custom h-100 card-saldo text-center">
                    <div class="card-body py-4">
                        <i class="fas fa-hand-holding-usd fa-3x mb-3 opacity-75"></i>
                        <h6 class="text-white text-uppercase mb-1 fw-bold">SALDO KAS SAAT INI</h6>
                        <div class="display-4 mb-0 text-white"><?= format_rupiah($saldo_kas) ?></div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card card-custom h-100 summary-card" style="border-color: #198754 !important;">
                    <div class="card-body">
                        <h6 class="text-success text-uppercase mb-1 fw-bold">TOTAL PEMASUKAN</h6>
                        <div class="h3 mb-0 fw-bolder text-dark"><?= format_rupiah($total_pemasukan + $total_denda) ?>
                        </div>
                        <p class="small text-muted mb-0"><i class="fas fa-plus-circle me-1"></i> Termasuk Denda
                            (<?= format_rupiah($total_denda) ?>)</p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card card-custom h-100 summary-card" style="border-color: #DC3545 !important;">
                    <div class="card-body">
                        <h6 class="text-danger text-uppercase mb-1 fw-bold">TOTAL PENGELUARAN</h6>
                        <div class="h3 mb-0 fw-bolder text-dark"><?= format_rupiah($total_pengeluaran) ?></div>
                        <p class="small text-muted mb-0"><i class="fas fa-minus-circle me-1"></i> Data dari tabel
                            Pengeluaran</p>
                    </div>
                </div>
            </div>
        </div>

        <h3 class="mt-5 mb-3 text-secondary border-bottom pb-2"><i class="fas fa-table me-2"></i> Detail Transaksi
            Bulanan
        </h3>
        <div class="card card-custom p-4 mb-5">
            <div class="table-responsive">
                <table class="table table-striped table-hover table-bordered table-rekap align-middle">
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th class="text-end">Pemasukan (Setoran)</th>
                            <th class="text-end">Pengeluaran</th>
                            <th class="text-end">Saldo Bulanan Net</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_reverse($rekap_bulanan) as $data): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($data['bulan_label']) ?></td>
                            <td class="text-end text-success"><?= format_rupiah($data['pemasukan']) ?></td>
                            <td class="text-end text-danger"><?= format_rupiah($data['pengeluaran']) ?></td>
                            <td
                                class="text-end fw-bolder <?= $data['saldo_net'] >= 0 ? 'text-primary' : 'text-danger' ?>">
                                <?= format_rupiah($data['saldo_net']) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center mt-4 pt-3 border-top">
                <a href="cetak_laporan.php" target="_blank" class="btn btn-outline-info w-50">
                    <i class="fas fa-print me-2"></i> Cetak Laporan Detail
                </a>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    const chartLabels = <?= json_encode(array_column($rekap_bulanan, 'bulan_label')) ?>;
    const chartPemasukan = <?= json_encode(array_column($rekap_bulanan, 'pemasukan')) ?>;
    const chartPengeluaran = <?= json_encode(array_column($rekap_bulanan, 'pengeluaran')) ?>;

    const ctx = document.getElementById('financeChart').getContext('2d');
    const financeChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartLabels,
            datasets: [{
                label: 'Pemasukan',
                data: chartPemasukan,
                borderColor: '#198754', // Hijau
                backgroundColor: 'rgba(25, 135, 84, 0.1)',
                tension: 0.3,
                fill: true,
            }, {
                label: 'Pengeluaran',
                data: chartPengeluaran,
                borderColor: '#DC3545', // Merah
                backgroundColor: 'rgba(220, 53, 69, 0.1)',
                tension: 0.3,
                fill: true,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'Tren Pemasukan vs Pengeluaran (6 Bulan)',
                    color: 'var(--primary-color)',
                    font: {
                        size: 16
                    }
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
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }
                    }
                }
            }
        }
    });
    </script>
</body>

</html>
<?php $koneksi->close(); ?>