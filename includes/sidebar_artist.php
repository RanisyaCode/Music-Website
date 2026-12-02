
<?php

$jalurArtis = (
    str_contains($_SERVER['SCRIPT_NAME'], '/artist/songs/') ||
    str_contains($_SERVER['SCRIPT_NAME'], '/artist/albums/')
) ? '../' : '';

?>

<aside class="sidebar" id="sidebar">

    <!-- BRAND -->
    <a href="<?= $jalurArtis ?>../index.php" class="brand">

        <span class="brand-icon">
            <i class="bi bi-soundwave"></i>
        </span>

        <span>SONORA</span>

    </a>

    <div class="sidebar-label">
        MENU ARTIS
    </div>

    <nav class="sidebar-menu">

        <!-- DASHBOARD -->
        <a
            href="<?= $jalurArtis ?>dashboard.php"
            class="menu-link <?= ($menuAktif ?? '') === 'dashboard' ? 'active' : '' ?>"
        >
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>

        <!-- KELOLA LAGU -->
        <a
            href="<?= $jalurArtis ?>songs/index.php"
            class="menu-link <?= ($menuAktif ?? '') === 'lagu' ? 'active' : '' ?>"
        >
            <i class="bi bi-music-note-list"></i>
            <span>Kelola Lagu</span>
        </a>

        <!-- ALBUM SAYA -->
        <a
            href="<?= $jalurArtis ?>albums/index.php"
            class="menu-link <?= ($menuAktif ?? '') === 'album' ? 'active' : '' ?>"
        >
            <i class="bi bi-disc"></i>
            <span>Album Saya</span>
        </a>

        <!-- PROFIL ARTIS -->
        <a
            href="<?= $jalurArtis ?>profile.php"
            class="menu-link <?= ($menuAktif ?? '') === 'profil' ? 'active' : '' ?>"
        >
            <i class="bi bi-person-circle"></i>
            <span>Profil Artis</span>
        </a>

    </nav>

    <!-- LOGOUT -->
    <div class="sidebar-footer">

        <a
            href="<?= $jalurArtis ?>../auth/logout.php"
            class="menu-link logout-link"
            id="logoutButton"
        >
            <i class="bi bi-box-arrow-left"></i>
            <span>Keluar</span>
        </a>

    </div>

</aside>
