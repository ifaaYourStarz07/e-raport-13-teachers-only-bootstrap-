<?php
require 'auth.php'; // sudah include config.php & session

// === HANDLE CREATE / UPDATE (tetap sama) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode   = $_POST['mode'] ?? 'add';
    $nis    = trim($_POST['nis'] ?? '');
    $nisn   = trim($_POST['nisn'] ?? '');
    $nama   = trim($_POST['nama'] ?? '');
    $jk     = $_POST['jk'] ?? 'L';
    $kelas  = (int)($_POST['kelas_id'] ?? 0);
    $alamat = trim($_POST['alamat'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);

    if ($mode === 'add') {
        $sql = "INSERT INTO tbl_siswa (nis, nisn, nama, jk, kelas_id, alamat, tahun_masuk, aktif)
                VALUES (:nis, :nisn, :nama, :jk, :kelas_id, :alamat, YEAR(CURDATE()), 1)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':nis'      => $nis,
            ':nisn'     => $nisn,
            ':nama'     => $nama,
            ':jk'       => $jk,
            ':kelas_id' => $kelas ?: null,
            ':alamat'   => $alamat
        ]);
    } elseif ($mode === 'edit' && $id > 0) {
        $sql = "UPDATE tbl_siswa 
                SET nis = :nis, nisn = :nisn, nama = :nama, jk = :jk, 
                    kelas_id = :kelas_id, alamat = :alamat
                WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':nis'      => $nis,
            ':nisn'     => $nisn,
            ':nama'     => $nama,
            ':jk'       => $jk,
            ':kelas_id' => $kelas ?: null,
            ':alamat'   => $alamat,
            ':id'       => $id
        ]);
    }

    header('Location: siswa_index.php');
    exit;
}

// === HANDLE DELETE (tetap sama) ===
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM tbl_siswa WHERE id = :id");
    $stmt->execute([':id' => $id]);
    header('Location: siswa_index.php');
    exit;
}

// === DATA KELAS UNTUK DROPDOWN ===
$kelasStmt = $pdo->query("SELECT id, nama_kelas FROM tbl_kelas ORDER BY tingkat, nama_kelas");
$listKelas = $kelasStmt->fetchAll();

// === BACA FILTER KELAS DARI GET ===
$filterKelas = isset($_GET['filter_kelas']) ? (int)$_GET['filter_kelas'] : 0;

// === DATA SISWA (PAKAI FILTER KELAS JIKA ADA) ===
if ($filterKelas > 0) {
    $siswaStmt = $pdo->prepare(
        "SELECT s.*, k.nama_kelas 
         FROM tbl_siswa s 
         LEFT JOIN tbl_kelas k ON s.kelas_id = k.id
         WHERE s.kelas_id = :k
         ORDER BY s.nama"
    );
    $siswaStmt->execute([':k' => $filterKelas]);
    $listSiswa = $siswaStmt->fetchAll();
} else {
    $siswaStmt = $pdo->query(
        "SELECT s.*, k.nama_kelas 
         FROM tbl_siswa s 
         LEFT JOIN tbl_kelas k ON s.kelas_id = k.id
         ORDER BY s.nama"
    );
    $listSiswa = $siswaStmt->fetchAll();
}

// === DATA UNTUK EDIT (tetap) ===
$editData = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM tbl_siswa WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $editData = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Data Siswa - E-Rapor</title>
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
        <h4>Data Siswa</h4>
        <a href="dashboard.php" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    <!-- FORM TAMBAH / EDIT -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title mb-3">
                <?= $editData ? 'Edit Siswa' : 'Tambah Siswa' ?>
            </h5>
            <form method="post" class="row g-3">
                <input type="hidden" name="mode" value="<?= $editData ? 'edit' : 'add' ?>">
                <?php if($editData): ?>
                    <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <?php endif; ?>

                <div class="col-md-3">
                    <label class="form-label">NIS</label>
                    <input name="nis" class="form-control" required
                           value="<?= htmlspecialchars($editData['nis'] ?? '') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">NISN</label>
                    <input name="nisn" class="form-control"
                           value="<?= htmlspecialchars($editData['nisn'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nama Lengkap</label>
                    <input name="nama" class="form-control" required
                           value="<?= htmlspecialchars($editData['nama'] ?? '') ?>">
                </div>

                <div class="col-md-2">
                    <label class="form-label">JK</label>
                    <select name="jk" class="form-select" required>
                        <option value="L" <?= (isset($editData['jk']) && $editData['jk']=='L')?'selected':''; ?>>Laki‑laki</option>
                        <option value="P" <?= (isset($editData['jk']) && $editData['jk']=='P')?'selected':''; ?>>Perempuan</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kelas</label>
                    <select name="kelas_id" class="form-select">
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach($listKelas as $k): ?>
                            <option value="<?= $k['id'] ?>"
                                <?= (isset($editData['kelas_id']) && $editData['kelas_id']==$k['id'])?'selected':''; ?>>
                                <?= htmlspecialchars($k['nama_kelas']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Alamat</label>
                    <input name="alamat" class="form-control"
                           value="<?= htmlspecialchars($editData['alamat'] ?? '') ?>">
                </div>

                <div class="col-12">
                    <button class="btn btn-primary">
                        <?= $editData ? 'Update' : 'Simpan' ?>
                    </button>
                    <?php if($editData): ?>
                        <a href="siswa_index.php" class="btn btn-outline-secondary ms-2">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>


        <!-- FILTER KELAS -->
    <div class="card mb-3">
        <div class="card-body">
            <form class="row g-2" method="get">
                <div class="col-md-4">
                    <label class="form-label">Filter Kelas</label>
                    <select name="filter_kelas" class="form-select" onchange="this.form.submit()">
                        <option value="0">Semua Kelas</option>
                        <?php foreach($listKelas as $k): ?>
                            <option value="<?= $k['id'] ?>"
                                <?= $filterKelas == $k['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['nama_kelas']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <a href="siswa_index.php" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>



    <!-- TABEL LIST SISWA -->
    
</body>
</html>
