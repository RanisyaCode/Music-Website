
<?php
// Menentukan halaman yang sedang dibuka.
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

// Alamat utama halaman user.
$urlUser = (defined('SONORA_URL') ? SONORA_URL : '') . '/user/';
?>

<aside class="sidebar" id="sidebar">

    <!-- LOGO -->
    <a href="<?= $urlUser; ?>dashboard.php" class="logo-sonora">
        <div class="logo-icon">
            <i class="bi bi-soundwave"></i>
        </div>
        <span>SONORA</span>
    </a>

    <!-- MENU UTAMA -->
    <div class="judul-menu">MENU UTAMA</div>

    <nav class="daftar-menu">

        <a
            href="<?= $urlUser; ?>dashboard.php"
            class="tautan-menu <?= $halamanAktif === 'dashboard' ? 'aktif' : ''; ?>"
        >
            <i class="bi bi-grid-fill"></i>
            <span>Dashboard</span>
        </a>

        <a
            href="<?= $urlUser; ?>explore.php"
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
            href="<?= $urlUser; ?>playlist.php"
            class="tautan-menu <?= $halamanAktif === 'playlist' ? 'aktif' : ''; ?>"
        >
            <i class="bi bi-collection-play"></i>
            <span>Playlist</span>
        </a>

        <a
            href="<?= $urlUser; ?>favorites.php"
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
            href="<?= $urlUser; ?>riwayat-putar.php"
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
            href="<?= $urlUser; ?>profile.php"
            class="tautan-menu <?= $halamanAktif === 'profil' ? 'aktif' : ''; ?>"
        >
            <i class="bi bi-person-circle"></i>
            <span>Profil Saya</span>
        </a>

    </nav>

    <!-- KELUAR -->
    <div class="bagian-bawah-sidebar">

        <a
            href="<?= defined('SONORA_URL') ? SONORA_URL : ''; ?>/auth/logout.php"
            class="tautan-menu tautan-keluar"
            id="tombolKeluar"
        >
            <i class="bi bi-box-arrow-left"></i>
            <span>Keluar</span>
        </a>

    </div>

</aside>
