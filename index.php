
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
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top">
    <div class="container">

        <a class="navbar-brand" href="#home">
            <i class="bi bi-soundwave"></i> SONORA
        </a>

        <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">

            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link" href="#home">Beranda</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#explore">Jelajahi Musik</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#features">Fitur</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#about">Tentang Kami</a>
                </li>
            </ul>

            <div class="navbar-buttons">
                <a href="auth/login.php" class="btn-login">Masuk</a>
                <a href="auth/register.php" class="btn-register">Daftar</a>
            </div>

        </div>
    </div>
</nav>


<!-- HERO SECTION -->
<section class="hero-section" id="home">

    <div class="hero-bg-circle circle-one"></div>
    <div class="hero-bg-circle circle-two"></div>

    <div class="container">
        <div class="row align-items-center">

            <!-- HERO TEXT -->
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

                    <a href="#explore" class="btn-secondary-custom">
                        Jelajahi Musik
                    </a>
                </div>

                <div class="hero-stats">

                    <div>
                        <h3>100+</h3>
                        <p>Koleksi Lagu</p>
                    </div>

                    <div class="stat-divider"></div>

                    <div>
                        <h3>10+</h3>
                        <p>Genre Musik</p>
                    </div>

                    <div class="stat-divider"></div>

                    <div>
                        <h3>24/7</h3>
                        <p>Temani Harimu</p>
                    </div>

                </div>

            </div>


            <!-- HERO VISUAL -->
            <div class="col-lg-6 hero-visual">

                <div class="music-orb">

                    <div class="orb-ring ring-one"></div>
                    <div class="orb-ring ring-two"></div>

                    <div class="vinyl">
                        <div class="vinyl-center">
                            <i class="bi bi-music-note-beamed"></i>
                        </div>
                    </div>

                    <div class="floating-card card-top">
                        <i class="bi bi-headphones"></i>
                        <div>
                            <strong>Waktunya Musik</strong>
                            <small>Putar suasana hatimu</small>
                        </div>
                    </div>

                    <div class="floating-card card-bottom">
                        <div class="equalizer">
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


<!-- EXPLORE SECTION -->
<section class="explore-section section-padding" id="explore">

    <div class="container">

        <div class="section-heading reveal">

            <div>
                <span class="section-label">JELAJAHI DUNIA MUSIK</span>
                <h2>Temukan Musik <span>Favoritmu.</span></h2>
            </div>

            <p>
                Berbagai pilihan genre musik untuk menemani
                setiap suasana dan aktivitasmu.
            </p>

        </div>


        <div class="row g-4">

            <!-- CARD 1 -->
            <div class="col-md-4 reveal">

                <div class="genre-card genre-pop">

                    <div class="genre-icon">
                        <i class="bi bi-stars"></i>
                    </div>

                    <span>01 / POPULER</span>

                    <h3>Pop</h3>

                    <p>
                        Nikmati lagu-lagu populer dengan irama
                        yang menyenangkan dan mudah diingat.
                    </p>

                    <a href="auth/login.php">
                        Jelajahi Lagu
                        <i class="bi bi-arrow-up-right"></i>
                    </a>

                </div>

            </div>


            <!-- CARD 2 -->
            <div class="col-md-4 reveal">

                <div class="genre-card genre-chill">

                    <div class="genre-icon">
                        <i class="bi bi-cloud-moon"></i>
                    </div>

                    <span>02 / SANTAI</span>

                    <h3>Chill</h3>

                    <p>
                        Temukan musik santai untuk menemani
                        waktu istirahat dan menenangkan pikiran.
                    </p>

                    <a href="auth/login.php">
                        Jelajahi Lagu
                        <i class="bi bi-arrow-up-right"></i>
                    </a>

                </div>

            </div>


            <!-- CARD 3 -->
            <div class="col-md-4 reveal">

                <div class="genre-card genre-indie">

                    <div class="genre-icon">
                        <i class="bi bi-vinyl"></i>
                    </div>

                    <span>03 / ALTERNATIF</span>

                    <h3>Indie</h3>

                    <p>
                        Jelajahi karya musik unik dengan
                        karakter dan cerita yang berbeda.
                    </p>

                    <a href="auth/login.php">
                        Jelajahi Lagu
                        <i class="bi bi-arrow-up-right"></i>
                    </a>

                </div>

            </div>

        </div>

    </div>
</section>


<!-- FEATURES SECTION -->
<section class="features-section section-padding" id="features">

    <div class="container">

        <div class="text-center section-heading-center reveal">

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

                    <h4>Dengarkan Musik</h4>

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

                    <h4>Buat Playlist</h4>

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

                    <h4>Lagu Favorit</h4>

                    <p>
                        Simpan lagu kesukaanmu agar lebih mudah
                        ditemukan dan didengarkan kembali.
                    </p>

                </div>

            </div>

        </div>

    </div>
</section>


<!-- CTA SECTION -->
<section class="cta-section" id="about">

    <div class="container">

        <div class="cta-content reveal">

            <div class="cta-decoration">
                <i class="bi bi-soundwave"></i>
            </div>

            <span class="section-label">MULAI PERJALANAN MUSIKMU</span>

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


<!-- FOOTER -->
<footer class="footer">

    <div class="container">

        <div class="footer-content">

            <div class="footer-brand">
                <a href="#home" class="navbar-brand">
                    <i class="bi bi-soundwave"></i> SONORA
                </a>

                <p>
                    Temukan musik favoritmu dan nikmati
                    setiap irama dalam hidupmu.
                </p>
            </div>

            <div class="footer-links">

                <a href="#home">Beranda</a>
                <a href="#explore">Jelajahi Musik</a>
                <a href="#features">Fitur</a>
                <a href="#about">Tentang Kami</a>

            </div>

        </div>

        <div class="footer-bottom">
            <p>© 2026 SONORA. Semua Hak Dilindungi.</p>

            <p>Dibuat dengan <i class="bi bi-heart-fill"></i> untuk pecinta musik.</p>
        </div>

    </div>

</footer>


<!-- BOOTSTRAP JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- JAVASCRIPT -->
<script src="assets/js/script.js"></script>

</body>
</html>