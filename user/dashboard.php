
<?php
session_start();

date_default_timezone_set('Asia/Jakarta');

// ==========================================
// CEK AKSES
// ==========================================
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'user'
) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

// ==========================================
// DATA PENGGUNA
// ==========================================
$namaPengguna = $_SESSION['name'] ?? 'Pengguna';
$namaDepan = explode(' ', trim($namaPengguna))[0];
$userId = (int) $_SESSION['user_id'];

// ==========================================
// PENGATURAN HALAMAN
// ==========================================
$jenisHalaman = 'user';
$judulHalaman = 'Dashboard';
$halamanAktif = 'dashboard';

// ==========================================
// FUNGSI AMAN
// ==========================================
function amanDashboard($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// ==========================================
// TOTAL PLAYLIST
// ==========================================
$stmtPlaylist = $conn->prepare("
    SELECT COUNT(*)
    FROM playlists
    WHERE user_id = ?
");
$stmtPlaylist->execute([$userId]);
$totalPlaylistUser = (int) $stmtPlaylist->fetchColumn();

// ==========================================
// TOTAL FAVORIT
// ==========================================
$stmtFavorit = $conn->prepare("
    SELECT COUNT(*)
    FROM favorites
    WHERE user_id = ?
");
$stmtFavorit->execute([$userId]);
$totalFavoritUser = (int) $stmtFavorit->fetchColumn();

// ==========================================
// TOTAL PEMUTARAN
// ==========================================
$stmtTotalPutar = $conn->prepare("
    SELECT COUNT(*)
    FROM listening_history
    WHERE user_id = ?
");
$stmtTotalPutar->execute([$userId]);
$totalPutarUser = (int) $stmtTotalPutar->fetchColumn();

// ==========================================
// PEMUTARAN MINGGU INI
// ==========================================
$stmtPutarMingguan = $conn->prepare("
    SELECT COUNT(*)
    FROM listening_history
    WHERE user_id = ?
    AND played_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    AND played_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
");
$stmtPutarMingguan->execute([$userId]);
$totalPutarMingguan = (int) $stmtPutarMingguan->fetchColumn();

// ==========================================
// DATA AKTIVITAS 7 HARI
// ==========================================
$dataAktivitas = [];

for ($i = 6; $i >= 0; $i--) {
    $tanggal = date('Y-m-d', strtotime("-{$i} days"));

    $dataAktivitas[$tanggal] = [
        'tanggal' => $tanggal,
        'jumlah' => 0
    ];
}

$stmtAktivitas = $conn->prepare("
    SELECT
        DATE(played_at) AS tanggal,
        COUNT(*) AS jumlah
    FROM listening_history
    WHERE user_id = ?
    AND played_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    AND played_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
    GROUP BY DATE(played_at)
    ORDER BY tanggal ASC
");

$stmtAktivitas->execute([$userId]);
$hasilAktivitas = $stmtAktivitas->fetchAll(PDO::FETCH_ASSOC);

foreach ($hasilAktivitas as $baris) {
    if (isset($dataAktivitas[$baris['tanggal']])) {
        $dataAktivitas[$baris['tanggal']]['jumlah'] = (int) $baris['jumlah'];
    }
}

// ==========================================
// HARI PALING AKTIF
// ==========================================
$daftarHariLengkap = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu'
];

$hariPalingAktif = '-';
$jumlahHariAktif = 0;

foreach ($dataAktivitas as $aktivitas) {
    $nomorHari = (int) date('N', strtotime($aktivitas['tanggal']));

    if ($aktivitas['jumlah'] > $jumlahHariAktif) {
        $jumlahHariAktif = (int) $aktivitas['jumlah'];
        $hariPalingAktif = $daftarHariLengkap[$nomorHari];
    }
}

// ==========================================
// HEADER
// ==========================================
require_once __DIR__ . '/../includes/header.php';
?>

<!-- CSS KHUSUS DASHBOARD -->
<link rel="stylesheet" href="../assets/css/user/dashboard.css">
<link rel="stylesheet" href="../assets/css/user/user.css">
<link rel="stylesheet" href="../assets/css/user.css">

<div class="bungkus-dashboard">

    <!-- SIDEBAR -->
    <?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>

    <!-- KONTEN UTAMA -->
    <main class="konten-utama konten-dengan-player">

        <!-- NAVBAR -->
        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

        <div class="isi-dashboard">

            <!-- SAPAAN -->
            <section class="bagian-sapaan">
                <div>
                    <span class="label-sapaan">SELAMAT DATANG DI SONORA</span>

                    <h1>Halo, <?= amanDashboard($namaDepan) ?>!</h1>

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

            <!-- RINGKASAN AKTIVITAS -->
            <section class="bagian-dashboard bagian-aktivitas-baru">

                <div class="judul-bagian">
                    <div>
                        <span>GAMBARAN AKTIVITASMU</span>
                        <h3>Ringkasan Musik</h3>
                    </div>
                </div>

                <div class="kisi-ringkasan">

                    <div class="kartu-ringkasan">
                        <div class="ikon-ringkasan biru">
                            <i class="bi bi-play-circle-fill"></i>
                        </div>

                        <div class="isi-ringkasan">
                            <span>Total Pemutaran</span>
                            <h3><?= number_format($totalPutarUser) ?></h3>
                            <small>Seluruh lagu yang pernah diputar</small>
                        </div>
                    </div>

                    <div class="kartu-ringkasan">
                        <div class="ikon-ringkasan ungu">
                            <i class="bi bi-activity"></i>
                        </div>

                        <div class="isi-ringkasan">
                            <span>Pemutaran Minggu Ini</span>
                            <h3><?= number_format($totalPutarMingguan) ?></h3>
                            <small>Dalam 7 hari terakhir</small>
                        </div>
                    </div>

                    <div class="kartu-ringkasan">
                        <div class="ikon-ringkasan hijau">
                            <i class="bi bi-calendar-check-fill"></i>
                        </div>

                        <div class="isi-ringkasan">
                            <span>Hari Paling Aktif</span>

                            <h3 class="teks-hari-aktif">
                                <?= amanDashboard($hariPalingAktif) ?>
                            </h3>

                            <small>
                                <?= number_format($jumlahHariAktif) ?>
                                pemutaran pada hari tersebut
                            </small>
                        </div>
                    </div>

                </div>
            </section>

            <!-- KOLEKSI MUSIK -->
            <section class="bagian-dashboard bagian-grafik-user">

                <div class="judul-bagian">
                    <div>
                        <span>RINGKASAN KOLEKSI</span>
                        <h3>Koleksi Musik Saya</h3>
                        <p>
                            Lihat ringkasan playlist dan lagu favorit
                            yang kamu simpan.
                        </p>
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

                    <div class="grafik-bulet-user">
                        <div class="judul-grafik-bulet">
                            <h4>Perbandingan Koleksi</h4>
                            <span>Playlist dan lagu favorit</span>
                        </div>

                        <div class="bungkus-canvas-user">
                            <canvas
                                id="grafikKoleksiUser"
                                data-playlist="<?= $totalPlaylistUser ?>"
                                data-favorit="<?= $totalFavoritUser ?>"
                            ></canvas>
                        </div>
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

        </div>

        <!-- MINI AUDIO PLAYER & DRAWER DETAIL -->
        <?php require_once __DIR__ . '/../includes/player_user.php'; ?>

    </main>

</div>

<!-- OVERLAY SIDEBAR MOBILE -->
<div class="lapisan-sidebar" id="lapisanSidebar"></div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- JAVASCRIPT DASHBOARD -->
<script src="../assets/js/user/dashboard.js"></script>

<!-- FOOTER -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<!-- SWEETALERT -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- JAVASCRIPT USER -->
<script src="../assets/js/user.js"></script>

<!-- NOTIFIKASI -->
<?php require_once __DIR__ . '/../includes/notifikasi.php'; ?>
