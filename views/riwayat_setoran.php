<?php
session_start();
include './config/koneksi.php';


if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Anggota') {
    header("Location: login.php");
    exit;
}

$idAktor = $_SESSION['id_aktor'];
$namaAnggota = $_SESSION['nama'] ?? 'Anggota';
$data_setoran = [];

$sql_riwayat = "SELECT tanggal, jumlah, keterangan FROM pembayaran WHERE id_aktor = ? ORDER BY tanggal DESC";

$stmt_riwayat = $koneksi->prepare($sql_riwayat);

if ($stmt_riwayat) {
    $stmt_riwayat->bind_param("i", $idAktor);
    $stmt_riwayat->execute();
    $result_riwayat = $stmt_riwayat->get_result();

    while ($row = $result_riwayat->fetch_assoc()) {
        $data_setoran[] = $row;
    }
    $stmt_riwayat->close();
}

$koneksi->close();

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Setoran - Arisan Kaduagung</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

    <style>
    body {
        font-family: 'Poppins', sans-serif;
        background-color: #f8f9fa;
    }

    .card-custom {
        border-radius: 1rem;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-5 shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="dashboard_anggota.php"><i class="fas fa-hand-holding-usd me-2"></i> Arisan
                Kaduagung | Riwayat Setoran</a>
            <a href="dashboard_anggota.php" class="btn btn-outline-light btn-sm"><i class="fas fa-arrow-left me-1"></i>
                Kembali ke Dashboard</a>
        </div>
    </nav>

    <div class="container">
        <header class="mb-5 pb-3 border-bottom">
            <h1 class="display-6 fw-bold text-dark">Riwayat Setoran Saya</h1>
            <p class="lead text-muted">Daftar lengkap semua pembayaran yang telah dicatat untuk Anggota:
                **<?= htmlspecialchars($namaAnggota) ?>**.</p>
        </header>

        <div class="card card-custom border-0 p-4">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center">No.</th>
                            <th>Tanggal Bayar</th>
                            <th>Nominal Setoran</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($data_setoran) > 0): ?>
                        <?php $no = 1;
                            foreach ($data_setoran as $setoran): ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td><?= date('d M Y', strtotime($setoran['tanggal'])) ?></td>
                            <td class="fw-bold text-success">
                                Rp <?= number_format($setoran['jumlah'], 0, ',', '.') ?>
                            </td>
                            <td><?= htmlspecialchars($setoran['keterangan'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted p-5">
                                <i class="fas fa-exclamation-circle me-2"></i> Belum ada riwayat setoran yang tercatat.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>