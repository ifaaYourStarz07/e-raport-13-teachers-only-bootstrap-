<?php
require 'auth.php';

// ambil data dropdown
$taStmt = $pdo->query("SELECT * FROM tahun_ajaran ORDER BY id DESC");
$tahunAjar = $taStmt->fetchAll();

$kelasStmt = $pdo->query("SELECT * FROM tbl_kelas ORDER BY tingkat, nama_kelas");
$listKelas = $kelasStmt->fetchAll();

$mapelStmt = $pdo->query("SELECT * FROM mapel ORDER BY nama_mapel");
$listMapel = $mapelStmt->fetchAll();

// filter siswa by kelas (optional)
$kelasFilter = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
if ($kelasFilter > 0) {
    $siswaStmt = $pdo->prepare("SELECT * FROM tbl_siswa WHERE kelas_id = :k ORDER BY nama");
    $siswaStmt->execute([':k' => $kelasFilter]);
} else {
    $siswaStmt = $pdo->query("SELECT * FROM tbl_siswa ORDER BY nama");
}
$listSiswa = $siswaStmt->fetchAll();

// SIMPAN NILAI
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siswa_id       = (int)$_POST['siswa_id'];
    $mapel_id       = (int)$_POST['mapel_id'];
    $ta_id          = (int)$_POST['tahun_ajaran_id'];
    $pengetahuan    = (float)$_POST['pengetahuan'];
    $keterampilan   = (float)$_POST['keterampilan'];
    $desk_p         = trim($_POST['deskripsi_pengetahuan'] ?? '');
    $desk_k         = trim($_POST['deskripsi_keterampilan'] ?? '');
    $guru_id        = null; // opsional: bisa di-link ke user guru aktif

    // cek apakah sudah ada (unique siswa-mapel-TA)
    $cek = $pdo->prepare("SELECT id FROM nilai 
                          WHERE siswa_id = :s AND mapel_id = :m AND tahun_ajaran_id = :t");
    $cek->execute([':s'=>$siswa_id, ':m'=>$mapel_id, ':t'=>$ta_id]);
    $ada = $cek->fetch();

    if ($ada) {
        $sql = "UPDATE nilai 
                SET pengetahuan = :p, keterampilan = :k,
                    deskripsi_pengetahuan = :dp, deskripsi_keterampilan = :dk,
                    guru_id = :g
                WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':p'  => $pengetahuan,
            ':k'  => $keterampilan,
            ':dp' => $desk_p,
            ':dk' => $desk_k,
            ':g'  => $guru_id,
            ':id' => $ada['id']
        ]);
        $msg = 'Nilai diperbarui.';
    } else {
        $sql = "INSERT INTO nilai 
                (siswa_id, mapel_id, tahun_ajaran_id, guru_id, 
                 pengetahuan, keterampilan, deskripsi_pengetahuan, deskripsi_keterampilan)
                VALUES
                (:siswa, :mapel, :ta, :guru, :p, :k, :dp, :dk)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':siswa' => $siswa_id,
            ':mapel' => $mapel_id,
            ':ta'    => $ta_id,
            ':guru'  => $guru_id,
            ':p'     => $pengetahuan,
            ':k'     => $keterampilan,
            ':dp'    => $desk_p,
            ':dk'    => $desk_k
        ]);
        $msg = 'Nilai disimpan.';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Input Nilai - E-Rapor</title>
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
        <h4>Input Nilai</h4>
        <a href="dashboard.php" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    <?php if($msg): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- FILTER KELAS -->
    <form class="row g-2 mb-3" method="get">
        <div class="col-md-3">
            <label class="form-label">Filter Kelas</label>
            <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                <option value="">Semua Kelas</option>
                <?php foreach($listKelas as $k): ?>
                    <option value="<?= $k['id'] ?>" <?= $kelasFilter==$k['id']?'selected':''; ?>>
                        <?= htmlspecialchars($k['nama_kelas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <div class="card">
        <div class="card-body">
            <form method="post" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Tahun Ajaran</label>
                    <select name="tahun_ajaran_id" class="form-select" required>
                        <?php foreach($tahunAjar as $ta): ?>
                            <option value="<?= $ta['id'] ?>" <?= $ta['aktif']?'selected':''; ?>>
                                <?= htmlspecialchars($ta['tahun'].' - '.$ta['semester']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Siswa</label>
                    <select name="siswa_id" class="form-select" required>
                        <option value="">Pilih Siswa</option>
                        <?php foreach($listSiswa as $s): ?>
                            <option value="<?= $s['id'] ?>">
                                <?= htmlspecialchars($s['nama'].' ('.$s['nis'].')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Mata Pelajaran</label>
                    <select name="mapel_id" class="form-select" required>
                        <?php foreach($listMapel as $m): ?>
                            <option value="<?= $m['id'] ?>">
                                <?= htmlspecialchars($m['nama_mapel']) ?> (KKM: <?= $m['kkm'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Nilai Pengetahuan</label>
                    <input type="number" step="0.01" min="0" max="100"
                           name="pengetahuan" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Nilai Keterampilan</label>
                    <input type="number" step="0.01" min="0" max="100"
                           name="keterampilan" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Deskripsi Pengetahuan</label>
                    <input name="deskripsi_pengetahuan" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Deskripsi Keterampilan</label>
                    <input name="deskripsi_keterampilan" class="form-control">
                </div>

                <div class="col-12">
                    <button class="btn btn-success">Simpan / Update Nilai</button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>
