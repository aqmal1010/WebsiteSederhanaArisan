<?php
session_start();
include './config/koneksi.php';
include './controllers/logika_hitung_tunggakan.php';


if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Anggota') {
    header("Location: login.php");
    exit;
}

$idAktor = $_SESSION['id_aktor'];


$sql_aktor = "SELECT * FROM aktor WHERE id_aktor = ?";
$stmt = $koneksi->prepare($sql_aktor);
$stmt->bind_param("i", $idAktor);
$stmt->execute();
$data_anggota = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data_anggota) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$res_nom = $koneksi->query("SELECT nominal_setoran FROM pengaturan_setoran ORDER BY id_nominal DESC LIMIT 1");
$nominal_setoran = ($res_nom && $row = $res_nom->fetch_assoc()) ? (int)$row['nominal_setoran'] : 0;

$minggu_tunggakan = (int)$data_anggota['minggu_tunggakan'];
$total_denda = (int)$data_anggota['total_denda'];
$tagihan_wajib = $minggu_tunggakan * $nominal_setoran;
$total_tagihan = $tagihan_wajib + $total_denda;


$res_undian = $koneksi->query("SELECT tanggal_undian FROM pengaturan_undian ORDER BY id_undian DESC LIMIT 1");
$tgl_undian = ($res_undian && $row = $res_undian->fetch_assoc()) ? $row['tanggal_undian'] : 'Belum ditentukan';
$tgl_undian_display = ($tgl_undian !== 'Belum ditentukan') ? date('d F Y', strtotime($tgl_undian)) : $tgl_undian;


$sql_riwayat = "SELECT tanggal, jumlah, keterangan FROM pembayaran WHERE id_aktor = ? ORDER BY tanggal DESC LIMIT 5";
$stmt_riwayat = $koneksi->prepare($sql_riwayat);
$stmt_riwayat->bind_param("i", $idAktor);
$stmt_riwayat->execute();
$riwayat_setoran = $stmt_riwayat->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_riwayat->close();


$fmt = function ($n) {
    return 'Rp ' . number_format($n, 0, ',', '.');
};

$flash = $_SESSION['flash_success'] ?? $_SESSION['flash_error'] ?? null;
if (isset($_SESSION['flash_success'])) unset($_SESSION['flash_success']);
if (isset($_SESSION['flash_error'])) unset($_SESSION['flash_error']);

$koneksi->close();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Anggota - Arisan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
    :root {
        --sidebar-bg: #334155;
        --accent-color: #FBBF24;
        --main-bg: #F9FAFB;
    }

    body {
        font-family: 'Poppins', sans-serif;
        background-color: var(--main-bg);
    }

    .sidebar {
        height: 100vh;
        background-color: var(--sidebar-bg);
        padding-top: 20px;
        box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
    }

    .sidebar a {
        color: #e2e8f0;
        padding: 15px;
        display: block;
        border-left: 4px solid transparent;
        transition: all 0.3s;
    }

    .sidebar a:hover,
    .sidebar a.active {
        color: #fff;
        background-color: #475569;
        border-left-color: var(--accent-color);
    }

    .card-metric {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border-radius: 12px;
        overflow: hidden;
    }

    .card-metric:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    }
    </style>
</head>

<body>
    <div class="d-flex">
        <div class="sidebar text-white p-3 d-flex flex-column" style="width: 280px;">
            <h4 class="mb-4 text-center text-accent border-bottom pb-3">🎯 Arisan Kaduagung</h4>
            <a href="dashboard_anggota.php" class="active"><i class="fas fa-home me-2"></i> Dashboard</a>
            <a href="riwayat_setoran.php"><i class="fas fa-history me-2"></i> Riwayat Setoran</a>
            <a href="proses_logout.php" class="mt-auto text-accent"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
        </div>

        <div class="flex-grow-1 p-5">
            <h1 class="mb-4">Selamat Datang, <span
                    class="text-primary"><?= htmlspecialchars($data_anggota['nama']) ?></span>!</h1>

            <?php if ($flash): ?>
            <div
                class="alert alert-<?= strpos($flash, '✅') !== false ? 'success' : 'danger' ?> alert-dismissible fade show">
                <?= $flash ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="row g-4 mb-5">

                <div class="col-lg-4">
                    <div class="card card-metric shadow-sm border-start border-primary border-5">
                        <div class="card-body">
                            <h6 class="text-primary text-uppercase fw-bold">📋 Status Pembayaran</h6>
                            <hr class="my-2">
                            <p class="mb-2"><i class="fas fa-calendar-alt me-2"></i><strong>Gabung:</strong>
                                <?= date('d M Y', strtotime($data_anggota['tanggal_gabung'])) ?></p>
                            <p class="mb-2"><i class="fas fa-clock me-2"></i><strong>Terakhir Bayar:</strong>
                                <?= $data_anggota['tanggal_terakhir_bayar'] ? date('d M Y', strtotime($data_anggota['tanggal_terakhir_bayar'])) : 'Belum pernah' ?>
                            </p>
                            <p class="mb-0"><i class="fas fa-id-card me-2"></i><strong>Status:</strong>
                                <span
                                    class="badge bg-<?= $data_anggota['status_blacklist'] == 1 ? 'danger' : 'success' ?>">
                                    <?= $data_anggota['status_blacklist'] == 1 ? '🚫 BLACKLIST' : '✅ AKTIF' ?>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card card-metric shadow-lg border-start border-danger border-5">
                        <div class="card-body">
                            <h6 class="text-danger text-uppercase fw-bold">💳 Total Tagihan Anda</h6>
                            <div class="small text-muted mb-2">
                                <strong>(<?= $minggu_tunggakan ?> Mg × <?= $fmt($nominal_setoran) ?>) +
                                    <?= $fmt($total_denda) ?> Denda</strong>
                            </div>

                            <div class="d-flex align-items-end justify-content-between border-top pt-3 mt-3 mb-3">
                                <h5 class="text-muted mb-0">TOTAL BAYAR:</h5>
                                <h2 class="text-danger fw-bolder mb-0"><?= $fmt($total_tagihan) ?></h2>
                            </div>

                            <?php if ($total_tagihan > 0): ?>
                            <a href="form_setoran_baru.php" class="btn btn-success btn-lg w-100 fw-bold py-3">
                                <i class="fas fa-money-bill-wave me-2"></i> BAYAR SEKARANG
                            </a>
                            <?php else: ?>
                            <button class="btn btn-secondary btn-lg w-100 py-3" disabled>
                                <i class="fas fa-check-circle me-2"></i> ✅ Tagihan Lunas
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3">
                    <div class="card card-metric shadow-sm border-start border-info border-5">
                        <div class="card-body text-center">
                            <h6 class="text-info text-uppercase fw-bold">🎁 Jadwal Undian</h6>
                            <i class="fas fa-calendar-alt fa-3x text-info my-3"></i>
                            <h4 class="fw-bold text-dark"><?= $tgl_undian_display ?></h4>
                            <p class="text-muted small mb-0">Pastikan lunas sebelum tanggal ini untuk bisa ikut undian!
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            <h3 class="mt-5 mb-3 border-bottom pb-2"><i class="fas fa-history me-2"></i> Riwayat Setoran (5 Terakhir)
            </h3>
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Nominal</th>
                                <th>Keterangan</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($riwayat_setoran)): ?>
                            <?php foreach ($riwayat_setoran as $row): ?>
                            <tr>
                                <td><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
                                <td class="fw-bold text-success"><?= $fmt($row['jumlah']) ?></td>
                                <td><?= htmlspecialchars($row['keterangan'] ?? '-') ?></td>
                                <td class="text-center"><span class="badge bg-success">Berhasil</span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Belum ada riwayat pembayaran</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white">
                    <a href="riwayat_setoran.php" class="text-decoration-none small fw-bold">Lihat Semua Riwayat →</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>