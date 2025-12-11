<?php
session_start();
include './config/koneksi.php';

if (!isset($_SESSION['loggedin']) || !in_array($_SESSION['role'], ['Anggota', 'Bendahara'])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION['role'];
$id_user_login = $_SESSION['id_aktor'];
$isAnggota = ($role === 'Anggota');

function fmt($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

$res_nom = $koneksi->query("SELECT nominal_setoran FROM pengaturan_setoran ORDER BY id_nominal DESC LIMIT 1");
$nominal_wajib = ($res_nom && $row = $res_nom->fetch_assoc()) ? (int)$row['nominal_setoran'] : 0;


if ($isAnggota) {
    $sql = "SELECT id_aktor, nama, minggu_tunggakan, total_denda FROM aktor WHERE id_aktor = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("i", $id_user_login);
    $stmt->execute();
    $anggota_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$anggota_data) {
        die("Data anggota tidak ditemukan.");
    }

    $id_aktor_bayar = $id_user_login;
    $nama_pembayar = $anggota_data['nama'];
    $minggu_tunggakan = (int)$anggota_data['minggu_tunggakan'];
    $total_denda = (int)$anggota_data['total_denda'];

    $tagihan_pokok = $minggu_tunggakan * $nominal_wajib;
    $total_tagihan = $tagihan_pokok + $total_denda;
} else {

    $sql_list = "SELECT id_aktor, nama, minggu_tunggakan, total_denda FROM aktor WHERE role = 'Anggota' ORDER BY nama ASC";
    $res_list = $koneksi->query($sql_list);

    $anggota_list = [];
    while ($row = $res_list->fetch_assoc()) {
        $anggota_list[] = $row;
    }

    $id_aktor_bayar = $_GET['id_aktor'] ?? null;
    $anggota_data = null;

    if ($id_aktor_bayar) {
        $sql_select = "SELECT id_aktor, nama, minggu_tunggakan, total_denda FROM aktor WHERE id_aktor = ? AND role = 'Anggota'";
        $stmt_select = $koneksi->prepare($sql_select);
        $stmt_select->bind_param("i", $id_aktor_bayar);
        $stmt_select->execute();
        $anggota_data = $stmt_select->get_result()->fetch_assoc();
        $stmt_select->close();

        if ($anggota_data) {
            $nama_pembayar = $anggota_data['nama'];
            $minggu_tunggakan = (int)$anggota_data['minggu_tunggakan'];
            $total_denda = (int)$anggota_data['total_denda'];
            $tagihan_pokok = $minggu_tunggakan * $nominal_wajib;
            $total_tagihan = $tagihan_pokok + $total_denda;
        }
    }
}

$nama_user = $_SESSION['nama'] ?? $role;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Setoran Pembayaran</title>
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
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    }

    .btn-success {
        background-color: var(--primary-color);
        transition: all 0.3s ease;
    }

    .btn-success:hover {
        background-color: #004D40;
        transform: translateY(-2px);
    }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold"
                href="<?= $isAnggota ? 'dashboard_anggota.php' : 'dashboard_bendahara.php' ?>">
                <i class="fas fa-arrow-left me-2"></i> KEMBALI
            </a>
            <span class="navbar-text text-white">Pengguna: <?= htmlspecialchars($nama_user) ?> (<?= $role ?>)</span>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <h1 class="mb-4 text-center fw-bold text-success">FORM INPUT PEMBAYARAN</h1>
                <p class="text-center text-muted">Catat pembayaran setoran anggota arisan.</p>

                <div class="card card-custom p-4 mt-4">
                    <form action="proses_setoran.php" method="POST">

                        <?php if (!$isAnggota): ?>
                        <div class="mb-4">
                            <label class="form-label fw-bold">🔍 Pilih Anggota yang Membayar</label>
                            <select class="form-select form-select-lg" id="selectAnggota"
                                onchange="handleAnggotaChange()" required>
                                <option value="">-- Pilih Anggota --</option>
                                <?php foreach ($anggota_list as $a): ?>
                                <option value="<?= $a['id_aktor'] ?>" data-tunggak="<?= $a['minggu_tunggakan'] ?>"
                                    data-denda="<?= $a['total_denda'] ?>">
                                    <?= htmlspecialchars($a['nama']) ?>
                                    (Tunggak: <?= $a['minggu_tunggakan'] ?> Mgg | Denda: <?= fmt($a['total_denda']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="infoAnggota" class="alert alert-info d-none mb-4">
                            <strong>Anggota Terpilih:</strong>
                            <p class="mb-0"><strong id="namaPilih">-</strong></p>
                            <p class="mb-0">Tunggakan: <strong id="tunggakPilih">0</strong> Minggu</p>
                            <p class="mb-0">Denda: <strong id="dendaPilih">Rp 0</strong></p>
                        </div>
                        <?php else: ?>
                        <div class="mb-4">
                            <label class="form-label fw-bold">👤 Pembayar (Anda)</label>
                            <div class="p-3 bg-light rounded border">
                                <h5 class="mb-0"><?= htmlspecialchars($nama_pembayar) ?></h5>
                                <small class="text-muted">Tunggakan: <strong><?= $minggu_tunggakan ?> Minggu</strong> |
                                    Denda: <strong class="text-danger"><?= fmt($total_denda) ?></strong></small>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="mb-4">
                            <label for="tanggal" class="form-label fw-bold">📅 Tanggal Pembayaran</label>
                            <input type="date" class="form-control form-control-lg" id="tanggal" name="tanggal"
                                value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="mb-4">
                            <label for="jumlah" class="form-label fw-bold">💰 Jumlah Pembayaran (Rp)</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control text-end fw-bold" id="jumlah" name="jumlah"
                                    placeholder="<?= number_format($nominal_wajib, 0, ',', '.') ?>" required min="1000"
                                    step="1000">
                            </div>
                            <div class="form-text mt-2">
                                <strong>Nominal Wajib: <?= fmt($nominal_wajib) ?></strong>
                                <br />Sistem akan otomatis alokasikan: Denda → Tunggakan → Saldo
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="keterangan" class="form-label fw-bold">📝 Keterangan (Opsional)</label>
                            <textarea name="keterangan" id="keterangan" class="form-control" rows="2"
                                placeholder="Contoh: Bayar 2 minggu + denda"></textarea>
                        </div>

                        <?php if (!$isAnggota): ?>
                        <input type="hidden" name="id_aktor" id="hiddenIdAktor" value="">
                        <?php else: ?>
                        <input type="hidden" name="id_aktor" value="<?= $id_aktor_bayar ?>">
                        <?php endif; ?>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg fw-bold shadow-sm">
                                <i class="fas fa-paper-plane me-2"></i> KIRIM PEMBAYARAN
                            </button>
                            <a href="<?= $isAnggota ? 'dashboard_anggota.php' : 'dashboard_bendahara.php' ?>"
                                class="btn btn-outline-secondary">
                                <i class="fas fa-undo me-2"></i> Batal
                            </a>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    function handleAnggotaChange() {
        const select = document.getElementById('selectAnggota');
        const option = select.options[select.selectedIndex];
        const idAktor = select.value;
        const tunggak = option.dataset.tunggak || 0;
        const denda = option.dataset.denda || 0;
        const nominal = <?= $nominal_wajib ?>;

        if (idAktor) {
            document.getElementById('hiddenIdAktor').value = idAktor;
            document.getElementById('namaPilih').textContent = option.text.split('(')[0].trim();
            document.getElementById('tunggakPilih').textContent = tunggak;
            document.getElementById('dendaPilih').textContent = 'Rp ' + parseInt(denda).toLocaleString('id-ID');

            // Suggest jumlah pembayaran
            const tagihanTotal = (parseInt(tunggak) * nominal) + parseInt(denda);
            document.getElementById('jumlah').value = tagihanTotal;
            document.getElementById('jumlah').placeholder = tagihanTotal.toLocaleString('id-ID');

            document.getElementById('infoAnggota').classList.remove('d-none');
        } else {
            document.getElementById('infoAnggota').classList.add('d-none');
            document.getElementById('hiddenIdAktor').value = '';
        }
    }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
<?php $koneksi->close(); ?>