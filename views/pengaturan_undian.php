<?php
session_start();
include './config/koneksi.php';


if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Ketua') {
    header("Location: login.php");
    exit;
}

$message = null;
$tanggal_undian_saat_ini = 'Belum Diatur';

$sql_get = "SELECT tanggal_undian FROM pengaturan_undian LIMIT 1";
$result_get = $koneksi->query($sql_get);

if ($result_get && $result_get->num_rows > 0) {
    $tanggal_undian_saat_ini = $result_get->fetch_assoc()['tanggal_undian'];
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tanggal_baru'])) {

    $tanggal_baru = $_POST['tanggal_baru'];

    if (empty($tanggal_baru)) {
        $message = ['type' => 'danger', 'text' => 'Tanggal undian tidak boleh kosong.'];
    } else {

        $sql_insert = "
        INSERT INTO pengaturan_undian (tanggal_undian, status_undian, nominal_pemenang)
        VALUES (?, 'Pending', 0)";

        $stmt = $koneksi->prepare($sql_insert);
        $stmt->bind_param("s", $tanggal_baru);

        if ($stmt->execute()) {
            $message = [
                'type' => 'success',
                'text' => "Tanggal undian berhasil ditambahkan!"
            ];
        } else {
            $message = [
                'type' => 'danger',
                'text' => "Gagal menambah jadwal: " . $stmt->error
            ];
        }

        $stmt->close();
    }
}


$tanggal_display = ($tanggal_undian_saat_ini !== 'Belum Diatur') ? date('d M Y', strtotime($tanggal_undian_saat_ini)) : $tanggal_undian_saat_ini;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Pengaturan Undian - Arisan Kaduagung</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
    body {
        background-color: #f4f7fa;
        font-family: 'Poppins', sans-serif;
    }

    .card-header-custom {
        background: linear-gradient(135deg, #1f4068, #162447);
        color: white;
    }

    .btn-save {
        background-color: #ff652f;
        border-color: #ff652f;
        color: white;
    }

    .btn-save:hover {
        background-color: #d15226;
        border-color: #d15226;
        color: white;
    }
    </style>
</head>

<body>
    <div class="container mt-5">
        <div class="card shadow-lg mx-auto" style="max-width: 600px;">
            <div class="card-header card-header-custom text-center py-4">
                <i class="fas fa-calendar-alt fa-2x mb-2"></i>
                <h4 class="mb-0">Pengaturan Jadwal Undian</h4>
            </div>
            <div class="card-body p-4">

                <?php if ($message): ?>
                <div class="alert alert-<?= $message['type'] ?> alert-dismissible fade show" role="alert">
                    <?= $message['text'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <div class="alert alert-info text-center">
                    <p class="mb-1">Jadwal Undian Arisan Saat Ini:</p>
                    <h5 class="fw-bold text-primary mb-0">
                        <i class="fas fa-clock me-1"></i>
                        <?= $tanggal_display ?>
                    </h5>
                </div>

                <form method="POST" action="pengaturan_undian.php">
                    <div class="mb-4">
                        <label for="tanggal_baru" class="form-label fw-bold"><i
                                class="fas fa-calendar-check me-1 text-primary"></i> Tanggal Undian Berikutnya</label>
                        <input type="date" class="form-control form-control-lg" id="tanggal_baru" name="tanggal_baru"
                            required
                            value="<?= ($tanggal_undian_saat_ini !== 'Belum Diatur') ? $tanggal_undian_saat_ini : date('Y-m-d') ?>">
                        <small class="text-muted">Pilih tanggal untuk pengundian arisan selanjutnya.</small>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-save btn-lg shadow-sm">
                            <i class="fas fa-sync-alt me-2"></i> Simpan Jadwal Baru
                        </button>

                        <a href="dashboard_ketua.php" class="btn btn-outline-secondary">Kembali ke Dashboard</a>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>