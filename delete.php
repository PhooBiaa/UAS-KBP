<?php
require_once 'class/akun.php';
require_once 'class/absensi.php';

$akun = new Akun();
$akun->cekLogin();
if ($_SESSION['role'] !== 'admin') { header("Location: index.php"); exit; }

$id = (int)($_GET['id'] ?? 0);
$ab = new Absensi();

if ($id > 0 && $ab->deleteData($id)) {
    header("Location: manajemen.php?deleted=1");
} else {
    header("Location: manajemen.php?err=1");
}
exit;
