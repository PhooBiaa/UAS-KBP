<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$role       = $_SESSION['role'] ?? 'user';
$nama       = $_SESSION['nama'] ?? $_SESSION['username'] ?? '?';
$divisi     = $_SESSION['divisi'] ?? '';
$avatarColor= $_SESSION['avatar_color'] ?? '#4f8ef7';
$avatarImg  = $_SESSION['avatar_image'] ?? null;
$initial    = strtoupper(mb_substr($nama, 0, 1));

$currentPage = basename($_SERVER['PHP_SELF']);

$pendingCount = 0;
if ($role === 'admin') {
    require_once __DIR__ . '/class/absensi.php';
    $ab = new Absensi();
    $pendingCount = count($ab->getPending());
}
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="brand">
            <div class="brand-icon" style="background: transparent;">
                <img src="assets/logo.jpeg" alt="Logo" style="width: 100%; height: 100%; object-fit: cover; border-radius: 10px;">
            </div>
            <span class="brand-name">Ame<span>Libre</span></span>
        </div>
    </div>

    <div class="user-card">
        <div class="user-avatar" style="position:relative; overflow:hidden; background: <?= $avatarColor ?>22; color: <?= $avatarColor ?>; border: 2px solid <?= $avatarColor ?>44; <?= $avatarImg ? "background-image:url('$avatarImg'); background-size:cover; background-position:center;" : "" ?>">
            <?= $avatarImg ? '' : $initial ?>
            <form id="avatarForm" action="avatar.php" method="POST" enctype="multipart/form-data" style="position:absolute; inset:0;" title="Klik untuk ubah avatar">
                <input type="file" name="avatar" accept="image/jpeg, image/png, image/webp" onchange="document.getElementById('avatarForm').submit()" style="opacity:0; width:100%; height:100%; cursor:pointer;">
            </form>
        </div>
        <div class="user-info">
            <div class="user-name"><?= htmlspecialchars($nama) ?></div>
            <div class="user-role-badge <?= $role ?>"><?= $role === 'admin' ? 'Administrator' : 'Karyawan' ?></div>
        </div>
    </div>

    <nav class="nav-menu">
        <div class="nav-label">MENU</div>

        <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><rect x="3" y="3" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="2"/><rect x="14" y="3" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="2"/><rect x="3" y="14" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="2"/><rect x="14" y="14" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="2"/></svg>
            Dashboard
        </a>

        <a class="nav-link <?= $currentPage === 'absensi.php' ? 'active' : '' ?>" href="absensi.php">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M9 11l3 3L22 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Absensi 
        </a>

        <?php if ($role === 'admin'): ?>
        <div class="nav-label" style="margin-top: 16px;">ADMIN</div>

        <a class="nav-link <?= $currentPage === 'manajemen.php' ? 'active' : '' ?>" href="manajemen.php">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><circle cx="9" cy="7" r="4" stroke="currentColor" stroke-width="2"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            Manajemen Karyawan
        </a>

        <a class="nav-link <?= $currentPage === 'pengajuan.php' ? 'active' : '' ?>" href="pengajuan.php">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Pengajuan Izin/Sakit
            <?php if ($pendingCount > 0): ?>
            <span class="badge-count"><?= $pendingCount ?></span>
            <?php endif; ?>
        </a>

        <a class="nav-link <?= $currentPage === 'riwayat.php' ? 'active' : '' ?>" href="riwayat.php">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><polyline points="12 8 12 12 14 14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M3.05 11a9 9 0 1 0 .5-4M3 4v4h4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Riwayat Aktivitas
        </a>
        <?php endif; ?>
    </nav>

    <a class="logout-link" href="logout.php">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Keluar
    </a>
</aside>