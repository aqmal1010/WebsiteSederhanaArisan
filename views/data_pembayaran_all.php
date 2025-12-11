<?php
session_start();
include './config/koneksi.php';


if (!isset($_SESSION['loggedin']) || ($_SESSION['role'] !== 'Bendahara' && $_SESSION['role'] !== 'Ketua')) {
    header("Location: login.php");
    exit;
}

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

$sql = "SELECT p.id_bayar, p.id_aktor, p.tanggal, p.jumlah, p.keterangan, p.diterima_oleh, a.nama 
        FROM pembayaran p
        JOIN aktor a ON p.id_aktor = a.id_aktor
        ORDER BY p.tanggal DESC, p.id_bayar DESC";

$result = $koneksi->query($sql);

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Semua Pembayaran - Sistem Keuangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

    .table-custom th {
        background-color: var(--primary-color);
        color: white;
    }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard_bendahara.php">
                <i class="fas fa-arrow-left me-2"></i> KEMBALI
            </a>
            <span class="navbar-text text-white">
                Pengguna: <?= htmlspecialchars($nama_user) ?> (<?= $_SESSION['role'] ?>)
            </span>
        </div>
    </nav>

    <div class="container my-5">
        <h1 class="mb-4 text-center fw-bold" style="color: var(--primary-color);">RIWAYAT SEMUA PEMBAYARAN</h1>
        <p class="text-center text-muted">Data lengkap semua setoran dan pembayaran yang telah dicatat.</p>

        <div class="card card-custom p-4 mt-4">
            <div class="card-header bg-white border-0 pt-0">
                <h5 class="fw-bold mb-0 text-secondary">Tabel Transaksi</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-custom align-middle">
                        <thead>
                            <tr>
                                <th class="text-center">No</th>
                                <th>Tanggal</th>
                                <th>Nama Anggota</th>
                                <th class="text-end">Jumlah Setoran</th>
                                <th>Keterangan</th>
                                <th>Diterima Oleh</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($result && $result->num_rows > 0) {
                                $no = 1;
                                while ($row = $result->fetch_assoc()) {

                                    $tgl_setor = date('d M Y', strtotime($row['tanggal']));
                                    $jumlah_rupiah = format_rupiah($row['jumlah']);

                                    echo "<tr>";

                                    echo "<td class='text-center'>{$no}</td>";
                                    $no++;

                                    echo "<td>{$tgl_setor}</td>";
                                    echo "<td>" . htmlspecialchars($row['nama']) . "</td>";
                                    echo "<td class='text-end fw-bold text-success'>{$jumlah_rupiah}</td>";
                                    echo "<td>" . htmlspecialchars($row['keterangan'] ?? '-') . "</td>";
                                    echo "<td>" . htmlspecialchars($row['diterima_oleh'] ?? '-') . "</td>";

                                    if ($_SESSION['role'] === 'Bendahara') {
                                        echo "<td class='text-center'>
                    <span class='text-muted small'>Kelola di Dashboard</span>
                  </td>";
                                    }

                                    echo "</tr>";
                                }
                            }

                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer text-muted text-center">
                Total Transaksi Tercatat: <?= $result->num_rows ?? 0 ?>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
<?php $koneksi->close(); ?>