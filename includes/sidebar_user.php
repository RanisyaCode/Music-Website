<?php
// =====================================
// MENENTUKAN HALAMAN AKTIF
// =====================================

$halamanSekarang = basename($_SERVER['PHP_SELF']);

if (!isset($halamanAktif)) {
    $halamanAktif = match ($halamanSekarang) {
        'dashboard.php'       => 'dashboard',
        'explore.php',
        'songs.php'           => 'explore',
        'playlist.php'        => 'playlist',
        'favorites.php'       => 'favorites',
        'riwayat-putar.php'   => 'riwayat',
        'recently-played.php' => 'recently',
        'profile.php'         => 'profil',
        default               => 'dashboard'
    };
}

// =====================================
// URL DASAR
// =====================================

// Pastikan SONORA_URL sudah didefinisikan oleh header.php.
$baseUrl = defined('SONORA_URL')
    ? rtrim(SONORA_URL, '/')
    : '';

$urlUser = $baseUrl . '/user/';
$urlLogout = $baseUrl . '/auth/logout.php';
?>

<aside class="sidebar" id="sidebar">

    <!-- LOGO -->
    <a href="<?= htmlspecialchars($urlUser . 'dashboard.php', ENT_QUOTES, 'UTF-8'); ?>" class="logo-sonora">
        <div class="logo-icon">
            <i class="bi bi-soundwave"></i>
        </div>
        <span>SONORA</span>
    </a>

    <!-- MENU UTAMA -->
    <div class="judul-menu">MENU UTAMA</div>

    <nav class="daftar-menu">

        <a
            href="<?= htmlspecialchars($urlUser . 'dashboard.php', ENT_QUOTES, 'UTF-8'); ?>"
            class="tautan-menu <?= $halamanAktif === 'dashboard' ? 'aktif' : ''; ?>"
        >
            <i class="bi bi-grid-fill"></i>
            <span>Dashboard</span>
        </a>

        <a
            href="<?= htmlspecialchars($urlUser . 'explore.php', ENT_QUOTES, 'UTF-8'); ?>"
            class="tautan-menu <?= $halamanAktif === 'explore' ? 'aktif' : ''; ?>"
        >
            <i class="bi bi-compass"></i>
            <span>Jelajahi & Semua Lagu</span>
        </a>

    </nav>

    <!-- KOLEKSI SAYA -->
    <div class="judul-menu">KOLEKSI SAYA</div>

    <nav class="daftar-menu">

        <a
            href="<?= htmlspecialchars($urlUser . 'playlist.php', ENT_QUOTES, 'UTF-8'); ?>"
            class="tautan-menu <?= $halamanAktif === 'playlist' ? 'aktif' : ''; ?>"
        >
            <i class="bi bi-collection-play"></i>
            <span>Playlist</span>
        </a>

        <a
            href="<?= htmlspecialchars($urlUser . 'favorites.php', ENT_QUOTES, 'UTF-8'); ?>"
            class="tautan-menu <?= $halamanAktif === 'favorites' ? 'aktif' : ''; ?>"
        >
            <i class="bi bi-heart"></i>
            <span>Favorit</span>
        </a>

    </nav>

    <!-- AKTIVITAS MUSIK -->
    <div class="judul-menu">AKTIVITAS MUSIK</div>

    <nav class="daftar-menu">

        <a
            href="<?= htmlspecialchars($urlUser . 'riwayat-putar.php', ENT_QUOTES, 'UTF-8'); ?>"
            class="tautan-menu <?= $halamanAktif === 'riwayat' ? 'aktif' : ''; ?>"
        >
            <i class="bi bi-clock-history"></i>
            <span>Riwayat Putar</span>
        </a>

    </nav>

    <!-- AKUN -->
    <div class="judul-menu">AKUN</div>

    <nav class="daftar-menu">

        <a
            href="<?= htmlspecialchars($urlUser . 'profile.php', ENT_QUOTES, 'UTF-8'); ?>"
            class="tautan-menu <?= $halamanAktif === 'profil' ? 'aktif' : ''; ?>"
        >
            <i class="bi bi-person-circle"></i>
            <span>Profil Saya</span>
        </a>

    </nav>

    <!-- KELUAR -->
    <div class="bagian-bawah-sidebar">

        <a
            href="<?= htmlspecialchars($urlLogout, ENT_QUOTES, 'UTF-8'); ?>"
            class="tautan-menu tautan-keluar"
            id="tombolKeluar"
        >
            <i class="bi bi-box-arrow-left"></i>
            <span>Keluar</span>
        </a>

    </div>

</aside>