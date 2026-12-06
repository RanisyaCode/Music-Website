<?php
require_once __DIR__ . '/../includes/artist_check.php';
require_once __DIR__ . '/auth-artis.php';

$menuAktif = 'dashboard';

// Hitung lagu milik Artis
$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM songs
    WHERE artist_id = ?
");
$stmt->execute([$idArtis]);
$totalLagu = (int) $stmt->fetchColumn();

// Hitung album milik Artis
$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM albums
    WHERE artist_id = ?
");
$stmt->execute([$idArtis]);
$totalAlbum = (int) $stmt->fetchColumn();

// Ambil lagu terbaru
$stmt = $conn->prepare("
    SELECT id, title, cover_image, duration, created_at
    FROM songs
    WHERE artist_id = ?
    ORDER BY id DESC
    LIMIT 5
");
$stmt->execute([$idArtis]);
$laguTerbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function durasiLagu($detik) {
    $detik = (int) $detik;
    return floor($detik / 60) . ':' . str_pad($detik % 60, 2, '0', STR_PAD_LEFT);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Artis | SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="../assets/css/artist.css">
</head>

<body>

<div class="admin-wrapper">

    <?php include "../includes/sidebar_artist.php"; ?>

    <main class="main-content">

        <header class="topbar">

            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle">
                    <i class="bi bi-list"></i>
                </button>

                <div>
                    <div class="breadcrumb-text">Halaman / Dashboard</div>
                    <h4>Dashboard Artis</h4>
                </div>
            </div>

            <div class="topbar-right">
                <div class="admin-status">
                    <span class="status-dot"></span>
                    Artis Aktif
                </div>

                <div class="topbar-avatar">
                    <i class="bi bi-mic-fill"></i>
                </div>
            </div>

        </header>

        <section class="dashboard-content">

            <div class="welcome-section">
                <div>
                    <p class="welcome-date">
                        <i class="bi bi-stars"></i>
                        RUANG KREASI MUSIK SONORA
                    </p>

                    <h1>Halo, <?= aman($namaArtis) ?>!</h1>

                    <p>
                        Kelola karya musikmu dan bagikan kepada
                        pendengar SONORA.
                    </p>

                    <a href="songs/add.php" class="tombol-artis-utama">
                        <i class="bi bi-plus-lg"></i>
                        Tambah Lagu
                    </a>
                </div>

                <div class="welcome-decoration">
                    <i class="bi bi-music-note-beamed"></i>
                    <span>ARTIST SPACE</span>
                </div>
            </div>


            <!-- RINGKASAN -->
            <div class="section-heading">
                <div>
                    <h5>Ringkasan Musik</h5>
                    <p>Informasi karya musik yang kamu miliki.</p>
                </div>
            </div>

            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon icon-blue">
                            <i class="bi bi-music-note-list"></i>
                        </div>
                        <span class="stat-tag">Lagu</span>
                    </div>

                    <h2><?= number_format($totalLagu) ?></h2>
                    <p>Total lagu milikmu</p>

                    <div class="stat-bottom">
                        <i class="bi bi-soundwave"></i>
                        Koleksi musik
                    </div>
                </div>


                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon icon-pink">
                            <i class="bi bi-disc-fill"></i>
                        </div>
                        <span class="stat-tag">Album</span>
                    </div>

                    <h2><?= number_format($totalAlbum) ?></h2>
                    <p>Total album milikmu</p>

                    <div class="stat-bottom">
                        <i class="bi bi-collection"></i>
                        Koleksi album
                    </div>
                </div>

            </div>


            <!-- LAGU TERBARU -->
            <div class="section-heading">
                <div>
                    <h5>Lagu Terbaru</h5>
                    <p>Lagu yang terakhir kamu tambahkan.</p>
                </div>

                <a href="songs/index.php" class="tautan-lihat-semua">
                    Lihat Semua <i class="bi bi-arrow-right"></i>
                </a>
            </div>


            <div class="kartu-daftar-lagu">

                <?php if (!empty($laguTerbaru)): ?>

                    <?php foreach ($laguTerbaru as $lagu): ?>

                        <div class="baris-lagu-artis">

                            <?php if (!empty($lagu['cover_image'])): ?>
                                <img
                                    src="../assets/images/<?= aman($lagu['cover_image']) ?>"
                                    alt="Cover lagu"
                                    class="cover-lagu-artis"
                                >
                            <?php else: ?>
                                <div class="cover-lagu-kosong">
                                    <i class="bi bi-music-note"></i>
                                </div>
                            <?php endif; ?>

                            <div class="info-lagu-artis">
                                <strong><?= aman($lagu['title']) ?></strong>
                                <span><?= aman($namaArtis) ?></span>
                            </div>

                            <span class="durasi-lagu-artis">
                                <?= durasiLagu($lagu['duration']) ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="kosong-lagu-artis">
                        <i class="bi bi-music-note-beamed"></i>
                        <h5>Belum Ada Lagu</h5>
                        <p>Mulai tambahkan lagu pertamamu ke SONORA.</p>
                        <a href="songs/add.php" class="tombol-artis-utama">
                            Tambah Lagu
                        </a>
                    </div>

                <?php endif; ?>

            </div>


            <footer class="dashboard-footer">
                <span>© <?= date('Y') ?> SONORA Music Website.</span>
                <span>Ruang kreasi musikmu.</span>
            </footer>

        </section>

    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/admin.js"></script>
<script src="../assets/js/artist.js"></script>

</body>
</html>