<?php
// auth.php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// contoh pembatasan role (kalau mau nanti):
// if (!in_array($_SESSION['nama_role'], ['admin','wali_kelas'])) {
//     die('Akses ditolak');
// }
