<?php
$halamanAktif = $halamanAktif ?? 'dashboard';
?>

<aside class="sidebar" id="sidebar">

    <!-- Logo -->
    <div class="brand">
        <a href="<?= SONORA_URL; ?>/user/dashboard.php">
            <div class="brand-icon">
                <i class="bi bi-soundwave"></i>
            </div>

            <span>SONORA</span>
        </a>
    </div>

    <!-- Label Menu -->
    <div class="sidebar-label">
        MENU UTAMA
    </div>

    <!-- Daftar Menu -->
    <nav class="sidebar-menu">

        <a href="<?= SONORA_URL; ?>/user/dashboard.php"
           class="menu-link <?= $halamanAktif === 'dashboard' ? 'active' : ''; ?>">
            <i class="bi bi-grid"></i>
            <span>Dashboard</span>
        </a>

        <a href="<?= SONORA_URL; ?>/user/explore.php"
           class="menu-link <?= $halamanAktif === 'explore' ? 'active' : ''; ?>">
            <i class="bi bi-compass"></i>
            <span>Jelajahi Musik</span>
        </a>

        <a href="<?= SONORA_URL; ?>/user/songs.php"
           class="menu-link <?= $halamanAktif === 'lagu' ? 'active' : ''; ?>">
            <i class="bi bi-music-note-list"></i>
            <span>Daftar Lagu</span>
        </a>

        <a href="<?= SONORA_URL; ?>/user/playlist.php"
           class="menu-link <?= $halamanAktif === 'playlist' ? 'active' : ''; ?>">
            <i class="bi bi-music-player"></i>
            <span>Playlist Saya</span>
        </a>

        <a href="<?= SONORA_URL; ?>/user/favorites.php"
           class="menu-link <?= $halamanAktif === 'favorites' ? 'active' : ''; ?>">
            <i class="bi bi-heart"></i>
            <span>Lagu Favorit</span>
        </a>

        <a href="<?= SONORA_URL; ?>/user/profile.php"
           class="menu-link <?= $halamanAktif === 'profile' ? 'active' : ''; ?>">
            <i class="bi bi-person"></i>
            <span>Profil Saya</span>
        </a>

    </nav>

    <!-- Bagian Bawah -->
    <div class="sidebar-footer">
        <a href="<?= SONORA_URL; ?>/auth/logout.php" class="menu-link tombol-keluar">
            <i class="bi bi-box-arrow-left"></i>
            <span>Keluar</span>
        </a>
    </div>

</aside>