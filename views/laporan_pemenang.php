<?php
session_start();
include './config/koneksi.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Ketua') {
    header("Location: login.php");
    exit;
}

function format_rupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

$sql_laporan = "SELECT
    t1.id_undian,
    t1.tanggal_undian,
    t1.tanggal_pelaksanaan,
    t1.nominal_pemenang,
    t2.nama AS nama_pemenang,
    t2.id_aktor
FROM pengaturan_undian t1
JOIN aktor t2 ON t1.id_pemenang = t2.id_aktor
WHERE t1.status_undian = 'Active'
ORDER BY t1.tanggal_pelaksanaan DESC";

$result_laporan = $koneksi->query($sql_laporan);

$riwayat_pemenang = [];
if ($result_laporan) {
    while ($row = $result_laporan->fetch_assoc()) {
        $riwayat_pemenang[] = $row;
    }
}

$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pemenang - Ketua</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <style>
    :root {
        --primary-color: #0A7FAD;
        --accent-color: #FBBF24;
        --main-bg: #F9FAFB;
    }

    body {
        background-color: var(--main-bg);
        font-family: 'Poppins', sans-serif;
    }

    .navbar-custom {
        background-color: var(--primary-color);
    }

    .card-laporan {
        border-radius: 15px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }

    .table-striped tbody tr:nth-of-type(odd) {
        background-color: #f3f4f6;
    }

    .table-hover tbody tr:hover {
        background-color: #fffbe6 !important;
    }

    thead th {
        background-color: var(--primary-color);
        color: white;
        border-bottom: 2px solid var(--accent-color);
    }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold text-white" href="dashboard_ketua.php">
                <i class="fas fa-crown me-2"></i> KETUA DASHBOARD
            </a>

            <a href="dashboard_ketua.php" class="btn btn-outline-warning btn-sm">Kembali</a>
        </div>
    </nav>

    <div class="container my-5">
        <header class="text-center mb-5">
            <h1 class="fw-bold text-dark">
                <i class="fas fa-trophy me-2" style="color: var(--accent-color);"></i>
                LAPORAN RIWAYAT PEMENANG ARISAN
            </h1>
            <p class="lead text-muted">Data lengkap pemenang undian arisan beserta detail pelaksanaan.</p>
        </header>

        <div class="card card-laporan p-4">
            <div class="table-responsive">

                <?php if (!empty($riwayat_pemenang)): ?>
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th># ID</th>
                            <th>Pemenang</th>
                            <th>Nominal</th>
                            <th>Tgl. Rencana Undian</th>
                            <th>Tgl. Pelaksanaan</th>
                        </tr>
                    </thead>
                    <tbody>

                        <?php foreach ($riwayat_pemenang as $laporan): ?>
                        <tr>
                            <td class="fw-bold text-primary">
                                <?= $laporan['id_undian'] ?>
                            </td>

                            <td>
                                <i class="fas fa-user-check me-2 text-success"></i>
                                <?= htmlspecialchars($laporan['nama_pemenang']) ?>
                            </td>

                            <td class="fw-bold text-success">
                                <?= format_rupiah($laporan['nominal_pemenang']) ?>
                            </td>

                            <td><?= date('d M Y', strtotime($laporan['tanggal_undian'])) ?></td>

                            <td>
                                <span class="badge bg-secondary">
                                    <?= date('d M Y H:i', strtotime($laporan['tanggal_pelaksanaan'])) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                    </tbody>
                </table>

                <?php else: ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle me-2"></i>
                    Belum ada riwayat pemenang yang tercatat.
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

</body>

</html>