<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include './config/koneksi.php';

$today = date('Y-m-d');
$last_run_file = __DIR__ . '/.last_hitung_tunggakan';
$last_run_date = file_exists($last_run_file) ? trim(file_get_contents($last_run_file)) : '2000-01-01';

// Jika sudah dijalankan hari ini, skip
if ($last_run_date === $today) {
    return;
}

$koneksi->begin_transaction();
$results = [];

try {
    // 1. Ambil nominal setoran wajib
    $sql_konf = "SELECT nominal_setoran FROM pengaturan_setoran ORDER BY id_nominal DESC LIMIT 1";
    $conf_row = $koneksi->query($sql_konf);
    if (!$conf_row) {
        throw new Exception("Gagal membaca pengaturan setoran.");
    }

    $nominal_setoran = $conf_row->fetch_assoc()['nominal_setoran'] ?? 0;
    if ($nominal_setoran == 0) {
        throw new Exception("Nominal setoran belum diatur.");
    }

    $denda_per_minggu = round($nominal_setoran * 0.10);

    // 2. Ambil semua anggota aktif
    $sql_anggota = "SELECT id_aktor, nama, tanggal_gabung, tanggal_terakhir_bayar, minggu_tunggakan, total_denda, status_blacklist 
                    FROM aktor 
                    WHERE role = 'Anggota'";

    $result_anggota = $koneksi->query($sql_anggota);
    if (!$result_anggota) {
        throw new Exception("Gagal mengambil data anggota: " . $koneksi->error);
    }

    $data_anggota = $result_anggota->fetch_all(MYSQLI_ASSOC);

    $today_ts = time();
    $satu_minggu_dt = 7 * 24 * 3600;

    // 3. Loop setiap anggota
    foreach ($data_anggota as $anggota) {
        $idAktor = (int)$anggota['id_aktor'];

        // Tentukan baseline tanggal (tanggal terakhir bayar atau tanggal gabung)
        $baseline_date = !empty($anggota['tanggal_terakhir_bayar'])
            ? $anggota['tanggal_terakhir_bayar']
            : $anggota['tanggal_gabung'];

        $baseline_ts = strtotime($baseline_date);

        if ($baseline_ts === false || $baseline_ts === -1) {
            $results[] = ['nama' => $anggota['nama'], 'status' => 'SKIP - tanggal invalid'];
            continue;
        }

        // Hitung selisih hari
        $selisih_detik = $today_ts - $baseline_ts;
        $minggu_selisih = floor($selisih_detik / $satu_minggu_dt);
        $minggu_selisih = max(0, (int)ceil($selisih_detik / $satu_minggu_dt));

        // Tunggakan minimal adalah 0
        $minggu_tunggakan_baru = max(0, $minggu_selisih);
        $minggu_tunggakan_lama = (int)$anggota['minggu_tunggakan'];

        // Jika ada perubahan tunggakan
        if ($minggu_tunggakan_baru > $minggu_tunggakan_lama) {
            $selisih_minggu = $minggu_tunggakan_baru - $minggu_tunggakan_lama;
            $denda_tambah = $selisih_minggu * $denda_per_minggu;
            $total_denda_baru = (int)$anggota['total_denda'] + $denda_tambah;

            // Cek blacklist
            $blacklist_baru = ($minggu_tunggakan_baru >= 3) ? 1 : 0;

            // Update aktor
            $sql_update = "UPDATE aktor SET 
                          minggu_tunggakan = ?, 
                          total_denda = ?, 
                          status_blacklist = ? 
                          WHERE id_aktor = ?";

            $stmt_update = $koneksi->prepare($sql_update);
            if (!$stmt_update) {
                throw new Exception("Prepare gagal: " . $koneksi->error);
            }

            $stmt_update->bind_param("iiii", $minggu_tunggakan_baru, $total_denda_baru, $blacklist_baru, $idAktor);

            if (!$stmt_update->execute()) {
                throw new Exception("Update gagal untuk ID {$idAktor}: " . $stmt_update->error);
            }
            $stmt_update->close();

            $results[] = [
                'nama' => $anggota['nama'],
                'status' => 'UPDATE',
                'tunggakan_lama' => $minggu_tunggakan_lama,
                'tunggakan_baru' => $minggu_tunggakan_baru,
                'denda_tambah' => $denda_tambah,
                'blacklist' => $blacklist_baru
            ];
        } else {
            $results[] = ['nama' => $anggota['nama'], 'status' => 'OK (tidak ada perubahan)'];
        }
    }

    $koneksi->commit();

    // Catat waktu eksekusi
    file_put_contents($last_run_file, $today);
} catch (Exception $e) {
    $koneksi->rollback();
    $results[] = ['status' => 'ERROR', 'detail' => $e->getMessage()];
}