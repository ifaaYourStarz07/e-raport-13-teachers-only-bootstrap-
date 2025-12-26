<?php require 'auth.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard E-Rapor</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-primary">
    <div class="container-fluid">
        <span class="navbar-brand mb-0 h1">E-Rapor</span>
        <span class="text-white">
            <?= htmlspecialchars($_SESSION['nama']) ?> (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
            | <a href="logout.php" class="text-white text-decoration-underline">Logout</a>
        </span>
    </div>
</nav>

<div class="container mt-4">
    <div class="row g-3">
        <div class="col-md-3">
            <a href="siswa_index.php" class="btn btn-outline-primary w-100">Data Siswa</a>
        </div>
        <div class="col-md-3">
            <a href="mapel_index.php" class="btn btn-outline-primary w-100">Mata Pelajaran</a>
        </div>
        <div class="col-md-3">
            <a href="nilai_input.php" class="btn btn-outline-success w-100">Input Nilai</a>
        </div>
        <div class="col-md-3">
            <a href="rapor_cetak.php" class="btn btn-outline-secondary w-100">Cetak Rapor</a>
        </div>
    </div>
</div>
</body>
</html>
