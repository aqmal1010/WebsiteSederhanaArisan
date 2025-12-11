<?php
session_start();

include './config/koneksi.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Ketua') {
    header("Location: login.php");
    exit;
}

$idAktor = $_SESSION['id_aktor'];
$sql_nama = "SELECT nama FROM aktor WHERE id_aktor = ?";
$stmt_nama = $koneksi->prepare($sql_nama);
$stmt_nama->bind_param("i", $idAktor);
$stmt_nama->execute();
$result_nama = $stmt_nama->get_result();
$nama_ketua = $result_nama->fetch_assoc()['nama'] ?? 'Ketua Arisan';
$stmt_nama->close();

$filter_aktor = $_GET['filter_aktor'] ?? '';
$filter_tgl_dari = $_GET['tgl_dari'] ?? '';
$filter_tgl_sampai = $_GET['tgl_sampai'] ?? '';

$sql_setoran = "
    SELECT
        p.id_bayar,
        a.nama,
        p.tanggal,
        p.jumlah,
        p.keterangan,
        p.diterima_oleh
    FROM
        pembayaran p
    JOIN
        aktor a ON p.id_aktor = a.id_aktor
    WHERE 1=1
";

$params = [];
$types = "";

if (!empty($filter_aktor)) {
    $sql_setoran .= " AND a.id_aktor = ?";
    $types .= "i";
    $params[] = $filter_aktor;
}


if (!empty($filter_tgl_dari)) {
    $sql_setoran .= " AND p.tanggal >= ?";
    $types .= "s";
    $params[] = $filter_tgl_dari;
}

if (!empty($filter_tgl_sampai)) {
    $sql_setoran .= " AND p.tanggal <= ?";
    $types .= "s";
    $params[] = $filter_tgl_sampai;
}

$sql_setoran .= " ORDER BY p.tanggal DESC, p.id_bayar DESC";

$stmt_setoran = $koneksi->prepare($sql_setoran);

if (!empty($params)) {

    $stmt_setoran->bind_param($types, ...$params);
}

$stmt_setoran->execute();
$result_setoran = $stmt_setoran->get_result();

$sql_anggota_filter = "SELECT id_aktor, nama FROM aktor WHERE role = 'Anggota' ORDER BY nama ASC";
$result_anggota_filter = $koneksi->query($sql_anggota_filter);

$format_rupiah = function ($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
};

if (isset($koneksi)) {
    $koneksi->close();
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Setoran - Arisan Desa Kaduagung</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <style>
    body {
        font-family: 'Poppins', sans-serif;
        background-color: #f8f9fa;

    }

    .sidebar {
        height: 100vh;
        background-color: #343a40;
        padding-top: 20px;
    }

    .sidebar a {
        color: #adb5bd;
        padding: 10px 15px;
        text-decoration: none;
        display: block;
        border-left: 3px solid transparent;
        transition: all 0.2s;
        border-radius: 0 5px 5px 0;
        margin-bottom: 5px;
    }

    .sidebar a:hover,
    .sidebar a.active {
        color: #fff;
        background-color: #495057;
        border-left: 3px solid #007bff;
    }

    .main-content {
        padding: 30px;
        background-color: #fff;
    }

    .card-filter {
        border-radius: 12px;
        background-color: #f7f9fc;
        border: 1px solid #e0e0e0;
    }

    .table-setoran thead {
        background-color: #007bff;

        color: white;
    }

    .table-setoran tbody tr:hover {
        background-color: #e2f0ff;

    }

    @media (max-width: 768px) {
        .sidebar {
            width: 100% !important;
            height: auto;
            position: relative;
        }

        .d-flex {
            flex-direction: column;
        }
    }
    </style>
</head>

<body>
    <div class="d-flex">
        <div class="sidebar text-white p-3 d-flex flex-column" style="width: 250px;">
            <h4 class="mb-4 text-center text-info">Arisan Kaduagung</h4>
            <p class="text-white-50 border-bottom pb-2">Halo, <?= htmlspecialchars($nama_ketua); ?></p>

            <a href="dashboard_ketua.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
            <a href="kelola_anggota.php"><i class="fas fa-users me-2"></i> Kelola Anggota</a>
            <a href="data_setoran.php"><i class="fas fa-money-check-alt me-2"></i> Data Setoran</a>
            <a href="pengaturan_undian.php"><i class="fas fa-calendar-alt me-2"></i> Atur Jadwal Undian</a>
            <a href="pengundian_arisan.php"><i class="fas fa-gift me-2"></i> Undi Pemenang</a>
            <a href="rekap_keuangan.php"><i class="fas fa-chart-bar me-2"></i> Rekap Keuangan</a>
            <a href="pengaturan_setoran.php"><i class="fas fa-cogs me-2"></i> Pengaturan Setoran</a>
            <a href="proses_logout.php" class="mt-auto mb-2 text-danger"><i class="fas fa-sign-out-alt me-2"></i>
                Logout</a>
        </div>

        <div class="main-content flex-grow-1">
            <header class="mb-5 border-bottom pb-3">
                <h1 class="text-dark"><i class="fas fa-database me-2 text-primary"></i> Data Riwayat Setoran</h1>
                <p class="lead text-muted">Akses data historis pembayaran setoran arisan dengan opsi filter.</p>
            </header>

            <div class="card card-filter p-4 mb-5 shadow-sm">
                <h5 class="mb-3 text-secondary"><i class="fas fa-search me-2"></i> Opsi Filter dan Pencarian</h5>
                <form method="GET" action="data_setoran.php" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="filter_aktor" class="form-label fw-bold text-dark">Filter Anggota</label>
                        <select class="form-select" id="filter_aktor" name="filter_aktor">
                            <option value="">-- Semua Anggota --</option>
                            <?php

                            if ($result_anggota_filter && $result_anggota_filter->num_rows > 0) {
                                $result_anggota_filter->data_seek(0);
                                while ($anggota = $result_anggota_filter->fetch_assoc()):
                                    $selected = ($anggota['id_aktor'] == $filter_aktor) ? 'selected' : '';
                            ?>
                            <option value="<?= $anggota['id_aktor']; ?>" <?= $selected; ?>>
                                <?= htmlspecialchars($anggota['nama']); ?>
                            </option>
                            <?php
                                endwhile;
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="tgl_dari" class="form-label fw-bold text-dark">Tanggal Dari</label>
                        <input type="date" class="form-control" id="tgl_dari" name="tgl_dari"
                            value="<?= htmlspecialchars($filter_tgl_dari); ?>">
                    </div>

                    <div class="col-md-3">
                        <label for="tgl_sampai" class="form-label fw-bold text-dark">Tanggal Sampai</label>
                        <input type="date" class="form-control" id="tgl_sampai" name="tgl_sampai"
                            value="<?= htmlspecialchars($filter_tgl_sampai); ?>">
                    </div>

                    <div class="col-md-2 d-grid gap-2">
                        <button type="submit" class="btn btn-primary shadow-sm">
                            <i class="fas fa-filter me-1"></i> Filter Data
                        </button>
                        <a href="data_setoran.php" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            <div class="card shadow-lg">
                <div class="card-header bg-primary bg-opacity-10 border-bottom py-3">
                    <h5 class="mb-0 text-primary fw-bold">Tabel Transaksi Setoran</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-setoran table-striped table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 5%;">ID</th>
                                    <th scope="col" style="width: 25%;">Nama Anggota</th>
                                    <th scope="col" style="width: 15%;">Tanggal</th>
                                    <th scope="col" style="width: 15%;">Nominal Setoran</th>
                                    <th scope="col" style="width: 25%;">Keterangan</th>
                                    <th scope="col" style="width: 15%;">Diterima Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($result_setoran->num_rows > 0) {
                                    while ($row = $result_setoran->fetch_assoc()) {
                                        $badge_class = ($row['jumlah'] >= 150000) ? 'text-bg-success' : 'text-bg-info';

                                        echo "<tr>";
                                        echo "<td class='text-muted'>" . htmlspecialchars($row['id_bayar']) . "</td>";
                                        echo "<td class='fw-semibold'>" . htmlspecialchars($row['nama']) . "</td>";
                                        echo "<td>" . date('d M Y', strtotime($row['tanggal'])) . "</td>";
                                        echo "<td class='fw-bolder'><span class='badge {$badge_class} p-2'>" . $format_rupiah($row['jumlah']) . "</span></td>";
                                        echo "<td>" . (empty($row['keterangan']) ? '-' : htmlspecialchars($row['keterangan'])) . "</td>";
                                        echo "<td class='text-secondary'>" . htmlspecialchars($row['diterima_oleh']) . "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='6' class='text-center py-5 text-danger bg-light'>
                                    <i class='fas fa-folder-open fa-3x mb-3'></i><br>
                                    <span class='fw-bold'>Oops!</span> Tidak ada data setoran yang ditemukan sesuai kriteria filter.
                                    </td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="mt-5 text-end">
                <a href="laporan_bulanan.php?action=cetak&<?= http_build_query($_GET); ?>"
                    class="btn btn-success btn-lg shadow-sm">
                    <i class="fas fa-file-pdf me-2"></i> Cetak Laporan Sesuai Filter
                </a>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>