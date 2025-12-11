<?php
session_start();
include './config/koneksi.php';

$flash = null;
if (isset($_SESSION['flash_message'])) {
    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'Ketua') {
    header("Location: login.php");
    exit;
}

$sql = "SELECT id_aktor, nama, username, no_hp, alamat, tanggal_gabung, status_blacklist FROM aktor WHERE role = 'Anggota' ORDER BY nama ASC";
$result = $koneksi->query($sql);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Kelola Anggota - Arisan Kaduagung</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
    body {
        font-family: 'Poppins', sans-serif;
        background-color: #f4f7fa;
    }

    .card-header-custom {
        background: linear-gradient(135deg, #0d6efd 0%, #004d99 100%);
        color: white;
        border-radius: 0.5rem 0.5rem 0 0 !important;
    }

    .btn-circle {
        border-radius: 50%;
        width: 38px;
        height: 38px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s;
    }

    .btn-circle:hover {
        transform: translateY(-2px);
    }

    .table-avatar {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background-color: #e3f2fd;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #0d6efd;
        font-size: 1.2rem;
        margin-right: 15px;
        box-shadow: 0 0 5px rgba(0, 0, 0, 0.1);
    }

    .badge-status {
        padding: 0.5em 1em;
        font-weight: 600;
        font-size: 0.85rem;
    }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-5 shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard_ketua.php"><i class="fas fa-money-check-alt me-2"></i>
                Arisan Kaduagung</a>
            <div class="d-flex">
                <a class="btn btn-outline-light me-2" href="dashboard_ketua.php"><i class="fas fa-arrow-left me-2"></i>
                    Kembali ke Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
            <div>
                <h1 class="fw-bold text-dark mb-0">Manajemen Anggota</h1>
                <p class="text-muted">Kelola data dan status akun anggota arisan.</p>
            </div>
            <button class="btn btn-primary btn-lg shadow-lg" data-bs-toggle="modal" data-bs-target="#modalTambah"><i
                    class="fas fa-user-plus me-2"></i> Tambah Anggota Baru</button>
        </div>

        <div class="card shadow-lg border-0 rounded-4">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="tabelAnggota" class="table table-hover align-middle" style="width:100%">
                        <thead class="table-light">
                            <tr>
                                <th>Nama Anggota</th>
                                <th>Username</th>
                                <th>Kontak & Alamat</th>
                                <th>Tanggal Gabung</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()):
                                $status_badge = $row['status_blacklist'] == 0
                                    ? '<span class="badge badge-status bg-success-subtle text-success rounded-pill">Aktif</span>'
                                    : '<span class="badge badge-status bg-danger-subtle text-danger rounded-pill">Blacklist</span>';
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="table-avatar"><i class="fas fa-user"></i></div>
                                        <div class="fw-bold"><?= htmlspecialchars($row['nama']) ?></div>
                                    </div>
                                </td>
                                <td class="text-muted">@<?= htmlspecialchars($row['username']) ?></td>
                                <td>
                                    <small class="d-block"><i class="fas fa-phone me-2 text-primary"></i>
                                        <?= htmlspecialchars($row['no_hp'] ?? '-') ?></small>
                                    <small class="d-block text-muted"><i class="fas fa-map-marker-alt me-2"></i>
                                        <?= htmlspecialchars($row['alamat'] ?? '-') ?></small>
                                </td>
                                <td><?= date('d M Y', strtotime($row['tanggal_gabung'])) ?></td>
                                <td><?= $status_badge ?></td>
                                <td class="text-center">
                                    <button class="btn btn-warning btn-sm btn-circle text-white shadow-sm"
                                        data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id_aktor'] ?>"
                                        title="Edit Data">
                                        <i class="fas fa-pen"></i>
                                    </button>

                                    <a href="proses_kelola_anggota.php?aksi=hapus&id=<?= $row['id_aktor'] ?>"
                                        class="btn btn-danger btn-sm btn-circle shadow-sm ms-2"
                                        onclick="return confirm('❗ PERINGATAN: Yakin ingin menghapus anggota ini secara permanen?');"
                                        title="Hapus Anggota">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>

                            <div class="modal fade" id="modalEdit<?= $row['id_aktor'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content rounded-3 shadow-lg">
                                        <div class="modal-header bg-warning text-dark bg-opacity-75">
                                            <h5 class="modal-title fw-bold"><i
                                                    class="fas fa-pen-to-square me-2"></i>Edit Anggota:
                                                <?= htmlspecialchars($row['nama']) ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form action="proses_kelola_anggota.php" method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="aksi" value="edit">
                                                <input type="hidden" name="id_aktor" value="<?= $row['id_aktor'] ?>">

                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Nama Lengkap</label>
                                                    <input type="text" class="form-control" name="nama"
                                                        value="<?= htmlspecialchars($row['nama']) ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">No HP</label>
                                                    <input type="text" class="form-control" name="noHp"
                                                        value="<?= htmlspecialchars($row['no_hp']) ?>">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Alamat</label>
                                                    <input type="text" class="form-control" name="alamat"
                                                        value="<?= htmlspecialchars($row['alamat']) ?>">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-bold">Status Akun</label>
                                                    <select class="form-select" name="status_blacklist">
                                                        <option value="0"
                                                            <?= $row['status_blacklist'] == 0 ? 'selected' : '' ?>>✅
                                                            Aktif
                                                        </option>
                                                        <option value="1"
                                                            <?= $row['status_blacklist'] == 1 ? 'selected' : '' ?>>🚫
                                                            Blacklist</option>
                                                    </select>
                                                </div>
                                                <hr>
                                                <div class="mb-0">
                                                    <label class="form-label text-muted small">Password Baru (Kosongkan
                                                        jika
                                                        tidak ingin mengubah)</label>
                                                    <input type="password" class="form-control" name="password"
                                                        placeholder="*****">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                    data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-warning text-dark fw-bold">Simpan
                                                    Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content rounded-3 shadow-lg">
                <div class="modal-header card-header-custom">
                    <?php if ($flash): ?>
                    <div class="alert alert-<?= $flash['type'] == 'success' ? 'success' : 'danger' ?> alert-dismissible fade show"
                        role="alert">
                        <i
                            class="fas <?= $flash['type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> me-2"></i>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
                    </div>
                    <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2"></i>Tambah Anggota Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="proses_kelola_anggota.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="aksi" value="tambah">

                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Lengkap</label>
                            <input type="text" class="form-control" name="nama" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Username</label>
                                <input type="text" class="form-control" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Password</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No HP</label>
                            <input type="text" class="form-control" name="noHp">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Alamat</label>
                            <textarea class="form-control" name="alamat" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-bold">Simpan Anggota</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
    $(document).ready(function() {
        $('#tabelAnggota').DataTable({
            "language": {
                "search": "Cari Anggota:",
                "lengthMenu": "Tampilkan _MENU_ data",
                "info": "Menampilkan _START_ sampai _END_ dari _TOTAL_ anggota",
                "paginate": {
                    "next": "Berikutnya",
                    "previous": "Sebelumnya"
                }
            },
            "order": [
                [0, "asc"]
            ]
        });
    });
    </script>

</body>

</html>
<?php $koneksi->close(); ?>