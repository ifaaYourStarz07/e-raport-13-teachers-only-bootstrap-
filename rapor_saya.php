<?php
require 'auth.php';

// pastikan yang boleh akses hanya role siswa
if ($_SESSION['nama_role'] !== 'siswa' || empty($_SESSION['siswa_id'])) {
    header('Location: dashboard.php');
    exit;
}

$siswaId = (int)$_SESSION['siswa_id'];

// ambil semua tahun ajaran (supaya siswa bisa pilih semester)
$taStmt = $pdo->query("SELECT * FROM tahun_ajaran ORDER BY id DESC");
$tahunAjar = $taStmt->fetchAll();

// pilih TA dari GET, kalau kosong pakai yang aktif
$selectedTa = isset($_GET['ta_id']) ? (int)$_GET['ta_id'] : 0;
if ($selectedTa === 0) {
    foreach ($tahunAjar as $ta) {
        if ($ta['aktif']) {
            $selectedTa = $ta['id'];
            break;
        }
    }
}

$detailSiswa = null;
$detailTa    = null;
$nilaiList   = [];

if ($selectedTa > 0) {
    // detail siswa
    $qs = $pdo->prepare(
        "SELECT s.*, k.nama_kelas 
         FROM tbl_siswa s 
         LEFT JOIN tbl_kelas k ON s.kelas_id = k.id
         WHERE s.id = :id"
    );
    $qs->execute([':id' => $siswaId]);
    $detailSiswa = $qs->fetch();

    // detail tahun ajaran
    $qt = $pdo->prepare("SELECT * FROM tahun_ajaran WHERE id = :id");
    $qt->execute([':id' => $selectedTa]);
    $detailTa = $qt->fetch();

    // nilai
    $qn = $pdo->prepare(
        "SELECT n.*, m.nama_mapel, m.kkm
         FROM nilai n
         JOIN mapel m ON n.mapel_id = m.id
         WHERE n.siswa_id = :s AND n.tahun_ajaran_id = :t
         ORDER BY m.nama_mapel"
    );
    $qn->execute([':s' => $siswaId, ':t' => $selectedTa]);
    $nilaiList = $qn->fetchAll();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Rapor Saya - E-Rapor</title>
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
        <span class="navbar-brand">E-Rapor - Rapor Saya</span>
        <span class="text-white">
            <?= htmlspecialchars($_SESSION['nama']) ?> (Siswa)
            | <a href="logout.php" class="text-white text-decoration-underline">Logout</a>
        </span>
    </div>
</nav>

<div class="container mt-3 no-print">
    <form class="row g-2 mb-3" method="get">
        <div class="col-md-4">
            <label class="form-label">Tahun Ajaran</label>
            <select name="ta_id" class="form-select" onchange="this.form.submit()">
                <?php foreach($tahunAjar as $ta): ?>
                    <option value="<?= $ta['id'] ?>"
                        <?= $selectedTa==$ta['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ta['tahun'].' - '.$ta['semester']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<?php if ($detailSiswa && $detailTa): ?>
<div class="rapor-wrapper">
    <!-- KOP RAPOR -->
    <div class="d-flex kop-rapor align-items-center">
        <div style="width:80px;text-align:center;">
            <img src="logo-sekolah.JPG" alt="Logo" style="max-width:70px;">
        </div>
        <div class="flex-grow-1 text-center">
            <h6>KEMENTERIAN PENDIDIKAN, KEBUDAYAAN, RISET, DAN TEKNOLOGI</h6>
            <h5 style="font-weight:bold;">SMK NEGERI 13 BANDUNG</h5>
            <small>Jl. Pendidikan No. 1 Bandung, Telp. (022) 123456 · Email: smkcontoh@sch.id</small><br>
            <small>Website: https://smkcontoh.sch.id</small>
        </div>
    </div>
    <div class="garis-ganda"></div>

    <!-- JUDUL RAPOR -->
    <div class="text-center mt-3 mb-2">
        <h5 style="font-weight:bold; text-transform:uppercase;">RAPOR PESERTA DIDIK</h5>
        <div style="font-size:13px;">
            Tahun Pelajaran: <?= htmlspecialchars($detailTa['tahun']) ?>
            &nbsp; | &nbsp;
            Semester: <?= htmlspecialchars($detailTa['semester']) ?>
        </div>
    </div>

    <!-- IDENTITAS SISWA -->
    <div class="mt-3 mb-2">
        <table class="table table-borderless table-sm" style="font-size:13px;">
            <tr>
                <td style="width:150px;">Nama Peserta Didik</td><td style="width:10px;">:</td>
                <td><?= htmlspecialchars($detailSiswa['nama']) ?></td>
                <td style="width:120px;">Kelas</td><td style="width:10px;">:</td>
                <td><?= htmlspecialchars($detailSiswa['nama_kelas']) ?></td>
            </tr>
            <tr>
                <td>NIS / NISN</td><td>:</td>
                <td><?= htmlspecialchars($detailSiswa['nis'].' / '.$detailSiswa['nisn']) ?></td>
                <td>No. Induk</td><td>:</td>
                <td><?= htmlspecialchars($detailSiswa['nis']) ?></td>
            </tr>
            <tr>
                <td>Alamat</td><td>:</td>
                <td colspan="4"><?= htmlspecialchars($detailSiswa['alamat']) ?></td>
            </tr>
        </table>
    </div>

    <!-- BAGIAN A: NILAI AKADEMIK -->
    <div class="judul-bagian">A. Nilai Akademik</div>
    <div class="table-responsive">
        <table class="table table-bordered table-rapor">
            <thead class="text-center">
                <tr>
                    <th style="width:35px;">No</th>
                    <th>Mata Pelajaran</th>
                    <th style="width:60px;">KKM</th>
                    <th style="width:70px;">Pengetahuan</th>
                    <th style="width:70px;">Keterampilan</th>
                    <th style="width:80px;">Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if(!$nilaiList): ?>
                <tr><td colspan="6" class="text-center">Belum ada nilai.</td></tr>
            <?php else: ?>
                <?php $no=1;
                foreach($nilaiList as $n):
                    $kkm = (int)$n['kkm'];
                    $p   = (float)$n['pengetahuan'];
                    $k   = (float)$n['keterampilan'];
                    $rata = ($p + $k) / 2;
                    $status = $rata >= $kkm ? 'Tuntas' : 'Belum Tuntas';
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

    <!-- BAGIAN B: DESKRIPSI -->
    <div class="judul-bagian">B. Deskripsi Nilai</div>
    <table class="table table-bordered table-rapor">
        <thead class="text-center">
            <tr>
                <th style="width:35px;">No</th>
                <th>Mata Pelajaran</th>
                <th>Pengetahuan</th>
                <th>Keterampilan</th>
            </tr>
        </thead>
        <tbody>
        <?php if(!$nilaiList): ?>
            <tr><td colspan="4" class="text-center">Belum ada deskripsi.</td></tr>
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

    <!-- TANDA TANGAN -->
    <div class="row mt-4">
        <div class="col-6 text-center">
            <p>Orang Tua/Wali</p>
            <br><br><br>
            <p>(....................................)</p>
        </div>
        <div class="col-6 text-center">
            <p>Bandung, <?= date('d M Y') ?></p>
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
