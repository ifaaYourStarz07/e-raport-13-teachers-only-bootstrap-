<?php
// ========= BAGIAN PHP ATAS =========
require 'auth.php';             // di dalamnya sudah include config.php
require 'vendor/autoload.php';  // autoload PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\IOFactory;

$msg = '';
$error = '';

// Ambil dropdown tahun ajaran & mapel (untuk panduan)
$taStmt = $pdo->query("SELECT * FROM tahun_ajaran ORDER BY id DESC");
$tahunAjar = $taStmt->fetchAll();

$mapelStmt = $pdo->query("SELECT * FROM mapel ORDER BY nama_mapel");
$listMapel = $mapelStmt->fetchAll();

// PROSES IMPORT
if (isset($_POST['import']) && isset($_FILES['file_excel'])) {
    if ($_FILES['file_excel']['error'] === UPLOAD_ERR_OK) {
        $tmpPath = $_FILES['file_excel']['tmp_name'];

        try {
            $spreadsheet = IOFactory::load($tmpPath);
            $sheet = $spreadsheet->getActiveSheet()->toArray();

            $jumlahBaris = count($sheet);
            $sukses = 0;
            $gagal  = 0;

            // Asumsi baris 0 = header:
            // A: NIS
            // B: KodeMapel
            // C: TahunSemester (contoh: 2024/2025-Ganjil)
            // D: Pengetahuan
            // E: Keterampilan
            // F: DeskripsiPengetahuan
            // G: DeskripsiKeterampilan

            for ($i = 1; $i < $jumlahBaris; $i++) {
                $row = $sheet[$i];

                if (empty($row[0])) {
                    continue; // skip baris kosong
                }

                $nis       = trim($row[0]);
                $kodeMpl   = trim($row[1]);
                $taKode    = trim($row[2]);
                $pengetahuan  = (float)$row[3];
                $keterampilan = (float)$row[4];
                $deskP     = isset($row[5]) ? trim($row[5]) : '';
                $deskK     = isset($row[6]) ? trim($row[6]) : '';

                // Cari siswa
                $qs = $pdo->prepare("SELECT id FROM siswa WHERE nis = :nis");
                $qs->execute([':nis' => $nis]);
                $siswa = $qs->fetch();

                // Cari mapel
                $qm = $pdo->prepare("SELECT id FROM mapel WHERE kode_mapel = :k");
                $qm->execute([':k' => $kodeMpl]);
                $mapel = $qm->fetch();

                // Cari tahun_ajaran (format: tahun-semester, misal '2024/2025-Ganjil')
                $qt = $pdo->prepare("SELECT id FROM tahun_ajaran 
                                     WHERE CONCAT(tahun,'-',semester) = :ta");
                $qt->execute([':ta' => $taKode]);
                $ta = $qt->fetch();

                // Kalau salah satu tidak ketemu, anggap gagal baris ini
                if (!$siswa || !$mapel || !$ta) {
                    $gagal++;
                    continue;
                }

                $siswa_id = $siswa['id'];
                $mapel_id = $mapel['id'];
                $ta_id    = $ta['id'];
                $guru_id  = null; // optional: bisa di-set dari user login kalau rolenya guru

                // Cek apakah nilai sudah pernah ada (unique siswa-mapel-TA)
                $cek = $pdo->prepare("SELECT id FROM nilai
                                      WHERE siswa_id = :s AND mapel_id = :m AND tahun_ajaran_id = :t");
                $cek->execute([
                    ':s' => $siswa_id,
                    ':m' => $mapel_id,
                    ':t' => $ta_id
                ]);
                $ada = $cek->fetch();

                if ($ada) {
                    // UPDATE
                    $upd = $pdo->prepare("UPDATE nilai SET
                                pengetahuan = :p,
                                keterampilan = :k,
                                deskripsi_pengetahuan = :dp,
                                deskripsi_keterampilan = :dk,
                                guru_id = :g
                            WHERE id = :id");
                    $upd->execute([
                        ':p'  => $pengetahuan,
                        ':k'  => $keterampilan,
                        ':dp' => $deskP,
                        ':dk' => $deskK,
                        ':g'  => $guru_id,
                        ':id' => $ada['id']
                    ]);
                } else {
                    // INSERT
                    $ins = $pdo->prepare("INSERT INTO nilai
                                (siswa_id, mapel_id, tahun_ajaran_id, guru_id,
                                 pengetahuan, keterampilan,
                                 deskripsi_pengetahuan, deskripsi_keterampilan)
                            VALUES
                                (:siswa, :mapel, :ta, :guru,
                                 :p, :k, :dp, :dk)");
                    $ins->execute([
                        ':siswa' => $siswa_id,
                        ':mapel' => $mapel_id,
                        ':ta'    => $ta_id,
                        ':guru'  => $guru_id,
                        ':p'     => $pengetahuan,
                        ':k'     => $keterampilan,
                        ':dp'    => $deskP,
                        ':dk'    => $deskK
                    ]);
                }

                $sukses++;
            }

            $msg = "Import selesai. Berhasil: {$sukses} baris, gagal: {$gagal} baris.";
        } catch (Exception $e) {
            $error = 'Gagal membaca file: ' . $e->getMessage();
        }
    } else {
        $error = 'Upload file gagal.';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Import Nilai dari Excel - E-Rapor</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">E-Rapor</a>
        <span class="text-white">
            <?= htmlspecialchars($_SESSION['nama']) ?> (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
        </span>
    </div>
</nav>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Import Nilai dari Excel</h4>
        <a href="dashboard.php" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Upload File Excel</h5>
                    <form method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Pilih File (.xlsx / .xls)</label>
                            <input type="file" name="file_excel" class="form-control" required>
                        </div>
                        <button type="submit" name="import" class="btn btn-primary">
                            Import
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Panel panduan template -->
        <div class="col-md-6">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Format Template Excel</h5>
                    <p class="mb-1">Buat file Excel dengan header kolom persis seperti ini:</p>
                    <ul class="mb-2">
                        <li>A: NIS</li>
                        <li>B: KodeMapel (sesuai tabel mapel)</li>
                        <li>C: TahunSemester (contoh: <b>2024/2025-Ganjil</b>)</li>
                        <li>D: Pengetahuan (0–100)</li>
                        <li>E: Keterampilan (0–100)</li>
                        <li>F: DeskripsiPengetahuan</li>
                        <li>G: DeskripsiKeterampilan</li>
                    </ul>
                    <p class="mb-1">Pastikan:</p>
                    <ul>
                        <li>NIS sudah terdaftar di menu Data Siswa.</li>
                        <li>KodeMapel sama dengan kolom <code>kode_mapel</code> di menu Mapel.</li>
                        <li>TahunSemester sama dengan format di tabel Tahun Ajaran.</li>
                    </ul>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h6 class="card-title">Daftar Tahun Ajaran (untuk acuan kolom C)</h6>
                    <ul class="mb-2">
                        <?php foreach ($tahunAjar as $ta): ?>
                            <li>
                                <?= htmlspecialchars($ta['tahun']) ?> - <?= htmlspecialchars($ta['semester']) ?>
                                &rarr; tulis di Excel: 
                                <code><?= htmlspecialchars($ta['tahun'] . '-' . $ta['semester']) ?></code>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <h6 class="card-title">Daftar Mapel (untuk acuan kolom B)</h6>
                    <ul class="mb-0" style="max-height:150px;overflow:auto;">
                        <?php foreach ($listMapel as $m): ?>
                            <li>
                                <code><?= htmlspecialchars($m['kode_mapel']) ?></code> :
                                <?= htmlspecialchars($m['nama_mapel']) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

        </div>
    </div>
</div>
</body>
</html>
