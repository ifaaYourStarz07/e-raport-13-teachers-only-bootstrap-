<?php
require 'auth.php';

// CREATE / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode   = $_POST['mode'] ?? 'add';
    $id     = (int)($_POST['id'] ?? 0);
    $kode   = trim($_POST['kode_mapel'] ?? '');
    $nama   = trim($_POST['nama_mapel'] ?? '');
    $kel    = $_POST['kelompok'] ?? 'Umum';
    $kkm    = (int)($_POST['kkm'] ?? 75);

    if ($mode === 'add') {
        $sql = "INSERT INTO mapel (kode_mapel, nama_mapel, kelompok, kkm)
                VALUES (:kode, :nama, :kelompok, :kkm)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':kode'     => $kode,
            ':nama'     => $nama,
            ':kelompok' => $kel,
            ':kkm'      => $kkm
        ]);
    } elseif ($mode === 'edit' && $id > 0) {
        $sql = "UPDATE mapel
                SET kode_mapel = :kode, nama_mapel = :nama,
                    kelompok = :kelompok, kkm = :kkm
                WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':kode'     => $kode,
            ':nama'     => $nama,
            ':kelompok' => $kel,
            ':kkm'      => $kkm,
            ':id'       => $id
        ]);
    }
    header('Location: mapel_index.php');
    exit;
}

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM mapel WHERE id = :id");
    $stmt->execute([':id' => $id]);
    header('Location: mapel_index.php');
    exit;
}

// DATA
$mapelStmt = $pdo->query("SELECT * FROM mapel ORDER BY nama_mapel");
$listMapel = $mapelStmt->fetchAll();

$editData = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM mapel WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $editData = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Mata Pelajaran - E-Rapor</title>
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
        <h4>Mata Pelajaran</h4>
        <a href="dashboard.php" class="btn btn-secondary btn-sm">Kembali</a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title mb-3">
                <?= $editData ? 'Edit Mapel' : 'Tambah Mapel' ?>
            </h5>
            <form method="post" class="row g-3">
                <input type="hidden" name="mode" value="<?= $editData ? 'edit' : 'add' ?>">
                <?php if($editData): ?>
                    <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <?php endif; ?>

                <div class="col-md-3">
                    <label class="form-label">Kode</label>
                    <input name="kode_mapel" class="form-control" required
                           value="<?= htmlspecialchars($editData['kode_mapel'] ?? '') ?>">
                </div>
                <div class="col-md-5">
                    <label class="form-label">Nama Mapel</label>
                    <input name="nama_mapel" class="form-control" required
                           value="<?= htmlspecialchars($editData['nama_mapel'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Kelompok</label>
                    <select name="kelompok" class="form-select">
                        <?php
                        $kelompokOptions = ['Umum','Peminatan','Mulok'];
                        foreach($kelompokOptions as $opt):
                        ?>
                        <option value="<?= $opt ?>"
                            <?= (isset($editData['kelompok']) && $editData['kelompok']==$opt)?'selected':''; ?>>
                            <?= $opt ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">KKM</label>
                    <input type="number" name="kkm" class="form-control" min="0" max="100" required
                           value="<?= htmlspecialchars($editData['kkm'] ?? 75) ?>">
                </div>

                <div class="col-12">
                    <button class="btn btn-primary">
                        <?= $editData ? 'Update' : 'Simpan' ?>
                    </button>
                    <?php if($editData): ?>
                        <a href="mapel_index.php" class="btn btn-outline-secondary ms-2">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="card-title mb-3">Daftar Mapel</h5>
            <div class="table-responsive">
                <table class="table table-striped table-bordered table-sm align-middle">
                    <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Kelompok</th>
                        <th>KKM</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if(!$listMapel): ?>
                        <tr><td colspan="6" class="text-center">Belum ada data</td></tr>
                    <?php else: ?>
                        <?php $no=1; foreach($listMapel as $m): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($m['kode_mapel']) ?></td>
                                <td><?= htmlspecialchars($m['nama_mapel']) ?></td>
                                <td><?= htmlspecialchars($m['kelompok']) ?></td>
                                <td><?= htmlspecialchars($m['kkm']) ?></td>
                                <td>
                                    <a href="mapel_index.php?edit=<?= $m['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="mapel_index.php?delete=<?= $m['id'] ?>"
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Hapus mapel ini?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
