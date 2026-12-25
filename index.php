<?php
session_start();

require_once "config/database.php";

// Arahkan pengguna yang sudah login ke halaman sesuai role
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? '';

    if ($role === 'admin') {
        header("Location: admin/dashboard.php");
        exit;
    } elseif ($role === 'artist') {
        header("Location: artist/dashboard.php");
        exit;
    } elseif ($role === 'user') {
        header("Location: user/index.php");
        exit;
    }
}

// Mengamankan output
function aman($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Format durasi lagu
function formatDurasi($durasi)
{
    if (!is_numeric($durasi)) {
        return $durasi ?: '-';
    }

    $durasi = (int) $durasi;
    return floor($durasi / 60) . ':' . str_pad($durasi % 60, 2, '0', STR_PAD_LEFT);
}

// Menentukan lokasi gambar cover
function lokasiCover($cover)
{
    if (empty($cover)) {
        return '';
    }

    if (
        str_starts_with($cover, 'http://') ||
        str_starts_with($cover, 'https://') ||
        str_starts_with($cover, '../') ||
        str_starts_with($cover, 'assets/')
    ) {
        return $cover;
    }

    return 'assets/images/' . ltrim($cover, '/');
}

// Mengambil lagu terbaru
$daftarLagu = [];

try {
    $queryLagu = $conn->prepare("
        SELECT
            songs.id,
            songs.title,
            songs.cover_image,
            songs.duration,
            artists.artist_name,
            albums.album_name
        FROM songs
        LEFT JOIN artists ON songs.artist_id = artists.id
        LEFT JOIN albums ON songs.album_id = albums.id
        ORDER BY songs.id DESC
        LIMIT 6
    ");

    $queryLagu->execute();
    $daftarLagu = $queryLagu->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $daftarLagu = [];
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SONORA - Temukan Musik Favoritmu</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap"
        rel="stylesheet">

    <!-- CSS Landing Page -->
    <link rel="stylesheet" href="assets/css/landing.css">
</head>

<body class="splash-active">

    <!-- SPLASH SCREEN SONORA -->
    <div id="sonoraSplash">
        <div class="splash-content">

            <div class="splash-logo">
                <i class="bi bi-soundwave"></i>
            </div>

            <h1>SONORA</h1>

            <p>FEEL THE MUSIC</p>

            <div class="splash-equalizer">
                <span></span>
                <span></span>
                <span></span>
                <span></span>
                <span></span>
                <span></span>
                <span></span>
            </div>

        </div>
    </div>

    <!-- ==============================
     NAVBAR
    ============================== -->

    <nav class="navbar navbar-expand-lg navbar-dark navbar-sonora fixed-top">
        <div class="container">

            <a class="navbar-brand" href="#beranda">
                <i class="bi bi-soundwave"></i>
                SONORA
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu"
                aria-controls="navbarMenu" aria-expanded="false" aria-label="Buka navigasi">

                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarMenu">

                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link aktif" href="#beranda">Beranda</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="#musik">Jelajahi Musik</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="#fitur">Fitur</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="#tentang">Tentang Kami</a>
                    </li>
                </ul>

                <div class="navbar-buttons">
                    <a href="auth/login.php" class="btn-login">Masuk</a>
                    <a href="auth/register.php" class="btn-register">Daftar</a>
                </div>

            </div>
        </div>
    </nav>


    <!-- ==============================
     HERO SECTION
============================== -->

    <section class="hero-section" id="beranda">

        <!-- Cahaya latar -->
        <div class="hero-bg-circle circle-one"></div>
        <div class="hero-bg-circle circle-two"></div>
        <div class="hero-bg-circle circle-three"></div>

        <div class="container">
            <div class="row align-items-center">

                <!-- Teks Hero -->
                <div class="col-lg-6 hero-content">

                    <div class="hero-label">
                        <span class="pulse-dot"></span>
                        TEMUKAN IRAMA FAVORITMU
                    </div>

                    <h1>
                        Musik untuk
                        <span>Setiap Cerita.</span>
                    </h1>

                    <p>
                        Temukan berbagai lagu favoritmu, jelajahi genre musik,
                        dan nikmati pengalaman mendengarkan musik yang lebih
                        menyenangkan bersama SONORA.
                    </p>

                    <div class="hero-buttons">

                        <a href="auth/register.php" class="btn-primary-custom">
                            Mulai Sekarang
                            <i class="bi bi-arrow-up-right"></i>
                        </a>

                        <a href="#musik" class="btn-secondary-custom">
                            Jelajahi Musik
                        </a>

                    </div>

                    <div class="hero-stats">

                        <div class="stat-item">
                            <h3 data-target="100" data-suffix="+">100+</h3>
                            <p>Koleksi Lagu</p>
                        </div>

                        <div class="stat-divider"></div>

                        <div class="stat-item">
                            <h3 data-target="10" data-suffix="+">10+</h3>
                            <p>Genre Musik</p>
                        </div>

                        <div class="stat-divider"></div>

                        <div class="stat-item">
                            <h3 data-target="24" data-suffix="/7">24/7</h3>
                            <p>Temani Harimu</p>
                        </div>

                    </div>

                </div>


                <!-- Visual Musik -->
                <div class="col-lg-6 hero-visual">

                    <div class="music-orb">

                        <!-- Lingkaran dekorasi -->
                        <div class="orb-ring ring-one"></div>
                        <div class="orb-ring ring-two"></div>
                        <div class="orb-ring ring-three"></div>

                        <!-- Piringan hitam -->
                        <div class="vinyl">
                            <div class="vinyl-center">
                                <i class="bi bi-music-note-beamed"></i>
                            </div>
                        </div>

                        <!-- Kartu bagian atas -->
                        <div class="floating-card card-top">
                            <i class="bi bi-headphones"></i>

                            <div>
                                <strong>Waktunya Musik</strong>
                                <small>Putar suasana hatimu</small>
                            </div>
                        </div>

                        <!-- Kartu bagian bawah -->
                        <div class="floating-card card-bottom">

                            <div class="equalizer">
                                <span></span>
                                <span></span>
                                <span></span>
                                <span></span>
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>

                            <div>
                                <strong>Musik Tanpa Batas</strong>
                                <small>Nikmati setiap irama</small>
                            </div>

                        </div>

                    </div>

                </div>

            </div>
        </div>
    </section>


    <!-- ==============================
     JELAJAHI MUSIK
============================== -->

    <section class="musik-section section-padding" id="musik">

        <div class="container">

            <div class="section-heading reveal">

                <div>
                    <span class="section-label">JELAJAHI DUNIA MUSIK</span>

                    <h2>
                        Temukan Musik
                        <span>Favoritmu.</span>
                    </h2>
                </div>

                <p>
                    Nikmati berbagai pilihan lagu dan temukan
                    musik yang cocok untuk setiap suasana.
                </p>

            </div>


            <!-- Daftar Lagu -->
            <div class="row g-4">

                <?php if (!empty($daftarLagu)): ?>

                <?php foreach ($daftarLagu as $index => $lagu): ?>

                <div class="col-md-6 col-lg-4 reveal">

                    <div class="kartu-lagu">

                        <div class="kartu-lagu-cover">

                            <?php if (!empty($lagu['cover_image'])): ?>

                            <img src="<?= aman(lokasiCover($lagu['cover_image'])); ?>"
                                alt="<?= aman($lagu['title']); ?>"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">

                            <div class="cover-kosong">
                                <i class="bi bi-music-note-beamed"></i>
                            </div>

                            <?php else: ?>

                            <div class="cover-kosong">
                                <i class="bi bi-music-note-beamed"></i>
                            </div>

                            <?php endif; ?>

                            <div class="cover-overlay">
                                <i class="bi bi-play-fill"></i>
                            </div>

                        </div>

                        <div class="kartu-lagu-info">

                            <div>
                                <h3><?= aman($lagu['title']); ?></h3>

                                <p>
                                    <?= aman($lagu['artist_name'] ?? 'Artis tidak diketahui'); ?>
                                </p>
                            </div>

                            <span class="durasi-lagu">
                                <?= aman(formatDurasi($lagu['duration'])); ?>
                            </span>

                        </div>

                        <?php if (!empty($lagu['album_name'])): ?>
                        <div class="nama-album">
                            <i class="bi bi-disc"></i>
                            <?= aman($lagu['album_name']); ?>
                        </div>
                        <?php endif; ?>

                    </div>

                </div>

                <?php endforeach; ?>

                <?php else: ?>

                <div class="col-12">
                    <div class="musik-kosong reveal">
                        <i class="bi bi-music-note-list"></i>
                        <h3>Belum Ada Lagu</h3>
                        <p>
                            Koleksi musik akan muncul di sini
                            setelah lagu ditambahkan.
                        </p>
                    </div>
                </div>

                <?php endif; ?>

            </div>

            <div class="text-center mt-5 reveal">
                <a href="auth/login.php" class="btn-secondary-custom">
                    Jelajahi Semua Musik
                    <i class="bi bi-arrow-up-right"></i>
                </a>
            </div>

        </div>
    </section>


    <!-- ==============================
     FITUR SONORA
============================== -->

    <section class="fitur-section section-padding" id="fitur">

        <div class="container">

            <div class="section-heading-center text-center reveal">

                <span class="section-label">KENAPA SONORA?</span>

                <h2>
                    Pengalaman Musik yang
                    <span>Lebih Seru.</span>
                </h2>

                <p>
                    Semua yang kamu butuhkan untuk menikmati musik
                    dalam satu tempat.
                </p>

            </div>


            <div class="row g-4">

                <div class="col-md-4 reveal">
                    <div class="feature-card">

                        <div class="feature-icon">
                            <i class="bi bi-headphones"></i>
                        </div>

                        <h3>Dengarkan Musik</h3>

                        <p>
                            Nikmati koleksi lagu dari berbagai genre
                            sesuai dengan selera musikmu.
                        </p>

                    </div>
                </div>


                <div class="col-md-4 reveal">
                    <div class="feature-card">

                        <div class="feature-icon">
                            <i class="bi bi-music-note-list"></i>
                        </div>

                        <h3>Buat Playlist</h3>

                        <p>
                            Kumpulkan lagu-lagu favoritmu dalam
                            playlist yang dapat kamu buat sendiri.
                        </p>

                    </div>
                </div>


                <div class="col-md-4 reveal">
                    <div class="feature-card">

                        <div class="feature-icon">
                            <i class="bi bi-heart"></i>
                        </div>

                        <h3>Lagu Favorit</h3>

                        <p>
                            Simpan lagu kesukaanmu agar lebih mudah
                            ditemukan dan didengarkan kembali.
                        </p>

                    </div>
                </div>

            </div>

        </div>
    </section>


    <!-- ==============================
     TENTANG SONORA
============================== -->

    <section class="tentang-section section-padding" id="tentang">

        <div class="container">

            <div class="row align-items-center g-5">

                <div class="col-lg-6 reveal">

                    <div class="tentang-visual">

                        <div class="tentang-lingkaran lingkaran-satu"></div>
                        <div class="tentang-lingkaran lingkaran-dua"></div>

                        <div class="tentang-icon">
                            <i class="bi bi-soundwave"></i>
                        </div>

                        <div class="tentang-teks">
                            <span>YOUR MUSIC</span>
                            <strong>YOUR STORY</strong>
                        </div>

                    </div>

                </div>


                <div class="col-lg-6 reveal">

                    <span class="section-label">TENTANG SONORA</span>

                    <h2>
                        Setiap Musik Punya
                        <span>Cerita.</span>
                    </h2>

                    <p>
                        SONORA merupakan platform musik yang hadir
                        untuk memberikan pengalaman menikmati musik
                        dengan cara yang lebih mudah dan menyenangkan.
                    </p>

                    <p>
                        Jelajahi berbagai lagu, temukan artis favorit,
                        simpan musik kesukaan, dan buat playlist
                        sesuai dengan suasana hatimu.
                    </p>

                    <a href="auth/register.php" class="btn-primary-custom">
                        Bergabung dengan SONORA
                        <i class="bi bi-arrow-up-right"></i>
                    </a>

                </div>

            </div>

        </div>
    </section>


    <!-- ==============================
     CTA
============================== -->

    <section class="cta-section">

        <div class="container">

            <div class="cta-content reveal">

                <div class="cta-decoration">
                    <i class="bi bi-soundwave"></i>
                </div>

                <span class="section-label">
                    MULAI PERJALANAN MUSIKMU
                </span>

                <h2>
                    Setiap Hari Punya
                    <span>Irama Sendiri.</span>
                </h2>

                <p>
                    Bergabunglah bersama SONORA dan temukan
                    pengalaman musik yang lebih menyenangkan.
                </p>

                <a href="auth/register.php" class="btn-primary-custom">
                    Daftar Sekarang
                    <i class="bi bi-arrow-up-right"></i>
                </a>

            </div>

        </div>
    </section>


    <!-- ==============================
     FOOTER
============================== -->

    <footer class="footer">

        <div class="container">

            <div class="footer-content">

                <div class="footer-brand">

                    <a href="#beranda" class="navbar-brand">
                        <i class="bi bi-soundwave"></i>
                        SONORA
                    </a>

                    <p>
                        Temukan musik favoritmu dan nikmati
                        setiap irama dalam hidupmu.
                    </p>

                </div>


                <div class="footer-links">
                    <a href="#beranda">Beranda</a>
                    <a href="#musik">Jelajahi Musik</a>
                    <a href="#fitur">Fitur</a>
                    <a href="#tentang">Tentang Kami</a>
                </div>

            </div>


            <div class="footer-bottom">

                <p>© 2026 SONORA. Semua Hak Dilindungi.</p>

                <p>
                    Dibuat dengan
                    <i class="bi bi-heart-fill"></i>
                    untuk pecinta musik.
                </p>

            </div>

        </div>

    </footer>


    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- JavaScript Landing Page -->
    <script src="assets/js/landing.js"></script>

</body>

</html>