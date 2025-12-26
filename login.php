<?php
require 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // SELECT user + role + siswa_id
    $stmt = $pdo->prepare("SELECT u.id, u.username, u.password, u.nama_lengkap,
                                  u.role_id, u.siswa_id, r.nama_role
                           FROM tbl_users u
                           JOIN role r ON u.role_id = r.id
                           WHERE u.username = :u AND u.aktif = 1");
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch(); // <-- AMBIL DATA DI SINI

    // sementara: cek password plain-text (bisa diganti password_verify nanti)
    if ($user && $password === $user['password']) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['nama']      = $user['nama_lengkap'];
        $_SESSION['role_id']   = $user['role_id'];
        $_SESSION['nama_role'] = $user['nama_role'];
        $_SESSION['siswa_id']  = $user['siswa_id'];

        // redirect beda role
        if ($user['nama_role'] === 'siswa') {
            header('Location: rapor_saya.php');
        } else {
            header('Location: dashboard.php');
        }
        exit;
    } else {
        $error = 'Username atau password salah';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login E-Rapor</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container d-flex justify-content-center align-items-center" style="height:100vh;">
    <div class="card shadow" style="min-width:350px;">
        <div class="card-body">
            <h4 class="mb-3 text-center">Login E-Rapor</h4>
            <?php if($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="post">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input name="password" type="password" class="form-control" required>
                </div>
                <button class="btn btn-primary w-100">Masuk</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
