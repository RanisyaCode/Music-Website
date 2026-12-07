<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/notifikasi.php';

$namaPengguna = $_SESSION['name'] ?? 'Pengguna';
$namaDepan = explode(' ', trim($namaPengguna))[0];

// ==============================
// MENGHITUNG KOLEKSI MUSIK USER
// ==============================

require_once __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user_id'];

// Total playlist
$totalPlaylistUser = 0;

$stmtPlaylist = $conn->prepare("
    SELECT COUNT(*) 
    FROM playlists 
    WHERE user_id = ?
");
$stmtPlaylist->execute([$userId]);

$totalPlaylistUser = (int) $stmtPlaylist->fetchColumn();


// Total lagu favorit
$totalFavoritUser = 0;

$stmtFavorit = $conn->prepare("
    SELECT COUNT(*) 
    FROM favorites 
    WHERE user_id = ?
");
$stmtFavorit->execute([$userId]);

$totalFavoritUser = (int) $stmtFavorit->fetchColumn();

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard User - SONORA</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap"
        rel="stylesheet">

    <!-- CSS User -->
    <link rel="stylesheet" href="../assets/css/user.css">
    <link rel="stylesheet" href="../assets/css/user/user.css">
</head>

<body>

    <div class="bungkus-dashboard">

        <!-- SIDEBAR -->
        <aside class="sidebar" id="sidebar">

            <a href="dashboard.php" class="logo-sonora">
                <div class="logo-icon">
                    <i class="bi bi-soundwave"></i>
                </div>
                <span>SONORA</span>
            </a>

            <div class="judul-menu">MENU UTAMA</div>

            <nav class="daftar-menu">

                <a href="dashboard.php" class="tautan-menu aktif">
                    <i class="bi bi-grid-fill"></i>
                    <span>Dashboard</span>
                </a>

                <a href="explore.php" class="tautan-menu">
                    <i class="bi bi-compass"></i>
                    <span>Jelajahi & Semua lagu</span>
                </a>

            </nav>

            <div class="judul-menu">KOLEKSI SAYA</div>

            <nav class="daftar-menu">

                <a href="playlist.php" class="tautan-menu">
                    <i class="bi bi-collection-play"></i>
                    <span>Playlist</span>
                </a>

                <a href="favorites.php" class="tautan-menu">
                    <i class="bi bi-heart"></i>
                    <span>Favorit</span>
                </a>

            </nav>

            <div class="judul-menu">AKUN</div>

            <nav class="daftar-menu">

                <a href="profile.php" class="tautan-menu">
                    <i class="bi bi-person-circle"></i>
                    <span>Profil Saya</span>
                </a>

            </nav>

            <!-- TOMBOL KELUAR -->
            <div class="bagian-bawah-sidebar">
                <a href="../auth/logout.php" class="tautan-menu tautan-keluar" id="tombolKeluar">
                    <i class="bi bi-box-arrow-left"></i>
                    <span>Keluar</span>
                </a>
            </div>

        </aside>


        <!-- KONTEN UTAMA -->
        <main class="konten-utama">

            <!-- TOPBAR -->
            <header class="bilah-atas">

                <button class="tombol-menu" id="tombolMenu">
                    <i class="bi bi-list"></i>
                </button>

                <div class="judul-halaman">
                    <span>RUANG MUSIKMU</span>
                    <h2>Dashboard</h2>
                </div>

                <a href="profile.php" class="profil-pengguna">

                    <div class="foto-pengguna">
                        <i class="bi bi-person-fill"></i>
                    </div>

                    <div class="info-pengguna">
                        <strong><?= htmlspecialchars($namaPengguna) ?></strong>
                        <span>Member SONORA</span>
                    </div>

                </a>

            </header>


            <!-- ISI DASHBOARD -->
            <div class="isi-dashboard">

                <!-- SAPAAN -->
                <section class="bagian-sapaan">

                    <div>
                        <span class="label-sapaan">SELAMAT DATANG DI SONORA</span>

                        <h1>Halo, <?= htmlspecialchars($namaDepan) ?>!</h1>

                        <p>
                            Temukan musik yang sesuai dengan suasana hatimu
                            dan nikmati setiap iramanya.
                        </p>
                    </div>

                    <div class="tanggal-sekarang">
                        <i class="bi bi-calendar3"></i>
                        <?= date('d/m/Y') ?>
                    </div>

                </section>


                <!-- BANNER UTAMA -->
                <section class="banner-utama">

                    <div class="gambar-banner">

                        <div class="lingkaran-banner lingkaran-satu"></div>
                        <div class="lingkaran-banner lingkaran-dua"></div>

                        <div class="simbol-musik">
                            <i class="bi bi-music-note-beamed"></i>
                        </div>

                        <span class="teks-gambar">SONORA MUSIC</span>

                    </div>

                    <div class="isi-banner">

                        <span class="label-banner">
                            <i class="bi bi-stars"></i>
                            TEMUKAN IRAMA FAVORITMU
                        </span>

                        <h2>
                            Feel The
                            <span>Rhythm.</span>
                        </h2>

                        <p>
                            Setiap lagu memiliki cerita.
                            Temukan musik baru dan jadikan setiap harimu
                            lebih berwarna bersama SONORA.
                        </p>

                        <a href="explore.php" class="tombol-jelajahi">
                            Jelajahi Musik
                            <i class="bi bi-arrow-up-right"></i>
                        </a>

                        <div class="penanda-banner">
                            <span></span>
                            MUSIC THAT MOVES YOU
                        </div>

                    </div>

                    <div class="hiasan-banner">♫</div>

                </section>


                <!-- AKSES CEPAT -->
                <section class="bagian-dashboard">

                    <div class="judul-bagian">
                        <div>
                            <span>AKSES MUDAH</span>
                            <h3>Jelajahi SONORA</h3>
                        </div>
                    </div>

                    <div class="kisi-akses">

                        <a href="explore.php" class="kartu-akses warna-biru">

                            <div class="ikon-akses">
                                <i class="bi bi-compass-fill"></i>
                            </div>

                            <div class="isi-kartu-akses">
                                <h4>Jelajahi</h4>
                                <p>Temukan musik baru</p>
                            </div>

                            <i class="bi bi-arrow-up-right panah-kartu"></i>

                        </a>


                        <a href="explore.php" class="kartu-akses warna-ungu">

                            <div class="ikon-akses">
                                <i class="bi bi-vinyl-fill"></i>
                            </div>

                            <div class="isi-kartu-akses">
                                <h4>Semua Lagu</h4>
                                <p>Lihat koleksi musik</p>
                            </div>

                            <i class="bi bi-arrow-up-right panah-kartu"></i>

                        </a>


                        <a href="playlist.php" class="kartu-akses warna-oranye">

                            <div class="ikon-akses">
                                <i class="bi bi-collection-play-fill"></i>
                            </div>

                            <div class="isi-kartu-akses">
                                <h4>Playlist</h4>
                                <p>Musik pilihanmu</p>
                            </div>

                            <i class="bi bi-arrow-up-right panah-kartu"></i>

                        </a>


                        <a href="favorites.php" class="kartu-akses warna-merah">

                            <div class="ikon-akses">
                                <i class="bi bi-heart-fill"></i>
                            </div>

                            <div class="isi-kartu-akses">
                                <h4>Favorit</h4>
                                <p>Lagu kesukaanmu</p>
                            </div>

                            <i class="bi bi-arrow-up-right panah-kartu"></i>

                        </a>

                    </div>

                </section>

                <!-- GRAFIK AKTIVITAS KOLEKSI -->
                <section class="bagian-dashboard bagian-grafik-user">

                    <div class="judul-bagian">
                        <div>
                            <span>RINGKASAN AKTIVITASMU</span>
                            <h3>Koleksi Musik Saya</h3>
                            <p>Lihat ringkasan playlist dan lagu favorit yang kamu simpan.</p>
                        </div>
                    </div>

                    <div class="kartu-grafik-user">

                        <div class="informasi-grafik-user">

                            <div class="item-statistik-user">
                                <div class="ikon-statistik-user ikon-playlist-user">
                                    <i class="bi bi-collection-play-fill"></i>
                                </div>

                                <div>
                                    <span>Total Playlist</span>
                                    <h3><?= number_format($totalPlaylistUser) ?></h3>
                                </div>
                            </div>

                            <div class="item-statistik-user">
                                <div class="ikon-statistik-user ikon-favorit-user">
                                    <i class="bi bi-heart-fill"></i>
                                </div>

                                <div>
                                    <span>Total Lagu Favorit</span>
                                    <h3><?= number_format($totalFavoritUser) ?></h3>
                                </div>
                            </div>

                        </div>

                        <div class="area-grafik-user">

                            <canvas
                                id="grafikKoleksiUser"
                                data-playlist="<?= (int) $totalPlaylistUser ?>"
                                data-favorit="<?= (int) $totalFavoritUser ?>"
                            ></canvas>

                        </div>

                    </div>

                </section>


                <!-- PILIHAN MOOD -->
                <section class="bagian-dashboard">

                    <div class="judul-bagian">
                        <div>
                            <span>SESUAIKAN DENGAN SUASANA HATIMU</span>
                            <h3>Pilih Mood Musikmu</h3>
                        </div>
                    </div>

                    <div class="kisi-mood">

                        <a href="explore.php" class="kartu-mood mood-happy">
                            <span class="ikon-mood">☀</span>
                            <div>
                                <h4>Happy</h4>
                                <p>Musik penuh semangat</p>
                            </div>
                        </a>

                        <a href="explore.php" class="kartu-mood mood-chill">
                            <span class="ikon-mood">
                                <i class="bi bi-moon-stars"></i>
                            </span>
                            <div>
                                <h4>Chill</h4>
                                <p>Musik santai dan tenang</p>
                            </div>
                        </a>

                        <a href="explore.php" class="kartu-mood mood-focus">
                            <span class="ikon-mood">
                                <i class="bi bi-headphones"></i>
                            </span>
                            <div>
                                <h4>Focus</h4>
                                <p>Musik untuk produktivitas</p>
                            </div>
                        </a>

                        <a href="explore.php" class="kartu-mood mood-romantic">
                            <span class="ikon-mood">
                                <i class="bi bi-heart"></i>
                            </span>
                            <div>
                                <h4>Romantic</h4>
                                <p>Musik penuh perasaan</p>
                            </div>
                        </a>

                    </div>

                </section>


                <!-- BANNER BAWAH -->
                <section class="banner-bawah">

                    <div class="ikon-banner-bawah">
                        <i class="bi bi-headphones"></i>
                    </div>

                    <div class="teks-banner-bawah">
                        <span>YOUR NEXT FAVORITE SONG IS WAITING</span>
                        <h3>Musik baru, cerita baru.</h3>
                        <p>
                            Jelajahi berbagai pilihan lagu dan temukan
                            musik yang paling cocok denganmu.
                        </p>
                    </div>

                    <a href="explore.php" class="tombol-lihat-lagu">
                        Lihat Koleksi Lagu
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </section>


                <!-- FOOTER -->
                <footer class="footer-dashboard">
                    <p>© <?= date('Y') ?> SONORA. Made for music lovers.</p>
                </footer>

            </div>

        </main>

    </div>


    <!-- OVERLAY SIDEBAR MOBILE -->
    <div class="lapisan-sidebar" id="lapisanSidebar"></div>


    <!-- SWEETALERT -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- CHART JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


    <!-- JAVASCRIPT USER -->
    <script src="../assets/js/user.js"></script>

    <!-- NOTIFIKASI AKSES -->
    <?php require_once __DIR__ . '/../includes/notifikasi.php'; ?>


</body>

</html>