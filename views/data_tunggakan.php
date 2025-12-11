<?php
session_start();
include './config/koneksi.php';
include './controllers/logika_hitung_tunggakan.php';

if (!isset($_SESSION['loggedin']) || ($_SESSION['role'] !== 'Bendahara' && $_SESSION['role'] !== 'Ketua')) {
    header("Location: login.php");
    exit;
}

$sql_konf = "SELECT nominal_setoran FROM pengaturan_setoran LIMIT 1";
$conf_row = $koneksi->query($sql_konf);
$nominal_wajib = ($conf_row && $row_conf = $conf_row->fetch_assoc()) ? (int)$row_conf['nominal_setoran'] : 0;

$sql_tunggakan = "SELECT id_aktor, nama, minggu_tunggakan, total_denda, status_blacklist 
                  FROM aktor 
                  WHERE role = 'Anggota' AND minggu_tunggakan > 0 
                  ORDER BY minggu_tunggakan DESC, total_denda DESC";
$result_tunggakan = $koneksi->query($sql_tunggakan);

function format_rupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}


$filter_id_aktor = $_GET['id_aktor'] ?? '';
$filter_tanggal_mulai = $_GET['tgl_mulai'] ?? '';
$filter_tanggal_akhir = $_GET['tgl_akhir'] ?? '';

$query_pembayaran = "
    SELECT 
        p.id_bayar,
        p.tanggal,
        p.jumlah,
        p.keterangan,
        p.diterima_oleh,
        a.nama AS nama_anggota
    FROM pembayaran p
    JOIN aktor a ON p.id_aktor = a.id_aktor
    WHERE 1=1 
";

$params = [];
$types = '';

if (!empty($filter_id_aktor)) {
    $query_pembayaran .= " AND p.id_aktor = ?";
    $types .= 'i';
    $params[] = $filter_id_aktor;
}

if (!empty($filter_tanggal_mulai) && !empty($filter_tanggal_akhir)) {
    $query_pembayaran .= " AND p.tanggal BETWEEN ? AND ?";
    $types .= 'ss';
    $params[] = $filter_tanggal_mulai;
    $params[] = $filter_tanggal_akhir;
}

$query_pembayaran .= " ORDER BY p.tanggal DESC, p.id_bayar DESC";

$stmt = $koneksi->prepare($query_pembayaran);

if (!empty($types) && !empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result_pembayaran = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Tunggakan & Pembayaran - Arisan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
    .container {
        padding-top: 50px;
        padding-bottom: 50px;
    }

    .card-header {
        background-color: #dc3545;
        color: white;
    }

    .btn-save {
        background-color: #007bff;
        color: white;
    }

    .btn-save:hover {
        background-color: #0056b3;
        color: white;
    }
    </style>
</head>

<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-11">

                <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                    <h2 class="text-danger"><i class="fas fa-search-dollar me-2"></i> Cek & Tagih Tunggakan</h2>
                    <a href="<?= ($_SESSION['role'] === 'Ketua' ? 'dashboard_ketua.php' : 'dashboard_bendahara.php') ?>"
                        class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i> Kembali</a>
                </div>
                <?php
                if (isset($_SESSION['flash_success'])) {
                    echo '<div class="alert alert-success alert-dismissible fade show" role="alert">' . implode('<br>', $_SESSION['flash_success']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
                    unset($_SESSION['flash_success']);
                }
                if (isset($_SESSION['flash_errors'])) {
                    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">' . implode('<br>', $_SESSION['flash_errors']) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
                    unset($_SESSION['flash_errors']);
                }
                ?>

                <div class="card shadow-lg mb-5 border-danger">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">Daftar Anggota Dalam Tunggakan (Minggu Tunggakan > 0)</h5>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover table-striped mb-0">
                            <thead>
                                <tr class="table-danger">
                                    <th class="text-center">No</th>
                                    <th>Nama Anggota</th>
                                    <th class="text-center">Minggu Telat</th>
                                    <th class="text-end">Total Denda</th>
                                    <th class="text-end">Total Tagihan</th>
                                    <th class="text-center">Status BL</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($result_tunggakan && $result_tunggakan->num_rows > 0) {
                                    $no_tunggakan = 1;
                                    while ($row_t = $result_tunggakan->fetch_assoc()) {
                                        $tagihan_pokok = $row_t['minggu_tunggakan'] * $nominal_wajib;
                                        $total_tagihan = $tagihan_pokok + $row_t['total_denda'];
                                        $status_bl_badge = $row_t['status_blacklist'] == 1 ? '<span class="badge bg-danger rounded-pill">BLACKLIST</span>' : '<span class="badge bg-success rounded-pill">AMAN</span>';

                                        echo "<tr>";
                                        echo "<td class='text-center'>" . $no_tunggakan . "</td>";
                                        $no_tunggakan++;
                                        echo "<td class='fw-bold'>" . htmlspecialchars($row_t['nama']) . "</td>";
                                        echo "<td class='text-center text-danger fw-bold'>{$row_t['minggu_tunggakan']}</td>";
                                        echo "<td class='text-end text-warning fw-bold'>" . format_rupiah($row_t['total_denda']) . "</td>";
                                        echo "<td class='text-end text-primary fw-bolder'>" . format_rupiah($total_tagihan) . "</td>";
                                        echo "<td class='text-center'>{$status_bl_badge}</td>";
                                        echo "<td class='text-center'>";
                                        echo "<a href='form_setoran_baru.php?id_aktor={$row_t['id_aktor']}' class='btn btn-sm btn-outline-success' title='Bayar Setoran'><i class='fas fa-receipt'></i> Bayar</a>";
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo '<tr><td colspan="7" class="text-center text-muted p-5">SELAMAT! Tidak ada anggota yang memiliki tunggakan saat ini.</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <h3 class="mt-5 mb-3 text-primary border-bottom pb-2"><i class="fas fa-filter me-2"></i> Filter Riwayat
                    Pembayaran</h3>
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" action="data_tunggakan.php" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label for="id_aktor" class="form-label">Anggota</label>
                                <select name="id_aktor" id="id_aktor" class="form-select">
                                    <option value="">-- Semua Anggota --</option>
                                    <?php
                                    $sql_all_anggota = "SELECT id_aktor, nama FROM aktor WHERE role = 'Anggota' ORDER BY nama ASC";
                                    $res_all_anggota = $koneksi->query($sql_all_anggota);
                                    while ($anggota = $res_all_anggota->fetch_assoc()):
                                    ?>
                                    <option value="<?= $anggota['id_aktor'] ?>"
                                        <?= $filter_id_aktor == $anggota['id_aktor'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($anggota['nama']) ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="tgl_mulai" class="form-label">Tanggal Mulai</label>
                                <input type="date" name="tgl_mulai" id="tgl_mulai" class="form-control"
                                    value="<?= $filter_tanggal_mulai ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="tgl_akhir" class="form-label">Tanggal Akhir</label>
                                <input type="date" name="tgl_akhir" id="tgl_akhir" class="form-control"
                                    value="<?= $filter_tanggal_akhir ?>">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i>
                                    Filter</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Riwayat Setoran (Berdasarkan Filter)</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-hover table-striped">
                            <thead>
                                <tr class="table-primary">
                                    <th class="text-center">No</th>
                                    <th>Nama Anggota</th>
                                    <th>Tanggal</th>
                                    <th class="text-end">Jumlah</th>
                                    <th>Keterangan</th>
                                    <th>Diterima Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($result_pembayaran && $result_pembayaran->num_rows > 0) {
                                    $no_riwayat = 1;
                                    while ($row_p = $result_pembayaran->fetch_assoc()) {
                                        $tgl_setor = date('d M Y', strtotime($row_p['tanggal']));
                                        $jumlah_rupiah = format_rupiah($row_p['jumlah']);

                                        echo "<tr>";
                                        echo "<td class='text-center'>" . $no_riwayat . "</td>";
                                        $no_riwayat++;
                                        echo "<td>" . htmlspecialchars($row_p['nama_anggota']) . "</td>";
                                        echo "<td>{$tgl_setor}</td>";
                                        echo "<td class='text-end fw-bold text-success'>{$jumlah_rupiah}</td>";
                                        echo "<td>" . htmlspecialchars($row_p['keterangan'] ?? '-') . "</td>";
                                        echo "<td>" . htmlspecialchars($row_p['diterima_oleh']) . "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    $colspan = 6;
                                    echo "<tr><td colspan='{$colspan}' class='text-center text-muted p-3'>Tidak ada data pembayaran yang ditemukan.</td></tr>";
                                }
                                ?>

                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-muted text-center">
                    Total Data: <?= $result_pembayaran->num_rows ?? 0 ?> Transaksi
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
<?php
if (isset($stmt)) {
    $stmt->close();
}
$koneksi->close();
?>