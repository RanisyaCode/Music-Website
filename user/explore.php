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

// Cek apakah kolom 'lyrics' sudah ada di tabel songs agar tidak error
$cekKolomLirik = $conn->query("SHOW COLUMNS FROM songs LIKE 'lyrics'")->fetch();
$selectLirik = $cekKolomLirik ? "songs.lyrics," : "NULL AS lyrics,";

$userId = (int) $_SESSION['user_id'];
$namaPengguna = $_SESSION['name'] ?? 'Pengguna';

// Pastikan tabel favorites ada & ambil ID lagu favorit user ini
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

// =====================================
// QUERY DATA LAGU (LENGKAP DENGAN DETAIL)
// =====================================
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

// =====================================
// QUERY DATA ALBUM
// =====================================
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

// =====================================
// QUERY DATA ARTIS
// =====================================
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

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap"
        rel="stylesheet">

    <!-- CSS User -->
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

            <!-- TOPBAR -->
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


            <!-- ISI EXPLORE -->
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

                    <!-- FILTER KATEGORI / TAB -->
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


                <!-- =====================================
                 BAGIAN 1: LAGU PILIHAN / TERBARU
            ====================================== -->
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
                                <!-- Tombol Favorit / Love -->
                                <button type="button" class="tombol-love-kartu <?= $isFav ? 'aktif' : '' ?>"
                                    data-id="<?= (int) $lagu['id'] ?>"
                                    title="<?= $isFav ? 'Hapus dari Favorit' : 'Tambah ke Favorit' ?>">
                                    <i class="bi <?= $isFav ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                                </button>

                                <!-- Tombol Buka Detail Lagu -->
                                <button type="button" class="tombol-detail-kartu" title="Lihat detail & lirik">
                                    <i class="bi bi-info-circle"></i>
                                </button>

                                <!-- Tombol Putar Lagu -->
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


                <!-- =====================================
                 BAGIAN 2: ALBUM PILIHAN
            ====================================== -->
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


                <!-- =====================================
                 BAGIAN 3: ARTIS POPULER
            ====================================== -->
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


                <!-- FOOTER -->
                <footer class="footer-dashboard">
                    <p>© <?= date('Y') ?> SONORA. Made for music lovers.</p>
                </footer>

            </div>

        </main>

    </div>


    <!-- =====================================
     DRAWER / PANEL DETAIL LAGU & LIRIK REAL-TIME
====================================== -->
    <div class="lapisan-detail-lagu" id="lapisanDetailLagu"></div>

    <aside class="panel-detail-lagu" id="panelDetailLagu">
        <div class="header-panel-detail">
            <span><i class="bi bi-soundwave"></i> DETAIL LAGU</span>
            <button type="button" class="tombol-tutup-detail" id="tutupDetailLagu" title="Tutup">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="isi-panel-detail">
            <!-- Cover Besar & Judul -->
            <div class="hero-detail-lagu">
                <div class="cover-detail-besar" id="detailCover">
                    <i class="bi bi-music-note-beamed"></i>
                </div>
                <h3 id="detailJudul">-</h3>
                <p class="detail-artis-utama" id="detailArtis">-</p>

                <button type="button" class="tombol-putar-detail" id="btnPutarDariDetail">
                    <i class="bi bi-play-fill" id="iconPutarDetail"></i>
                    <span id="teksPutarDetail">Putar Lagu Ini</span>
                </button>
            </div>

            <!-- Informasi Metadata -->
            <div class="kotak-info-detail">
                <div class="baris-info-detail">
                    <span><i class="bi bi-disc"></i> Album</span>
                    <strong id="detailAlbum">-</strong>
                </div>
                <div class="baris-info-detail">
                    <span><i class="bi bi-calendar3"></i> Tanggal Rilis</span>
                    <strong id="detailRilis">-</strong>
                </div>
                <div class="baris-info-detail">
                    <span><i class="bi bi-clock"></i> Durasi</span>
                    <strong id="detailDurasi">-</strong>
                </div>
            </div>

            <!-- Lirik Real-Time -->
            <div class="kotak-lirik-realtime">
                <div class="judul-lirik-realtime">
                    <span><i class="bi bi-chat-quote-fill"></i> LIRIK REAL-TIME</span>
                    <small id="statusLirikBadge">Tersinkronisasi</small>
                </div>
                <div class="wadah-baris-lirik" id="wadahBarisLirik">
                    <p class="lirik-kosong">Pilih dan putar lagu untuk melihat lirik.</p>
                </div>
            </div>

            <!-- Tentang Artis -->
            <div class="kotak-bio-artis">
                <span><i class="bi bi-person-lines-fill"></i> TENTANG ARTIS</span>
                <p id="detailBio">-</p>
            </div>
        </div>
    </aside>


    <!-- MINI AUDIO PLAYER BAWAH -->
    <div class="mini-player" id="miniPlayer">
        <div class="mini-player-info" id="klikBukaDetailPlayer" title="Klik untuk melihat detail & lirik lagu">
            <div class="mini-player-cover" id="playerCover">
                <i class="bi bi-music-note-beamed"></i>
            </div>
            <div class="mini-player-teks">
                <strong id="playerTitle">Pilih lagu untuk diputar</strong>
                <span id="playerArtist">SONORA Music Player</span>
            </div>
        </div>

        <div class="mini-player-kontrol">
            <button type="button" class="tombol-kontrol-utama" id="btnPlayPause" title="Putar / Jeda">
                <i class="bi bi-play-fill" id="iconPlayPause"></i>
            </button>

            <div class="mini-player-progres">
                <span id="waktuSekarang">00:00</span>
                <input type="range" id="seekBar" value="0" min="0" max="100" step="1">
                <span id="waktuTotal">00:00</span>
            </div>

            <button type="button" class="tombol-detail-player" id="btnBukaDetailMini" title="Detail Lagu & Lirik">
                <i class="bi bi-music-note-list"></i>
                <span>Detail & Lirik</span>
            </button>
        </div>

        <audio id="audioUtama" preload="metadata"></audio>
    </div>


    <!-- OVERLAY SIDEBAR MOBILE -->
    <div class="lapisan-sidebar" id="lapisanSidebar"></div>


    <!-- SWEETALERT -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- JAVASCRIPT USER -->
    <script src="../assets/js/user.js"></script>

    <!-- JAVASCRIPT PEMUTAR MUSIK, DETAIL & LIRIK REAL-TIME -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const audio = document.getElementById('audioUtama');
        const miniPlayer = document.getElementById('miniPlayer');
        const btnPlayPause = document.getElementById('btnPlayPause');
        const iconPlayPause = document.getElementById('iconPlayPause');
        const playerTitle = document.getElementById('playerTitle');
        const playerArtist = document.getElementById('playerArtist');
        const playerCover = document.getElementById('playerCover');
        const seekBar = document.getElementById('seekBar');
        const waktuSekarang = document.getElementById('waktuSekarang');
        const waktuTotal = document.getElementById('waktuTotal');

        // Elemen Drawer Detail
        const panelDetail = document.getElementById('panelDetailLagu');
        const lapisanDetail = document.getElementById('lapisanDetailLagu');
        const tutupDetail = document.getElementById('tutupDetailLagu');
        const detailCover = document.getElementById('detailCover');
        const detailJudul = document.getElementById('detailJudul');
        const detailArtis = document.getElementById('detailArtis');
        const detailAlbum = document.getElementById('detailAlbum');
        const detailRilis = document.getElementById('detailRilis');
        const detailDurasi = document.getElementById('detailDurasi');
        const detailBio = document.getElementById('detailBio');
        const wadahBarisLirik = document.getElementById('wadahBarisLirik');
        const statusLirikBadge = document.getElementById('statusLirikBadge');
        const btnPutarDariDetail = document.getElementById('btnPutarDariDetail');
        const iconPutarDetail = document.getElementById('iconPutarDetail');
        const teksPutarDetail = document.getElementById('teksPutarDetail');

        let kartuSedangAktif = null;
        let kartuSedangDilihat = null;
        let daftarLirikAktif = [];

        function formatWaktu(detik) {
            if (isNaN(detik) || detik < 0) return '00:00';
            const m = Math.floor(detik / 60);
            const s = Math.floor(detik % 60);
            return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        }

        // Parser Format LRC: [mm:ss.xx] Teks baris lirik
        function parseLirikLRC(teksLirik) {
            if (!teksLirik || teksLirik.trim() === '') return [];
            const baris = teksLirik.split(/\r?\n/);
            const hasil = [];
            const regexWaktu = /\[(\d{1,2}):(\d{2})(?:\.(\d{1,3}))?\]/;

            baris.forEach(function(line) {
                const match = line.match(regexWaktu);
                if (match) {
                    const menit = parseInt(match[1], 10);
                    const detik = parseInt(match[2], 10);
                    const ms = match[3] ? parseInt(match[3].padEnd(3, '0'), 10) / 1000 : 0;
                    const waktu = menit * 60 + detik + ms;
                    const teks = line.replace(regexWaktu, '').trim();
                    if (teks !== '') {
                        hasil.push({
                            waktu: waktu,
                            teks: teks
                        });
                    }
                }
            });

            return hasil.sort((a, b) => a.waktu - b.waktu);
        }

        function renderLirik(teksLirik) {
            wadahBarisLirik.innerHTML = '';
            daftarLirikAktif = parseLirikLRC(teksLirik);

            if (daftarLirikAktif.length > 0) {
                statusLirikBadge.textContent = 'Real-Time Sync';
                daftarLirikAktif.forEach(function(item, idx) {
                    const p = document.createElement('p');
                    p.className = 'baris-lirik';
                    p.dataset.index = idx;
                    p.dataset.waktu = item.waktu;
                    p.textContent = item.teks;

                    // Klik baris lirik untuk lompat ke detik tersebut
                    p.addEventListener('click', function() {
                        if (kartuSedangDilihat !== kartuSedangAktif) {
                            putarDariKartu(kartuSedangDilihat);
                        }
                        audio.currentTime = item.waktu;
                    });

                    wadahBarisLirik.appendChild(p);
                });
            } else if (teksLirik && teksLirik.trim() !== '') {
                // Teks lirik biasa tanpa timestamp
                statusLirikBadge.textContent = 'Teks Lirik';
                const p = document.createElement('p');
                p.className = 'lirik-statis';
                p.textContent = teksLirik;
                wadahBarisLirik.appendChild(p);
            } else {
                statusLirikBadge.textContent = 'Belum Tersedia';
                wadahBarisLirik.innerHTML =
                    '<p class="lirik-kosong">Lirik untuk lagu ini belum ditambahkan di database.</p>';
            }
        }

        function sinkronkanLirik(waktuSaatIni) {
            if (daftarLirikAktif.length === 0 || kartuSedangDilihat !== kartuSedangAktif) return;

            let indeksAktif = -1;
            for (let i = 0; i < daftarLirikAktif.length; i++) {
                if (waktuSaatIni >= daftarLirikAktif[i].waktu) {
                    indeksAktif = i;
                } else {
                    break;
                }
            }

            const semuaBaris = wadahBarisLirik.querySelectorAll('.baris-lirik');
            semuaBaris.forEach(function(el, idx) {
                if (idx === indeksAktif) {
                    if (!el.classList.contains('aktif')) {
                        el.classList.add('aktif');
                        el.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                    }
                } else {
                    el.classList.remove('aktif');
                }
            });
        }

        function updateTombolDetail() {
            const sedangDiputarIni = (kartuSedangDilihat === kartuSedangAktif) && !audio.paused;
            iconPutarDetail.className = sedangDiputarIni ? 'bi bi-pause-fill' : 'bi bi-play-fill';
            teksPutarDetail.textContent = sedangDiputarIni ? 'Jeda Lagu' : 'Putar Lagu Ini';
        }

        function bukaPanelDetail(kartu) {
            if (!kartu) return;
            kartuSedangDilihat = kartu;

            detailJudul.textContent = kartu.dataset.title;
            detailArtis.textContent = kartu.dataset.artist;
            detailAlbum.textContent = kartu.dataset.album;
            detailRilis.textContent = kartu.dataset.release;
            detailDurasi.textContent = kartu.dataset.duration;
            detailBio.textContent = kartu.dataset.bio;

            if (kartu.dataset.cover) {
                detailCover.innerHTML = '<img src="' + kartu.dataset.cover + '" alt="Cover">';
            } else {
                detailCover.innerHTML = '<i class="bi bi-music-note-beamed"></i>';
            }

            renderLirik(kartu.dataset.lyrics);
            updateTombolDetail();

            panelDetail.classList.add('tampil');
            lapisanDetail.classList.add('tampil');
        }

        function tutupPanelDetail() {
            panelDetail.classList.remove('tampil');
            lapisanDetail.classList.remove('tampil');
        }

        function resetIkonKartu() {
            document.querySelectorAll('.kartu-lagu-explore').forEach(function(k) {
                k.classList.remove('sedang-diputar');
                const ikon = k.querySelector('.tombol-putar-kartu i');
                if (ikon) ikon.className = 'bi bi-play-fill';
            });
        }

        function putarDariKartu(kartu) {
            if (!kartu) return;
            const srcAudio = kartu.dataset.audio;

            if (!srcAudio) {
                Swal.fire({
                    icon: 'info',
                    title: 'Audio tidak tersedia',
                    text: 'File audio untuk lagu ini belum diunggah.',
                    background: '#111c32',
                    color: '#ffffff',
                    confirmButtonColor: '#4778ff'
                });
                return;
            }

            if (kartuSedangAktif === kartu) {
                if (audio.paused) {
                    audio.play();
                } else {
                    audio.pause();
                }
                return;
            }

            kartuSedangAktif = kartu;
            resetIkonKartu();
            kartu.classList.add('sedang-diputar');

            playerTitle.textContent = kartu.dataset.title;
            playerArtist.textContent = kartu.dataset.artist;

            if (kartu.dataset.cover) {
                playerCover.innerHTML = '<img src="' + kartu.dataset.cover + '" alt="Cover">';
            } else {
                playerCover.innerHTML = '<i class="bi bi-music-note-beamed"></i>';
            }

            if (kartuSedangDilihat === kartu) {
                renderLirik(kartu.dataset.lyrics);
            }

            miniPlayer.classList.add('tampil');
            audio.src = srcAudio;
            audio.play();
        }

        // Event pada setiap kartu lagu
        document.querySelectorAll('.kartu-lagu-explore').forEach(function(kartu) {
            kartu.querySelector('.tombol-putar-kartu').addEventListener('click', function(e) {
                e.stopPropagation();
                putarDariKartu(kartu);
            });

            kartu.querySelector('.tombol-detail-kartu').addEventListener('click', function(e) {
                e.stopPropagation();
                bukaPanelDetail(kartu);
            });

            kartu.querySelector('.judul-bisa-diklik').addEventListener('click', function() {
                bukaPanelDetail(kartu);
            });
        });

        // Event buka detail dari Mini Player bawah
        document.getElementById('klikBukaDetailPlayer').addEventListener('click', function() {
            if (kartuSedangAktif) bukaPanelDetail(kartuSedangAktif);
        });

        document.getElementById('btnBukaDetailMini').addEventListener('click', function() {
            if (kartuSedangAktif) bukaPanelDetail(kartuSedangAktif);
        });

        btnPutarDariDetail.addEventListener('click', function() {
            if (kartuSedangDilihat) putarDariKartu(kartuSedangDilihat);
        });

        tutupDetail.addEventListener('click', tutupPanelDetail);
        lapisanDetail.addEventListener('click', tutupPanelDetail);

        btnPlayPause.addEventListener('click', function() {
            if (!audio.src) return;
            if (audio.paused) {
                audio.play();
            } else {
                audio.pause();
            }
        });

        audio.addEventListener('play', function() {
            iconPlayPause.className = 'bi bi-pause-fill';
            if (kartuSedangAktif) {
                const ikon = kartuSedangAktif.querySelector('.tombol-putar-kartu i');
                if (ikon) ikon.className = 'bi bi-pause-fill';
            }
            updateTombolDetail();
        });

        audio.addEventListener('pause', function() {
            iconPlayPause.className = 'bi bi-play-fill';
            if (kartuSedangAktif) {
                const ikon = kartuSedangAktif.querySelector('.tombol-putar-kartu i');
                if (ikon) ikon.className = 'bi bi-play-fill';
            }
            updateTombolDetail();
        });

        audio.addEventListener('loadedmetadata', function() {
            waktuTotal.textContent = formatWaktu(audio.duration);
            seekBar.max = Math.floor(audio.duration) || 100;
        });

        audio.addEventListener('timeupdate', function() {
            waktuSekarang.textContent = formatWaktu(audio.currentTime);
            if (!isNaN(audio.duration)) {
                seekBar.value = Math.floor(audio.currentTime);
            }
            sinkronkanLirik(audio.currentTime);
        });

        seekBar.addEventListener('input', function() {
            audio.currentTime = seekBar.value;
            sinkronkanLirik(audio.currentTime);
        });

        audio.addEventListener('ended', function() {
            iconPlayPause.className = 'bi bi-play-fill';
            seekBar.value = 0;
            waktuSekarang.textContent = '00:00';
            resetIkonKartu();
            updateTombolDetail();
        });

        // Event Tombol Love (Favorit)
        document.querySelectorAll('.tombol-love-kartu').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const songId = this.dataset.id;
                const ikon = this.querySelector('i');

                const formData = new FormData();
                formData.append('song_id', songId);

                fetch('toggle_favorite.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.favorited) {
                            btn.classList.add('aktif');
                            btn.title = 'Hapus dari Favorit';
                            ikon.className = 'bi bi-heart-fill';
                        } else {
                            btn.classList.remove('aktif');
                            btn.title = 'Tambah ke Favorit';
                            ikon.className = 'bi bi-heart';
                        }
                    });
            });
        });
    });
    </script>

</body>

</html>