<?php
require 'auth.php';

// Ambil semua tahun ajaran, kelas, dan (nanti) siswa
$taStmt = $pdo->query("SELECT * FROM tahun_ajaran ORDER BY id DESC");
$tahunAjar = $taStmt->fetchAll();

$kelasStmt = $pdo->query("SELECT * FROM tbl_kelas ORDER BY tingkat, nama_kelas");
$listKelas = $kelasStmt->fetchAll();

// Baca filter dari GET
$filterKelas   = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$selectedSiswa = isset($_GET['siswa_id']) ? (int)$_GET['siswa_id'] : 0;
$selectedTa    = isset($_GET['ta_id']) ? (int)$_GET['ta_id'] : 0;

// Ambil daftar siswa sesuai kelas (kalau kelas dipilih, hanya kelas itu)
if ($filterKelas > 0) {
    $siswaStmt = $pdo->prepare(
        "SELECT s.id, s.nis, s.nama, k.nama_kelas 
         FROM tbl_siswa s 
         LEFT JOIN tbl_kelas k ON s.kelas_id = k.id
         WHERE s.aktif = 1 AND s.kelas_id = :k
         ORDER BY s.nama"
    );
    $siswaStmt->execute([':k' => $filterKelas]);
} else {
    $siswaStmt = $pdo->query(
        "SELECT s.id, s.nis, s.nama, k.nama_kelas 
         FROM tbl_siswa s 
         LEFT JOIN tbl_kelas k ON s.kelas_id = k.id
         WHERE s.aktif = 1
         ORDER BY s.nama"
    );
}
$listSiswa = $siswaStmt->fetchAll();

$detailSiswa = null;
$detailTa    = null;
$nilaiList   = [];

if ($selectedSiswa > 0 && $selectedTa > 0) {
    // Detail siswa
    $qs = $pdo->prepare(
        "SELECT s.*, k.nama_kelas 
         FROM tbl_siswa s 
         LEFT JOIN tbl_kelas k ON s.kelas_id = k.id
         WHERE s.id = :id"
    );
    $qs->execute([':id' => $selectedSiswa]);
    $detailSiswa = $qs->fetch();

    // Detail tahun ajaran
    $qt = $pdo->prepare("SELECT * FROM tahun_ajaran WHERE id = :id");
    $qt->execute([':id' => $selectedTa]);
    $detailTa = $qt->fetch();

    // Nilai
    $qn = $pdo->prepare(
        "SELECT n.*, m.nama_mapel, m.kkm
         FROM nilai n
         JOIN mapel m ON n.mapel_id = m.id
         WHERE n.siswa_id = :s AND n.tahun_ajaran_id = :t
         ORDER BY m.nama_mapel"
    );
    $qn->execute([':s' => $selectedSiswa, ':t' => $selectedTa]);
    $nilaiList = $qn->fetchAll();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Cetak Rapor - E-Rapor</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
    @media print {
        .no-print { display: none !important; }
        body { background: #fff; }
        .rapor-wrapper { box-shadow: none; border: none; border-radius:0; }
    }
    body {
        background:#e9ecef;
        font-family: "Times New Roman", serif;
    }
    .rapor-wrapper {
        max-width: 900px;
        margin: 20px auto;
        background: #fff;
        padding: 30px 50px;
        border-radius: 6px;
        box-shadow: 0 0 10px rgba(0,0,0,0.15);
    }
    .kop-rapor h5, .kop-rapor h6 {
        margin:0;
    }
    .kop-rapor small {
        font-size:11px;
    }
    .garis-ganda {
        border-top:3px solid #000;
        border-bottom:1px solid #000;
        height:4px;
        margin-top:6px;
    }
    .table-rapor th, .table-rapor td {
        font-size: 12px;
    }
    .table-rapor thead th {
        background:#f0f0f0;
    }
    .judul-bagian {
        font-weight:bold;
        margin-top:15px;
        margin-bottom:5px;
    }
</style>

</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary no-print">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">E-Rapor</a>
        <span class="text-white">
            <?= htmlspecialchars($_SESSION['nama']) ?> (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
        </span>
    </div>
</nav>

<div class="container mt-4 no-print">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Cetak Rapor Siswa</h4>
        <a href="dashboard.php" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    <form class="row g-3 mb-3" method="get">
        <div class="col-md-3">
            <label class="form-label">Kelas</label>
            <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                <option value="0">Semua Kelas</option>
                <?php foreach($listKelas as $k): ?>
                    <option value="<?= $k['id'] ?>"
                        <?= $filterKelas == $k['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($k['nama_kelas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label">Siswa</label>
            <select name="siswa_id" class="form-select" required>
                <option value="">-- Pilih Siswa --</option>
                <?php foreach($listSiswa as $s): ?>
                    <option value="<?= $s['id'] ?>"
                        <?= $selectedSiswa==$s['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['nama'].' ('.$s['nis'].') - '.$s['nama_kelas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Tahun Ajaran</label>
            <select name="ta_id" class="form-select" required>
                <option value="">-- Pilih Tahun Ajaran --</option>
                <?php foreach($tahunAjar as $ta): ?>
                    <option value="<?= $ta['id'] ?>"
                        <?= $selectedTa==$ta['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ta['tahun'].' - '.$ta['semester']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Tampilkan</button>
        </div>
    </form>
</div>


<?php if ($detailSiswa && $detailTa): ?>
<div class="rapor-wrapper">
    <div class="rapor-header text-center mb-3">
        <h3>Sekolah Menengah Kejuruan Negeri 13 Bandung</h3>
        <h5>Rapor Peserta Didik</h5>
        <p class="mb-0">Tahun Ajaran: <?= htmlspecialchars($detailTa['tahun'].' - '.$detailTa['semester']) ?></p>
        <hr>
    </div>

    <div class="mb-3">
        <table class="table table-borderless table-sm">
            <tr>
                <td style="width: 120px;">Nama</td>
                <td style="width: 10px;">:</td>
                <td><?= htmlspecialchars($detailSiswa['nama']) ?></td>
                <td style="width: 120px;">Kelas</td>
                <td style="width: 10px;">:</td>
                <td><?= htmlspecialchars($detailSiswa['nama_kelas']) ?></td>
            </tr>
            <tr>
                <td>NIS / NISN</td>
                <td>:</td>
                <td><?= htmlspecialchars($detailSiswa['nis'].' / '.$detailSiswa['nisn']) ?></td>
                <td>Semester</td>
                <td>:</td>
                <td><?= htmlspecialchars($detailTa['semester']) ?></td>
            </tr>
        </table>
    </div>

    <h6 class="mt-3 mb-2">A. Nilai Akademik</h6>
    <div class="table-responsive">
        <table class="table table-bordered table-rapor">
            <thead class="table-light">
                <tr class="text-center">
                    <th style="width:40px;">No</th>
                    <th>Mata Pelajaran</th>
                    <th style="width:80px;">KKM</th>
                    <th style="width:90px;">Pengetahuan</th>
                    <th style="width:90px;">Keterampilan</th>
                    <th style="width:80px;">Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if(!$nilaiList): ?>
                <tr><td colspan="6" class="text-center">Belum ada nilai.</td></tr>
            <?php else: ?>
                <?php
                $no = 1;
                foreach($nilaiList as $n):
                    $kkm = (int)$n['kkm'];
                    $p   = (float)$n['pengetahuan'];
                    $k   = (float)$n['keterampilan'];
                    $rata = ($p + $k) / 2;
                    $status = $rata >= $kkm ? 'Tuntas' : 'Belum';
                ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><?= htmlspecialchars($n['nama_mapel']) ?></td>
                    <td class="text-center"><?= $kkm ?></td>
                    <td class="text-center"><?= $p ?></td>
                    <td class="text-center"><?= $k ?></td>
                    <td class="text-center"><?= $status ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <h6 class="mt-4 mb-2">B. Deskripsi</h6>
    <table class="table table-bordered table-rapor">
        <thead class="table-light">
            <tr class="text-center">
                <th style="width:40px;">No</th>
                <th>Mata Pelajaran</th>
                <th>Deskripsi Pengetahuan</th>
                <th>Deskripsi Keterampilan</th>
            </tr>
        </thead>
        <tbody>
        <?php if(!$nilaiList): ?>
            <tr><td colspan="4" class="text-center">Belum ada nilai.</td></tr>
        <?php else: ?>
            <?php $no=1; foreach($nilaiList as $n): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><?= htmlspecialchars($n['nama_mapel']) ?></td>
                    <td><?= htmlspecialchars($n['deskripsi_pengetahuan']) ?></td>
                    <td><?= htmlspecialchars($n['deskripsi_keterampilan']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="row mt-4">
        <div class="col-6 text-center">
            <p>Orang Tua/Wali</p>
            <br><br><br>
            <p>(....................................)</p>
        </div>
        <div class="col-6 text-center">
            <p>Wali Kelas</p>
            <br><br><br>
            <p>(....................................)</p>
        </div>
    </div>

    <div class="no-print mt-3 text-center">
        <button class="btn btn-outline-primary" onclick="window.print()">Cetak / Print</button>
    </div>
</div>
<?php endif; ?>

</body>
</html>
