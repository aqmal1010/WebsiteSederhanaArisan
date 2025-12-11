<?php
session_start();
include './config/koneksi.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Ketua') {
    header("Location: login.php");
    exit;
}

$pemenang_id = null;
$pemenang_nama = null;
$error_message = null;
$is_undian_berhasil = false;
$id_undian_aktif = null;
$sql_undian_aktif = "
SELECT id_undian, tanggal_undian, nominal_pemenang, status_undian
FROM pengaturan_undian
WHERE status_undian IN ('Pending','Active')
ORDER BY id_undian DESC
LIMIT 1";
$res_undian_aktif = $koneksi->query($sql_undian_aktif);

if ($res_undian_aktif && $row_undian = $res_undian_aktif->fetch_assoc()) {
    $id_undian_aktif = $row_undian['id_undian'];
    $tgl_undian = date('d F Y', strtotime($row_undian['tanggal_undian']));
    $nominal_arisan = number_format($row_undian['nominal_pemenang'], 0, ',', '.');
} else {
    $error_message = "Tidak ada jadwal undian aktif. Silakan atur tanggal undian di 'Atur Tanggal Undian'.";
}

if ($id_undian_aktif !== null) {
    $sql_calon = "SELECT id_aktor, nama FROM aktor WHERE role='Anggota' AND status_blacklist=0 AND tanggal_menang IS NULL";
    $result_calon = $koneksi->query($sql_calon);
    $calon_pemenang = [];
    if ($result_calon) {
        while ($row = $result_calon->fetch_assoc()) {
            $calon_pemenang[] = $row;
        }
    }
    $jumlah_calon = count($calon_pemenang);
} else {
    $jumlah_calon = 0;
    $calon_pemenang = [];
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['aksi']) && $_POST['aksi'] == 'undi' && $id_undian_aktif !== null) {
    if ($jumlah_calon < 1) {
        $error_message = "Tidak ada anggota yang memenuhi syarat untuk diundi saat ini. Pastikan semua anggota yang tersisa belum menang dan statusnya Aktif.";
    } else {
        $index_pemenang = array_rand($calon_pemenang);
        $pemenang = $calon_pemenang[$index_pemenang];
        $pemenang_id = $pemenang['id_aktor'];
        $pemenang_nama = $pemenang['nama'];
        $koneksi->begin_transaction();
        try {
            $sql_update_aktor = "UPDATE aktor SET tanggal_menang = NOW() WHERE id_aktor = ?";
            $stmt_aktor = $koneksi->prepare($sql_update_aktor);
            $stmt_aktor->bind_param("i", $pemenang_id);
            $stmt_aktor->execute();
            $stmt_aktor->close();
            $tgl_undian_db = $row_undian['tanggal_undian'];
            $sql_update_undian = "UPDATE pengaturan_undian 
SET 
    tanggal_undian = ?, 
    tanggal_pelaksanaan = NOW(), 
    status_undian = 'Completed'
WHERE id_undian = ?";

            $stmt_undian = $koneksi->prepare($sql_update_undian);
            $stmt_undian->bind_param("si", $tgl_undian_db, $id_undian_aktif);
            $stmt_undian->execute();
            $stmt_undian->close();
            $koneksi->commit();
            $is_undian_berhasil = true;
        } catch (mysqli_sql_exception $exception) {
            $koneksi->rollback();
            $error_message = "Terjadi kesalahan database saat menyimpan hasil: " . $exception->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
       
    <meta charset="UTF-8">
       
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Kelola Undian - Ketua</title>
       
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
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .card-undian {
        border-radius: 15px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s ease;
    }

    .card-undian:hover {
        transform: translateY(-5px);
    }

    .btn-undi {
        background-color: var(--accent-color);
        color: #333;
        font-weight: bold;
        border: none;
        border-radius: 10px;
        padding: 15px 30px;
        font-size: 1.2rem;
        transition: background-color 0.3s ease, transform 0.1s ease;
    }

    .btn-undi:hover {
        background-color: #e6a000;
        color: #333;
        transform: scale(1.02);
    }

    .spinner-box {
        height: 120px;
        background: #111;
        color: #0ff;
        font-size: 2rem;
        letter-spacing: 2px;
        border-radius: 10px;
        display: flex;
        justify-content: center;
        align-items: center;
        animation: glow 1.3s infinite alternate;
    }

    @keyframes glow {
        from {
            box-shadow: 0 0 10px #0ff;
        }

        to {
            box-shadow: 0 0 30px #0ff;
        }
    }

    .winner-card {
        background: linear-gradient(135deg, var(--accent-color) 0%, #FFD700 100%);
        color: #333;
        border: none;
        box-shadow: 0 10px 30px rgba(255, 193, 7, 0.5);
        animation: bounceIn 1s ease-out;
    }

    @keyframes bounceIn {
        0% {
            transform: scale(0.3);
            opacity: 0;
        }

        50% {
            transform: scale(1.1);
            opacity: 1;
        }

        70% {
            transform: scale(0.9);
        }

        100% {
            transform: scale(1);
        }
    }

    .winner-name {
        font-size: 2.5rem;
        font-weight: 900;
        margin-top: 10px;
    }

    .table-calon th {
        background-color: var(--primary-color);
        color: white;
    }

    .table-calon tbody tr:nth-child(even) {
        background-color: #f0f8ff;
    }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold text-white" href="dashboard_ketua.php"><i class="fas fa-crown me-2"></i>
                KETUA DASHBOARD</a>
            <span class="navbar-text text-white">
                <a href="dashboard_ketua.php" class="btn btn-outline-warning btn-sm">Kembali</a>
            </span>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <header class="text-center mb-5">
                    <h1 class="fw-bold text-primary"><i class="fas fa-gift me-2"></i> KELOLA
                        PENGUNDIAN ARISAN</h1>
                    <?php if ($id_undian_aktif !== null): ?>
                    <p class="lead text-muted">Undian untuk periode **<?= $tgl_undian ?>** dengan nominal Arisan **Rp
                        <?= $nominal_arisan ?>**.</p>
                    <?php endif; ?>
                </header>

                <div class="card p-4 mb-4 card-undian">
                    <h4 class="text-secondary border-bottom pb-2 mb-3">Status Undian & Pengumuman
                    </h4>
                    <div id="result-container" class="text-center">
                        <?php if ($is_undian_berhasil && $pemenang_nama): ?>
                        <div class="card winner-card p-4 my-4" id="winner-announcement">
                            <i class="fas fa-trophy fa-5x mb-3"></i>
                            <h2 class="text-uppercase fw-bold">SELAMAT! PEMENANGNYA ADALAH:
                            </h2>
                            <p class="winner-name"><?= htmlspecialchars($pemenang_nama) ?>
                            </p>
                        </div>
                        <a href="laporan_pemenang.php" class="btn btn-primary mt-3"><i class="fas fa-list me-2"></i>
                            Lihat Semua Laporan Pemenang</a>
                        <?php elseif ($error_message): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i> **Gagal:**
                            <?= $error_message ?>
                        </div>
                        <?php else: ?>
                        <div id="spinner-display" class="spinner-box">
                            <i class="fas fa-question-circle me-2"></i> Siap Diundi!
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($id_undian_aktif !== null && !$is_undian_berhasil): ?>
                <div class="card p-4 card-undian text-center mt-4">
                    <h4 class="mb-4 text-primary">Lakukan Pengundian</h4>
                    <form id="form-undi" action="pengundian_arisan.php" method="POST">
                        <input type="hidden" name="aksi" value="undi">
                        <button type="submit" class="btn btn-undi shadow-lg" <?= $jumlah_calon < 1 ? 'disabled' : '' ?>>
                            <i class="fas fa-random me-3"></i> LAKUKAN PENGUNDIAN SEKARANG
                        </button>

                    </form>

                    <h4 class="mb-3 text-secondary mt-5">Daftar Calon Undian (<?= $jumlah_calon ?>
                        Orang):</h4>
                    <div class="p-3 bg-light rounded-3" style="max-height: 300px; overflow-y: auto;">
                        <div class="table-responsive">
                            <?php if ($jumlah_calon > 0): ?>
                            <table class="table table-sm table-borderless table-calon text-start">
                                <thead>
                                    <tr>
                                        <th style="width: 10%;">ID</th>
                                        <th style="width: 90%;">Nama Calon
                                            Pemenang</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; ?>
                                    <?php foreach ($calon_pemenang as $calon): ?>
                                    <tr data-nama="<?= htmlspecialchars($calon['nama']) ?>">
                                        <td class="fw-bold text-primary">
                                            <?= $calon['id_aktor'] ?></td>
                                        <td><i class="fas fa-user-circle me-1 text-muted"></i>
                                            <?= htmlspecialchars($calon['nama']) ?></td>
                                    </tr>
                                    <?php $no++;
                                            endforeach; ?>
                                </tbody>
                            </table>
                            <?php else: ?>
                            <p class="text-center text-muted fst-italic py-3">Semua anggota
                                sudah menang atau tidak memenuhi syarat.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
                <?php endif; ?>

            </div>

        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    const formUndi = document.getElementById('form-undi');

    if (formUndi) {
        formUndi.addEventListener('submit', function(e) {

            const button = e.target.querySelector('.btn-undi');
            const spinnerDisplay = document.getElementById('spinner-display');
            const calonRows = document.querySelectorAll('.table-calon tbody tr');

            if (calonRows.length === 0) return;

            e.preventDefault();

            button.disabled = true;
            button.innerHTML =
                '<span class="spinner-border spinner-border-sm me-2"></span> Mengundi...';

            const calonNames = Array.from(calonRows).map(row => row.getAttribute('data-nama'));

            let interval;
            let spinCount = 0;
            const maxSpinCount = 40;

            interval = setInterval(() => {

                const randomIndex = Math.floor(Math.random() * calonNames.length);
                spinnerDisplay.innerHTML =
                    `<i class="fas fa-sync-alt fa-spin me-2"></i> ${calonNames[randomIndex]}`;

                spinCount++;

                if (spinCount > maxSpinCount) {
                    clearInterval(interval);
                    setTimeout(() => formUndi.submit(), 900);
                }

            }, 70);

        });
    }
    </script>
</body>

</html>