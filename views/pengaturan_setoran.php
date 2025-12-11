<?php
session_start();
include './config/koneksi.php';


if (!isset($_SESSION['loggedin']) || ($_SESSION['role'] !== 'Ketua' && $_SESSION['role'] !== 'Bendahara')) {
    header("Location: login.php");
    exit;
}

$message = null;
$nominal_setoran_saat_ini = 0;

$sql_get = "SELECT nominal_setoran FROM pengaturan_setoran LIMIT 1";
$result_get = $koneksi->query($sql_get);

if ($result_get && $result_get->num_rows > 0) {
    $nominal_setoran_saat_ini = $result_get->fetch_assoc()['nominal_setoran'];
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['nominal_baru'])) {

    $nominal_baru = (int) $_POST['nominal_baru'];

    if ($nominal_baru <= 0) {
        $message = ['type' => 'danger', 'text' => 'Nominal setoran harus lebih dari nol (Rp 0).'];
    } else {

        $koneksi->begin_transaction();

        try {
            if ($nominal_setoran_saat_ini > 0) {
                $sql_upd = "UPDATE pengaturan_setoran SET nominal_setoran = ? WHERE id_nominal = 1";
                $stmt_upd = $koneksi->prepare($sql_upd);
                $stmt_upd->bind_param("i", $nominal_baru);
                $stmt_upd->execute();
                $stmt_upd->close();
            } else {
                $sql_ins = "INSERT INTO pengaturan_setoran (id_nominal, nominal_setoran) VALUES (1, ?)";
                $stmt_ins = $koneksi->prepare($sql_ins);
                $stmt_ins->bind_param("i", $nominal_baru);
                $stmt_ins->execute();
                $stmt_ins->close();
            }

            $koneksi->commit();
            $nominal_setoran_saat_ini = $nominal_baru;
            $message = ['type' => 'success', 'text' => "Nominal setoran wajib berhasil diatur ke Rp " . number_format($nominal_baru, 0, ',', '.') . ".\nPerubahan ini akan mempengaruhi perhitungan tunggakan berikutnya."];
        } catch (Exception $e) {
            $koneksi->rollback();
            $message = ['type' => 'danger', 'text' => 'Gagal menyimpan data: ' . $e->getMessage()];
        }
    }
}


$sql_nama = "SELECT nama FROM aktor WHERE id_aktor = ?";
$stmt_nama = $koneksi->prepare($sql_nama);
$stmt_nama->bind_param("i", $_SESSION['id_aktor']);
$stmt_nama->execute();
$user_data = $stmt_nama->get_result()->fetch_assoc();
$nama_user = $user_data['nama'];
$stmt_nama->close();

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Nominal Setoran - Sistem Keuangan</title>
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

    .btn-save {
        background-color: var(--primary-color);
        color: white;
        transition: all 0.3s ease;
    }

    .btn-save:hover {
        background-color: #004D40;
        color: white;
        transform: translateY(-2px);
    }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold"
                href="<?= $_SESSION['role'] === 'Ketua' ? 'dashboard_ketua.php' : 'dashboard_bendahara.php' ?>">
                <i class="fas fa-arrow-left me-2"></i> KEMBALI
            </a>
            <span class="navbar-text text-white">
                Pengguna: <?= htmlspecialchars($nama_user) ?> (<?= $_SESSION['role'] ?>)
            </span>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <h1 class="mb-4 text-center fw-bold" style="color: var(--primary-color);">PENGATURAN SETORAN WAJIB</h1>
                <p class="text-center text-muted">Tetapkan nominal setoran wajib yang akan digunakan dalam perhitungan
                    tunggakan dan denda.</p>
                <?php if ($message): ?>
                <div class="alert alert-<?= $message['type'] ?> alert-dismissible fade show card-custom" role="alert">
                    <i class="fas fa-info-circle me-2"></i> <?= nl2br(htmlspecialchars($message['text'])) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <div class="card card-custom p-4 mt-4">
                    <form method="POST">
                        <div class="mb-4">
                            <label for="nominal_saat_ini" class="form-label fw-bold text-muted">Nominal Saat Ini</label>
                            <input type="text" class="form-control form-control-lg text-primary fw-bold"
                                id="nominal_saat_ini"
                                value="<?= 'Rp ' . number_format($nominal_setoran_saat_ini, 0, ',', '.') ?>" readonly>
                        </div>

                        <div class="mb-4">
                            <label for="nominal_baru" class="form-label fw-bold">Nominal Setoran Wajib Baru</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="nominal_baru" name="nominal_baru"
                                    value="<?= $nominal_setoran_saat_ini ?>" min="1000" required>
                            </div>
                            <small class="text-muted">Masukkan nominal setoran wajib per periode (misalnya, per
                                minggu/bulan).</small>
                        </div>

                        <div class="d-grid gap-2 mt-5">
                            <button type="submit" class="btn btn-save btn-lg shadow-sm">
                                <i class="fas fa-save me-2"></i> Simpan Perubahan Nominal
                            </button>

                            <?php
                            $dashboard_url = '';
                            if ($_SESSION['role'] === 'Ketua') {
                                $dashboard_url = 'dashboard_ketua.php';
                            } elseif ($_SESSION['role'] === 'Bendahara') {
                                $dashboard_url = 'dashboard_bendahara.php';
                            }
                            ?>

                            <a href="<?= $dashboard_url ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-undo me-2"></i> Kembali ke Dashboard
                            </a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
<?php $koneksi->close(); ?>