
<?php
// ==========================================
// MENENTUKAN MENU SIDEBAR YANG AKTIF
// ==========================================

$halamanSekarang = basename($_SERVER['PHP_SELF']);
$folderSekarang = basename(dirname($_SERVER['PHP_SELF']));

if (!isset($halamanAktif)) {

    $halamanAktif = 'dashboard';

    if ($folderSekarang === 'songs') {
        $halamanAktif = 'lagu';

    } elseif ($folderSekarang === 'artists') {
        $halamanAktif = 'artis';

    } elseif ($folderSekarang === 'albums') {
        $halamanAktif = 'album';

    } elseif ($folderSekarang === 'users') {
        $halamanAktif = 'pengguna';

    } elseif ($halamanSekarang === 'dashboard.php') {
        $halamanAktif = 'dashboard';
    }
}
?>

<!-- SIDEBAR ADMIN -->
<aside class="sidebar" id="sidebar">

    <!-- LOGO SONORA -->
    <a href="<?= SONORA_URL; ?>/admin/dashboard.php" class="brand">
        <span class="brand-icon">
            <i class="bi bi-soundwave"></i>
        </span>

        <span>SONORA</span>
    </a>

    <!-- LABEL MENU -->
    <div class="sidebar-label">
        MENU UTAMA
    </div>

    <!-- MENU SIDEBAR -->
    <nav class="sidebar-menu">

        <!-- DASHBOARD -->
        <a
            href="<?= SONORA_URL; ?>/admin/dashboard.php"
            class="menu-link <?= $halamanAktif === 'dashboard' ? 'active' : ''; ?>"
        >
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>

        <!-- KELOLA LAGU -->
        <a
            href="<?= SONORA_URL; ?>/admin/songs/index.php"
            class="menu-link <?= $halamanAktif === 'lagu' ? 'active' : ''; ?>"
        >
            <i class="bi bi-music-note-list"></i>
            <span>Kelola Lagu</span>
        </a>

        <!-- KELOLA ARTIS -->
        <a
            href="<?= SONORA_URL; ?>/admin/artists/index.php"
            class="menu-link <?= $halamanAktif === 'artis' ? 'active' : ''; ?>"
        >
            <i class="bi bi-mic-fill"></i>
            <span>Kelola Artis</span>
        </a>

        <!-- KELOLA ALBUM -->
        <a
            href="<?= SONORA_URL; ?>/admin/albums/index.php"
            class="menu-link <?= $halamanAktif === 'album' ? 'active' : ''; ?>"
        >
            <i class="bi bi-disc-fill"></i>
            <span>Kelola Album</span>
        </a>

        <!-- DATA PENGGUNA -->
        <a
            href="<?= SONORA_URL; ?>/admin/users/index.php"
            class="menu-link <?= $halamanAktif === 'pengguna' ? 'active' : ''; ?>"
        >
            <i class="bi bi-people-fill"></i>
            <span>Data Pengguna</span>
        </a>

    </nav>

    <!-- TOMBOL KELUAR -->
    <div class="sidebar-footer">

        <a
            href="<?= SONORA_URL; ?>/auth/logout.php"
            class="menu-link logout-link"
            id="logoutButton"
        >
            <i class="bi bi-box-arrow-left"></i>
            <span>Keluar</span>
        </a>

    </div>

</aside>
