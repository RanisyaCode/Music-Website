<?php
session_start();

require_once "../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php");
    exit;
}

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function formatDurasi($detik) {
    $detik = (int) $detik;
    if ($detik <= 0) {
        return '00:00';
    }
    $menit = floor($detik / 60);
    $sisaDetik = $detik % 60;
    return sprintf('%02d:%02d', $menit, $sisaDetik);
}

$cekKolomLirik = $conn->query("SHOW COLUMNS FROM songs LIKE 'lyrics'")->fetch();
$selectLirik = $cekKolomLirik ? "songs.lyrics," : "NULL AS lyrics,";

$userId = (int) $_SESSION['user_id'];
$namaPengguna = $_SESSION['name'] ?? 'Pengguna';

$conn->exec("
    CREATE TABLE IF NOT EXISTS favorites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        song_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unik_user_favorit (user_id, song_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");
$stmtFavIds = $conn->prepare("SELECT song_id FROM favorites WHERE user_id = ?");
$stmtFavIds->execute([$userId]);
$idLaguFavorit = array_map('intval', $stmtFavIds->fetchAll(PDO::FETCH_COLUMN));

$kataKunci = trim($_GET['cari'] ?? '');
$tabAktif = $_GET['tab'] ?? 'semua';
if (!in_array($tabAktif, ['semua', 'lagu', 'album', 'artis'], true)) {
    $tabAktif = 'semua';
}

// QUERY DATA LAGU
$sqlLagu = "
    SELECT
        songs.id,
        songs.title,
        songs.duration,
        songs.audio_file,
        songs.cover_image,
        $selectLirik
        artists.artist_name,
        artists.bio AS artist_bio,
        albums.album_name,
        albums.release_date AS album_release
    FROM songs
    LEFT JOIN artists ON songs.artist_id = artists.id
    LEFT JOIN albums ON songs.album_id = albums.id
";

if ($kataKunci !== '') {
    $sqlLagu .= "
        WHERE songs.title LIKE :cari
        OR artists.artist_name LIKE :cari
        OR albums.album_name LIKE :cari
    ";
}

$sqlLagu .= " ORDER BY songs.id DESC";
if ($kataKunci === '' && $tabAktif === 'semua') {
    $sqlLagu .= " LIMIT 8";
}

$stmtLagu = $conn->prepare($sqlLagu);
if ($kataKunci !== '') {
    $stmtLagu->bindValue(':cari', '%' . $kataKunci . '%');
}
$stmtLagu->execute();
$daftarLagu = $stmtLagu->fetchAll();

// QUERY DATA ALBUM
$sqlAlbum = "
    SELECT
        albums.id,
        albums.album_name,
        albums.release_date,
        albums.cover_image,
        artists.artist_name,
        (SELECT COUNT(*) FROM songs WHERE songs.album_id = albums.id) AS jumlah_lagu
    FROM albums
    LEFT JOIN artists ON albums.artist_id = artists.id
";

if ($kataKunci !== '') {
    $sqlAlbum .= "
        WHERE albums.album_name LIKE :cari
        OR artists.artist_name LIKE :cari
    ";
}

$sqlAlbum .= " ORDER BY albums.id DESC";
if ($kataKunci === '' && $tabAktif === 'semua') {
    $sqlAlbum .= " LIMIT 4";
}

$stmtAlbum = $conn->prepare($sqlAlbum);
if ($kataKunci !== '') {
    $stmtAlbum->bindValue(':cari', '%' . $kataKunci . '%');
}
$stmtAlbum->execute();
$daftarAlbum = $stmtAlbum->fetchAll();

// QUERY DATA ARTIS
$sqlArtis = "
    SELECT
        artists.id,
        artists.artist_name,
        artists.bio,
        artists.image,
        (SELECT COUNT(*) FROM songs WHERE songs.artist_id = artists.id) AS jumlah_lagu
    FROM artists
";

if ($kataKunci !== '') {
    $sqlArtis .= " WHERE artists.artist_name LIKE :cari";
}

$sqlArtis .= " ORDER BY artists.id DESC";
if ($kataKunci === '' && $tabAktif === 'semua') {
    $sqlArtis .= " LIMIT 6";
}

$stmtArtis = $conn->prepare($sqlArtis);
if ($kataKunci !== '') {
    $stmtArtis->bindValue(':cari', '%' . $kataKunci . '%');
}
$stmtArtis->execute();
$daftarArtis = $stmtArtis->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jelajahi Musik - SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/user/user.css">
    <link rel="stylesheet" href="../assets/css/user.css">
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
                <a href="dashboard.php" class="tautan-menu">
                    <i class="bi bi-grid-fill"></i>
                    <span>Dashboard</span>
                </a>
                <a href="explore.php" class="tautan-menu aktif">
                    <i class="bi bi-compass"></i>
                    <span>Jelajahi & Semua Lagu</span>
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

            <div class="bagian-bawah-sidebar">
                <a href="../auth/logout.php" class="tautan-menu tautan-keluar" id="tombolKeluar">
                    <i class="bi bi-box-arrow-left"></i>
                    <span>Keluar</span>
                </a>
            </div>
        </aside>

        <!-- KONTEN UTAMA -->
        <main class="konten-utama konten-dengan-player">

            <header class="bilah-atas">
                <button class="tombol-menu" id="tombolMenu">
                    <i class="bi bi-list"></i>
                </button>

                <div class="judul-halaman">
                    <span>TEMUKAN MUSIK BARU</span>
                    <h2>Jelajahi</h2>
                </div>

                <a href="profile.php" class="profil-pengguna">
                    <div class="foto-pengguna">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <div class="info-pengguna">
                        <strong><?= aman($namaPengguna) ?></strong>
                        <span>Member SONORA</span>
                    </div>
                </a>
            </header>

            <div class="isi-dashboard">

                <!-- HERO PENCARIAN EXPLORE -->
                <section class="explore-hero">
                    <div class="explore-hero-teks">
                        <span class="label-sapaan">
                            <i class="bi bi-stars"></i> EKSPLORASI KATALOG SONORA
                        </span>
                        <h1>Jelajahi Dunia <span>Musikmu.</span></h1>
                        <p>
                            Temukan lagu terbaru, telusuri album pilihan, dan kenali
                            artis favoritmu dalam satu tempat.
                        </p>
                    </div>

                    <form action="explore.php" method="GET" class="form-pencarian-explore">
                        <input type="hidden" name="tab" value="<?= aman($tabAktif) ?>">

                        <div class="kotak-input-explore">
                            <i class="bi bi-search"></i>
                            <input type="text" name="cari" placeholder="Cari judul lagu, nama artis, atau album..."
                                value="<?= aman($kataKunci) ?>">
                            <?php if ($kataKunci !== ''): ?>
                            <a href="explore.php?tab=<?= aman($tabAktif) ?>" class="tombol-reset-cari"
                                title="Hapus pencarian">
                                <i class="bi bi-x-lg"></i>
                            </a>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="tombol-submit-explore">
                            Cari Musik
                        </button>
                    </form>

                    <div class="filter-tab-explore">
                        <a href="explore.php?tab=semua<?= $kataKunci !== '' ? '&cari=' . urlencode($kataKunci) : '' ?>"
                            class="pil-tab <?= $tabAktif === 'semua' ? 'aktif' : '' ?>">
                            <i class="bi bi-compass-fill"></i> Semua
                        </a>
                        <a href="explore.php?tab=lagu<?= $kataKunci !== '' ? '&cari=' . urlencode($kataKunci) : '' ?>"
                            class="pil-tab <?= $tabAktif === 'lagu' ? 'aktif' : '' ?>">
                            <i class="bi bi-music-note-beamed"></i> Lagu
                        </a>
                        <a href="explore.php?tab=album<?= $kataKunci !== '' ? '&cari=' . urlencode($kataKunci) : '' ?>"
                            class="pil-tab <?= $tabAktif === 'album' ? 'aktif' : '' ?>">
                            <i class="bi bi-disc-fill"></i> Album
                        </a>
                        <a href="explore.php?tab=artis<?= $kataKunci !== '' ? '&cari=' . urlencode($kataKunci) : '' ?>"
                            class="pil-tab <?= $tabAktif === 'artis' ? 'aktif' : '' ?>">
                            <i class="bi bi-mic-fill"></i> Artis
                        </a>
                    </div>
                </section>

                <?php if ($kataKunci !== ''): ?>
                <div class="info-hasil-cari">
                    <span>
                        Menampilkan hasil pencarian untuk <strong>"<?= aman($kataKunci) ?>"</strong>
                    </span>
                    <a href="explore.php">Reset Filter</a>
                </div>
                <?php endif; ?>

                <!-- BAGIAN 1: LAGU PILIHAN / TERBARU -->
                <?php if ($tabAktif === 'semua' || $tabAktif === 'lagu'): ?>
                <section class="bagian-dashboard">
                    <div class="judul-bagian d-flex justify-content-between align-items-end">
                        <div>
                            <span>KOLEKSI AUDIO</span>
                            <h3><?= $kataKunci !== '' ? 'Lagu Ditemukan' : 'Lagu Terbaru di SONORA' ?></h3>
                        </div>

                        <?php if ($tabAktif === 'semua' && count($daftarLagu) >= 8): ?>
                        <a href="songs.php" class="tautan-lihat-semua">
                            Lihat Semua <i class="bi bi-arrow-right"></i>
                        </a>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($daftarLagu)): ?>
                    <div class="kisi-lagu-explore">
                        <?php foreach ($daftarLagu as $lagu): ?>
                        <?php
                            $coverLagu = !empty($lagu['cover_image'])
                                ? '../assets/images/' . aman(basename($lagu['cover_image']))
                                : '';
                            $fileAudio = !empty($lagu['audio_file'])
                                ? '../assets/music/' . aman(basename($lagu['audio_file']))
                                : '';
                            $namaArtis = $lagu['artist_name'] ?? 'Artis Tidak Diketahui';
                            $namaAlbum = $lagu['album_name'] ?? 'Single';
                            $tglRilis = !empty($lagu['album_release'])
                                ? date('d M Y', strtotime($lagu['album_release']))
                                : 'Rilisan SONORA';
                            $bioArtis = !empty($lagu['artist_bio'])
                                ? $lagu['artist_bio']
                                : 'Artis resmi yang terdaftar di katalog musik SONORA.';
                            $lirikLagu = $lagu['lyrics'] ?? '';
                        ?>

                        <div class="kartu-lagu-explore" data-id="<?= (int) $lagu['id'] ?>"
                            data-title="<?= aman($lagu['title']) ?>" data-artist="<?= aman($namaArtis) ?>"
                            data-album="<?= aman($namaAlbum) ?>" data-release="<?= aman($tglRilis) ?>"
                            data-duration="<?= formatDurasi($lagu['duration']) ?>" data-bio="<?= aman($bioArtis) ?>"
                            data-lyrics="<?= aman($lirikLagu) ?>" data-cover="<?= $coverLagu ?>"
                            data-audio="<?= $fileAudio ?>">

                            <div class="sampul-lagu-explore">
                                <?php if ($coverLagu !== ''): ?>
                                <img src="<?= $coverLagu ?>" alt="<?= aman($lagu['title']) ?>">
                                <?php else: ?>
                                <div class="sampul-placeholder">
                                    <i class="bi bi-music-note-beamed"></i>
                                </div>
                                <?php endif; ?>

                                <?php $isFav = in_array((int) $lagu['id'], $idLaguFavorit, true); ?>
                                <button type="button" class="tombol-love-kartu <?= $isFav ? 'aktif' : '' ?>"
                                    data-id="<?= (int) $lagu['id'] ?>"
                                    title="<?= $isFav ? 'Hapus dari Favorit' : 'Tambah ke Favorit' ?>">
                                    <i class="bi <?= $isFav ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                                </button>

                                <button type="button" class="tombol-detail-kartu" title="Lihat detail & lirik">
                                    <i class="bi bi-info-circle"></i>
                                </button>

                                <button type="button" class="tombol-putar-kartu" title="Putar lagu">
                                    <i class="bi bi-play-fill"></i>
                                </button>
                            </div>

                            <div class="detail-lagu-explore">
                                <h4 class="judul-bisa-diklik" title="Klik untuk detail lagu">
                                    <?= aman($lagu['title']) ?>
                                </h4>
                                <p class="nama-artis-lagu">
                                    <?= aman($namaArtis) ?>
                                </p>
                                <div class="meta-lagu-explore">
                                    <span class="tag-album">
                                        <i class="bi bi-disc"></i> <?= aman($namaAlbum) ?>
                                    </span>
                                    <span class="durasi-tag">
                                        <?= formatDurasi($lagu['duration']) ?>
                                    </span>
                                </div>
                            </div>

                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="kotak-kosong-explore">
                        <i class="bi bi-music-note-list"></i>
                        <h4>Belum Ada Lagu</h4>
                        <p>
                            <?= $kataKunci !== ''
                                ? 'Tidak ada lagu yang cocok dengan kata kunci pencarianmu.'
                                : 'Koleksi lagu belum tersedia saat ini.' ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <!-- BAGIAN 2: ALBUM PILIHAN -->
                <?php if ($tabAktif === 'semua' || $tabAktif === 'album'): ?>
                <section class="bagian-dashboard">
                    <div class="judul-bagian d-flex justify-content-between align-items-end">
                        <div>
                            <span>RILISAN & KOLEKSI</span>
                            <h3><?= $kataKunci !== '' ? 'Album Ditemukan' : 'Album Pilihan' ?></h3>
                        </div>

                        <?php if ($tabAktif === 'semua' && count($daftarAlbum) >= 4): ?>
                        <a href="explore.php?tab=album" class="tautan-lihat-semua">
                            Semua Album <i class="bi bi-arrow-right"></i>
                        </a>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($daftarAlbum)): ?>
                    <div class="kisi-album-explore">
                        <?php foreach ($daftarAlbum as $album): ?>
                        <a href="songs.php?album_id=<?= (int) $album['id'] ?>" class="kartu-album-explore">
                            <div class="sampul-album-explore">
                                <?php if (!empty($album['cover_image'])): ?>
                                <img src="../assets/images/<?= aman(basename($album['cover_image'])) ?>"
                                    alt="<?= aman($album['album_name']) ?>">
                                <?php else: ?>
                                <div class="sampul-placeholder album-placeholder">
                                    <i class="bi bi-disc-fill"></i>
                                </div>
                                <?php endif; ?>

                                <span class="lencana-jumlah-lagu">
                                    <?= (int) $album['jumlah_lagu'] ?> Lagu
                                </span>
                            </div>

                            <div class="detail-album-explore">
                                <h4><?= aman($album['album_name']) ?></h4>
                                <p><?= aman($album['artist_name'] ?? 'Berbagai Artis') ?></p>
                                <span class="tahun-album">
                                    <i class="bi bi-calendar3"></i>
                                    <?= !empty($album['release_date'])
                                        ? aman(date('Y', strtotime($album['release_date'])))
                                        : 'Rilisan SONORA' ?>
                                </span>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="kotak-kosong-explore">
                        <i class="bi bi-disc"></i>
                        <h4>Belum Ada Album</h4>
                        <p>
                            <?= $kataKunci !== ''
                                ? 'Tidak ada album yang sesuai dengan pencarianmu.'
                                : 'Koleksi album belum tersedia saat ini.' ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <!-- BAGIAN 3: ARTIS POPULER -->
                <?php if ($tabAktif === 'semua' || $tabAktif === 'artis'): ?>
                <section class="bagian-dashboard">
                    <div class="judul-bagian d-flex justify-content-between align-items-end">
                        <div>
                            <span>MUSISI & KREATOR</span>
                            <h3><?= $kataKunci !== '' ? 'Artis Ditemukan' : 'Artis di SONORA' ?></h3>
                        </div>

                        <?php if ($tabAktif === 'semua' && count($daftarArtis) >= 6): ?>
                        <a href="explore.php?tab=artis" class="tautan-lihat-semua">
                            Semua Artis <i class="bi bi-arrow-right"></i>
                        </a>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($daftarArtis)): ?>
                    <div class="kisi-artis-explore">
                        <?php foreach ($daftarArtis as $artis): ?>
                        <a href="songs.php?artist_id=<?= (int) $artis['id'] ?>" class="kartu-artis-explore">
                            <div class="foto-artis-explore">
                                <?php if (!empty($artis['image'])): ?>
                                <img src="../assets/images/<?= aman(basename($artis['image'])) ?>"
                                    alt="<?= aman($artis['artist_name']) ?>">
                                <?php else: ?>
                                <div class="avatar-artis-placeholder">
                                    <i class="bi bi-mic-fill"></i>
                                </div>
                                <?php endif; ?>
                            </div>

                            <h4><?= aman($artis['artist_name']) ?></h4>
                            <span><?= (int) $artis['jumlah_lagu'] ?> Lagu</span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="kotak-kosong-explore">
                        <i class="bi bi-mic"></i>
                        <h4>Belum Ada Artis</h4>
                        <p>
                            <?= $kataKunci !== ''
                                ? 'Tidak ada artis yang cocok dengan pencarianmu.'
                                : 'Data artis belum tersedia saat ini.' ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </section>
                <?php endif; ?>

                <footer class="footer-dashboard">
                    <p>© <?= date('Y') ?> SONORA. Made for music lovers.</p>
                </footer>

            </div>

        </main>

    </div>

    <!-- MINI AUDIO PLAYER & DRAWER DETAIL -->
    <?php require_once __DIR__ . '/../includes/player_user.php'; ?>

    <!-- OVERLAY SIDEBAR MOBILE -->
    <div class="lapisan-sidebar" id="lapisanSidebar"></div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../assets/js/user.js"></script>

</body>

</html>