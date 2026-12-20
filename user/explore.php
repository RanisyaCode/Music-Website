
<?php
session_start();
require_once "../config/database.php";

// =====================================
// KEAMANAN USER
// =====================================
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'user') {
    header("Location: ../auth/login.php");
    exit;
}

// =====================================
// FUNGSI
// =====================================
function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function formatDurasi($detik) {
    $detik = (int) $detik;

    if ($detik <= 0) {
        return '00:00';
    }

    return sprintf('%02d:%02d', floor($detik / 60), $detik % 60);
}

// =====================================
// DATA USER
// =====================================
$userId = (int) $_SESSION['user_id'];
$namaPengguna = $_SESSION['name'] ?? 'Pengguna';

// =====================================
// CEK KOLOM LIRIK
// =====================================
$cekKolomLirik = $conn->query("SHOW COLUMNS FROM songs LIKE 'lyrics'")->fetch(PDO::FETCH_ASSOC);
$selectLirik = $cekKolomLirik ? "songs.lyrics," : "NULL AS lyrics,";

// =====================================
// FILTER DAN PENCARIAN
// =====================================
$genrePilihan = ['Pop', 'Rock', 'R&B', 'Jazz'];

$kataKunci = trim($_GET['cari'] ?? '');
$tabAktif = $_GET['tab'] ?? 'semua';
$genreAktif = trim($_GET['genre'] ?? '');

$albumTerpilih = isset($_GET['album_id'])
    ? (int) $_GET['album_id']
    : 0;

$artisTerpilih = isset($_GET['artist_id'])
    ? (int) $_GET['artist_id']
    : 0;

if (!in_array($tabAktif, ['semua', 'lagu', 'album', 'artis'], true)) {
    $tabAktif = 'semua';
}

if (!in_array($genreAktif, $genrePilihan, true)) {
    $genreAktif = '';
}

// =====================================
// FAVORIT USER
// =====================================
$conn->exec("
    CREATE TABLE IF NOT EXISTS favorites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        song_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unik_user_favorit (user_id, song_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$stmtFavIds = $conn->prepare("
    SELECT song_id
    FROM favorites
    WHERE user_id = ?
");

$stmtFavIds->execute([$userId]);

$idLaguFavorit = array_map(
    'intval',
    $stmtFavIds->fetchAll(PDO::FETCH_COLUMN)
);

// =====================================
// JUMLAH LAGU SETIAP GENRE
// =====================================
$jumlahGenre = [];

$stmtGenre = $conn->query("
    SELECT genre, COUNT(*) AS jumlah
    FROM songs
    WHERE status = 'disetujui'
    AND genre IS NOT NULL
    AND TRIM(genre) <> ''
    GROUP BY genre
");

foreach ($stmtGenre->fetchAll(PDO::FETCH_ASSOC) as $dataGenre) {
    $jumlahGenre[strtolower(trim($dataGenre['genre']))] =
        (int) $dataGenre['jumlah'];
}

// =====================================
// DETAIL ALBUM TERPILIH
// =====================================
$detailAlbum = null;

if ($albumTerpilih > 0) {
    $stmtDetailAlbum = $conn->prepare("
        SELECT
            albums.id,
            albums.album_name,
            albums.cover_image,
            albums.release_date,
            artists.artist_name
        FROM albums
        LEFT JOIN artists ON albums.artist_id = artists.id
        WHERE albums.id = ?
        LIMIT 1
    ");

    $stmtDetailAlbum->execute([$albumTerpilih]);
    $detailAlbum = $stmtDetailAlbum->fetch(PDO::FETCH_ASSOC);

    if (!$detailAlbum) {
        $albumTerpilih = 0;
    }
}

// =====================================
// DETAIL ARTIS TERPILIH
// =====================================
$detailArtis = null;

if ($artisTerpilih > 0) {
    $stmtDetailArtis = $conn->prepare("
        SELECT
            id,
            artist_name,
            bio,
            image
        FROM artists
        WHERE id = ?
        AND status = 'disetujui'
        LIMIT 1
    ");

    $stmtDetailArtis->execute([$artisTerpilih]);
    $detailArtis = $stmtDetailArtis->fetch(PDO::FETCH_ASSOC);

    if (!$detailArtis) {
        $artisTerpilih = 0;
    }
}

// =====================================
// QUERY LAGU
// =====================================
$sqlLagu = "
    SELECT
        songs.id,
        songs.title,
        songs.genre,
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
    WHERE songs.status = 'disetujui'
";

$parameterLagu = [];

if ($albumTerpilih > 0) {
    $sqlLagu .= " AND songs.album_id = :album_id";
    $parameterLagu[':album_id'] = $albumTerpilih;
}

if ($artisTerpilih > 0) {
    $sqlLagu .= " AND songs.artist_id = :artist_id";
    $parameterLagu[':artist_id'] = $artisTerpilih;
}

if ($genreAktif !== '') {
    $sqlLagu .= " AND LOWER(TRIM(songs.genre)) = LOWER(:genre)";
    $parameterLagu[':genre'] = $genreAktif;
}

if ($kataKunci !== '') {
    $sqlLagu .= "
        AND (
            songs.title LIKE :cari1
            OR artists.artist_name LIKE :cari2
            OR albums.album_name LIKE :cari3
        )
    ";

    $cari = '%' . $kataKunci . '%';

    $parameterLagu[':cari1'] = $cari;
    $parameterLagu[':cari2'] = $cari;
    $parameterLagu[':cari3'] = $cari;
}

$sqlLagu .= " ORDER BY songs.id DESC";

if (
    $kataKunci === '' &&
    $genreAktif === '' &&
    $albumTerpilih === 0 &&
    $artisTerpilih === 0 &&
    $tabAktif === 'semua'
) {
    $sqlLagu .= " LIMIT 8";
}

$stmtLagu = $conn->prepare($sqlLagu);
$stmtLagu->execute($parameterLagu);
$daftarLagu = $stmtLagu->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// QUERY ALBUM
// =====================================
$sqlAlbum = "
    SELECT
        albums.id,
        albums.album_name,
        albums.release_date,
        albums.cover_image,
        artists.artist_name,
        (
            SELECT COUNT(*)
            FROM songs
            WHERE songs.album_id = albums.id
            AND songs.status = 'disetujui'
        ) AS jumlah_lagu
    FROM albums
    LEFT JOIN artists ON albums.artist_id = artists.id
    WHERE 1=1
";

$parameterAlbum = [];

if ($kataKunci !== '') {
    $sqlAlbum .= "
        AND (
            albums.album_name LIKE :cari1
            OR artists.artist_name LIKE :cari2
        )
    ";

    $parameterAlbum[':cari1'] = '%' . $kataKunci . '%';
    $parameterAlbum[':cari2'] = '%' . $kataKunci . '%';
}

$sqlAlbum .= " ORDER BY albums.id DESC";

if ($kataKunci === '' && $tabAktif === 'semua') {
    $sqlAlbum .= " LIMIT 4";
}

$stmtAlbum = $conn->prepare($sqlAlbum);
$stmtAlbum->execute($parameterAlbum);
$daftarAlbum = $stmtAlbum->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// QUERY ARTIS
// =====================================
$sqlArtis = "
    SELECT
        artists.id,
        artists.artist_name,
        artists.bio,
        artists.image,
        (
            SELECT COUNT(*)
            FROM songs
            WHERE songs.artist_id = artists.id
            AND songs.status = 'disetujui'
        ) AS jumlah_lagu
    FROM artists
    WHERE artists.status = 'disetujui'
";

$parameterArtis = [];

if ($kataKunci !== '') {
    $sqlArtis .= " AND artists.artist_name LIKE :cari";
    $parameterArtis[':cari'] = '%' . $kataKunci . '%';
}

$sqlArtis .= " ORDER BY artists.id DESC";

if ($kataKunci === '' && $tabAktif === 'semua') {
    $sqlArtis .= " LIMIT 6";
}

$stmtArtis = $conn->prepare($sqlArtis);
$stmtArtis->execute($parameterArtis);
$daftarArtis = $stmtArtis->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// PENGATURAN TAMPILAN
// =====================================
$ikonGenre = [
    'Pop' => 'bi-music-note-beamed',
    'Rock' => 'bi-lightning-charge-fill',
    'R&B' => 'bi-soundwave',
    'Jazz' => 'bi-music-player-fill'
];

$warnaGenre = [
    'Pop' => 'genre-pop',
    'Rock' => 'genre-rock',
    'R&B' => 'genre-rnb',
    'Jazz' => 'genre-jazz'
];

$genreTerpilih = $genreAktif !== '';
$albumSedangDibuka = $albumTerpilih > 0 && $detailAlbum;
$artisSedangDibuka = $artisTerpilih > 0 && $detailArtis;

// =====================================
// HEADER
// =====================================
$judulHalaman = 'Jelajahi Musik - SONORA';
$jenisHalaman = 'user';
$halamanAktif = 'explore';
$fileCssTambahan = 'assets/css/user/user.css';
include __DIR__ . '/../includes/header.php';
?>

<div class="bungkus-dashboard">

    <?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

    <main class="konten-utama konten-dengan-player">

        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <div class="isi-dashboard">

            <!-- HERO EXPLORE -->
            <section class="explore-hero">

                <div class="explore-hero-teks">

                    <span class="label-sapaan">
                        <i class="bi bi-stars"></i>
                        EKSPLORASI KATALOG SONORA
                    </span>

                    <h1>Jelajahi Dunia <span>Musikmu.</span></h1>

                    <p>
                        Temukan lagu terbaru, jelajahi berbagai genre,
                        dan temukan musik yang sesuai dengan suasana hatimu.
                    </p>

                </div>

                <!-- PENCARIAN -->
                <form action="explore.php" method="GET" class="form-pencarian-explore">

                    <input type="hidden" name="tab" value="<?= aman($tabAktif) ?>">

                    <?php if ($genreAktif !== ''): ?>
                        <input type="hidden" name="genre" value="<?= aman($genreAktif) ?>">
                    <?php endif; ?>

                    <?php if ($albumTerpilih > 0): ?>
                        <input type="hidden" name="album_id" value="<?= $albumTerpilih ?>">
                    <?php endif; ?>

                    <?php if ($artisTerpilih > 0): ?>
                        <input type="hidden" name="artist_id" value="<?= $artisTerpilih ?>">
                    <?php endif; ?>

                    <div class="kotak-input-explore">

                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            name="cari"
                            placeholder="Cari judul lagu, nama artis, atau album..."
                            value="<?= aman($kataKunci) ?>"
                        >

                        <?php if ($kataKunci !== ''): ?>
                            <a
                                href="explore.php?tab=<?= aman($tabAktif) ?>"
                                class="tombol-reset-cari"
                            >
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>

                    </div>

                    <button type="submit" class="tombol-submit-explore">
                        Cari Musik
                    </button>

                </form>

                <!-- TAB -->
                <div class="filter-tab-explore">

                    <?php
                    $tabLink = [
                        'semua' => ['Semua', 'bi-compass-fill'],
                        'lagu' => ['Lagu', 'bi-music-note-beamed'],
                        'album' => ['Album', 'bi-disc-fill'],
                        'artis' => ['Artis', 'bi-mic-fill']
                    ];
                    ?>

                    <?php foreach ($tabLink as $key => $item): ?>

                        <a
                            href="explore.php?tab=<?= $key ?><?= $kataKunci !== '' ? '&cari=' . urlencode($kataKunci) : '' ?>"
                            class="pil-tab <?= $tabAktif === $key ? 'aktif' : '' ?>"
                        >
                            <i class="bi <?= $item[1] ?>"></i>
                            <?= $item[0] ?>
                        </a>

                    <?php endforeach; ?>

                </div>

            </section>

            <!-- HASIL PENCARIAN -->
            <?php if ($kataKunci !== ''): ?>

                <div class="info-hasil-cari">
                    <span>
                        Menampilkan hasil pencarian untuk
                        <strong>"<?= aman($kataKunci) ?>"</strong>
                    </span>

                    <a href="explore.php">Reset Filter</a>
                </div>

            <?php endif; ?>

            <!-- GENRE -->
            <?php if (
                !$albumSedangDibuka &&
                !$artisSedangDibuka &&
                ($tabAktif === 'semua' || $tabAktif === 'lagu')
            ): ?>

                <section class="bagian-dashboard bagian-genre">

                    <div class="judul-bagian">

                        <div>
                            <span>SESUAIKAN SELERA MUSIKMU</span>
                            <h3>Jelajahi Berdasarkan Genre</h3>

                            <p class="deskripsi-genre">
                                Pilih genre favoritmu dan temukan koleksi lagunya.
                            </p>
                        </div>

                    </div>

                    <div class="kisi-genre-explore">

                        <?php foreach ($genrePilihan as $genre): ?>

                            <?php
                            $jumlah = $jumlahGenre[strtolower($genre)] ?? 0;
                            $aktif = $genreAktif === $genre;
                            ?>

                            <a
                                href="explore.php?tab=lagu&genre=<?= urlencode($genre) ?>"
                                class="kartu-genre-explore <?= $warnaGenre[$genre] ?> <?= $aktif ? 'aktif' : '' ?>"
                            >

                                <div class="ikon-genre">
                                    <i class="bi <?= $ikonGenre[$genre] ?>"></i>
                                </div>

                                <div class="info-genre">
                                    <h4><?= aman($genre) ?></h4>
                                    <span><?= $jumlah ?> Lagu</span>
                                </div>

                                <div class="panah-genre">
                                    <i class="bi bi-arrow-up-right"></i>
                                </div>

                            </a>

                        <?php endforeach; ?>

                    </div>

                    <?php if ($genreTerpilih): ?>

                        <div class="info-genre-terpilih">

                            <div>
                                <span>GENRE YANG DIPILIH</span>

                                <h3>
                                    <i class="bi <?= $ikonGenre[$genreAktif] ?>"></i>
                                    <?= aman($genreAktif) ?>
                                </h3>
                            </div>

                            <a href="explore.php?tab=semua" class="tombol-kembali-genre">
                                <i class="bi bi-arrow-left"></i>
                                Semua Genre
                            </a>

                        </div>

                    <?php endif; ?>

                </section>

            <?php endif; ?>

            <!-- HEADER ALBUM TERPILIH -->
            <?php if ($albumSedangDibuka): ?>

                <section class="bagian-dashboard">

                    <a href="explore.php?tab=album" class="tombol-kembali-genre">
                        <i class="bi bi-arrow-left"></i>
                        Kembali ke Album
                    </a>

                    <div class="info-genre-terpilih mt-3">

                        <div class="d-flex align-items-center gap-3">

                            <div class="sampul-album-explore" style="width: 90px; height: 90px; flex-shrink: 0;">

                                <?php if (!empty($detailAlbum['cover_image'])): ?>

                                    <img
                                        src="../assets/images/<?= aman(basename($detailAlbum['cover_image'])) ?>"
                                        alt="<?= aman($detailAlbum['album_name']) ?>"
                                    >

                                <?php else: ?>

                                    <div class="sampul-placeholder album-placeholder">
                                        <i class="bi bi-disc-fill"></i>
                                    </div>

                                <?php endif; ?>

                            </div>

                            <div>
                                <span>ALBUM PILIHAN</span>
                                <h3><?= aman($detailAlbum['album_name']) ?></h3>

                                <p class="mb-0">
                                    <?= aman($detailAlbum['artist_name'] ?? 'Berbagai Artis') ?>
                                </p>
                            </div>

                        </div>

                    </div>

                </section>

            <?php endif; ?>

            <!-- HEADER ARTIS TERPILIH -->
            <?php if ($artisSedangDibuka): ?>

                <section class="bagian-dashboard">

                    <a href="explore.php?tab=artis" class="tombol-kembali-genre">
                        <i class="bi bi-arrow-left"></i>
                        Kembali ke Artis
                    </a>

                    <div class="info-genre-terpilih mt-3">

                        <div class="d-flex align-items-center gap-3">

                            <div class="foto-artis-explore" style="width: 90px; height: 90px; flex-shrink: 0;">

                                <?php if (!empty($detailArtis['image'])): ?>

                                    <img
                                        src="../assets/images/<?= aman(basename($detailArtis['image'])) ?>"
                                        alt="<?= aman($detailArtis['artist_name']) ?>"
                                    >

                                <?php else: ?>

                                    <div class="avatar-artis-placeholder">
                                        <i class="bi bi-mic-fill"></i>
                                    </div>

                                <?php endif; ?>

                            </div>

                            <div>
                                <span>ARTIS SONORA</span>
                                <h3><?= aman($detailArtis['artist_name']) ?></h3>
                                <p class="mb-0">Koleksi lagu artis</p>
                            </div>

                        </div>

                    </div>

                </section>

            <?php endif; ?>

            <!-- LAGU -->
            <?php if (
                $albumSedangDibuka ||
                $artisSedangDibuka ||
                $tabAktif === 'semua' ||
                $tabAktif === 'lagu'
            ): ?>

                <section class="bagian-dashboard">

                    <div class="judul-bagian d-flex justify-content-between align-items-end">

                        <div>
                            <span>KOLEKSI AUDIO</span>

                            <h3>
                                <?php if ($albumSedangDibuka): ?>
                                    Lagu dalam Album <?= aman($detailAlbum['album_name']) ?>

                                <?php elseif ($artisSedangDibuka): ?>
                                    Lagu dari <?= aman($detailArtis['artist_name']) ?>

                                <?php elseif ($genreTerpilih): ?>
                                    Lagu Genre <?= aman($genreAktif) ?>

                                <?php elseif ($kataKunci !== ''): ?>
                                    Lagu Ditemukan

                                <?php else: ?>
                                    Lagu Terbaru di SONORA
                                <?php endif; ?>
                            </h3>
                        </div>

                        <?php if (
                            !$genreTerpilih &&
                            !$albumSedangDibuka &&
                            !$artisSedangDibuka &&
                            $tabAktif === 'semua' &&
                            count($daftarLagu) >= 8
                        ): ?>

                            <a href="explore.php?tab=lagu" class="tautan-lihat-semua">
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

                                $isFav = in_array(
                                    (int) $lagu['id'],
                                    $idLaguFavorit,
                                    true
                                );
                                ?>

                                <div
                                    class="kartu-lagu-explore"
                                    data-id="<?= (int) $lagu['id'] ?>"
                                    data-title="<?= aman($lagu['title']) ?>"
                                    data-artist="<?= aman($namaArtis) ?>"
                                    data-album="<?= aman($namaAlbum) ?>"
                                    data-release="<?= aman($tglRilis) ?>"
                                    data-duration="<?= formatDurasi($lagu['duration']) ?>"
                                    data-bio="<?= aman($bioArtis) ?>"
                                    data-lyrics="<?= aman($lirikLagu) ?>"
                                    data-cover="<?= $coverLagu ?>"
                                    data-audio="<?= $fileAudio ?>"
                                >

                                    <div class="sampul-lagu-explore">

                                        <?php if ($coverLagu !== ''): ?>

                                            <img
                                                src="<?= $coverLagu ?>"
                                                alt="<?= aman($lagu['title']) ?>"
                                                loading="lazy"
                                            >

                                        <?php else: ?>

                                            <div class="sampul-placeholder">
                                                <i class="bi bi-music-note-beamed"></i>
                                            </div>

                                        <?php endif; ?>

                                        <button
                                            type="button"
                                            class="tombol-love-kartu <?= $isFav ? 'aktif' : '' ?>"
                                            data-id="<?= (int) $lagu['id'] ?>"
                                            title="<?= $isFav ? 'Hapus dari Favorit' : 'Tambah ke Favorit' ?>"
                                        >
                                            <i class="bi <?= $isFav ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                                        </button>

                                        <button
                                            type="button"
                                            class="tombol-detail-kartu"
                                            title="Detail lagu"
                                        >
                                            <i class="bi bi-info-circle"></i>
                                        </button>

                                        <button
                                            type="button"
                                            class="tombol-putar-kartu"
                                            title="Putar lagu"
                                        >
                                            <i class="bi bi-play-fill"></i>
                                        </button>

                                    </div>

                                    <div class="detail-lagu-explore">

                                        <h4 class="judul-bisa-diklik">
                                            <?= aman($lagu['title']) ?>
                                        </h4>

                                        <p class="nama-artis-lagu">
                                            <?= aman($namaArtis) ?>
                                        </p>

                                        <div class="meta-lagu-explore">

                                            <span class="tag-album">
                                                <i class="bi bi-disc"></i>
                                                <?= aman($namaAlbum) ?>
                                            </span>

                                            <span class="durasi-tag">
                                                <?= formatDurasi($lagu['duration']) ?>
                                            </span>

                                        </div>

                                        <?php if (!empty($lagu['genre'])): ?>

                                            <span class="tag-genre-lagu">
                                                <?= aman($lagu['genre']) ?>
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="kotak-kosong-explore">

                            <i class="bi bi-music-note-list"></i>

                            <h4>
                                <?php if ($albumSedangDibuka): ?>
                                    Album Ini Belum Memiliki Lagu

                                <?php elseif ($artisSedangDibuka): ?>
                                    Belum Ada Lagu dari Artis Ini

                                <?php elseif ($genreTerpilih): ?>
                                    Belum Ada Lagu Genre <?= aman($genreAktif) ?>

                                <?php else: ?>
                                    Lagu Tidak Ditemukan
                                <?php endif; ?>
                            </h4>

                            <p>
                                Lagu belum tersedia dalam koleksi ini.
                            </p>

                        </div>

                    <?php endif; ?>

                </section>

            <?php endif; ?>

            <!-- ALBUM -->
            <?php if (
                !$albumSedangDibuka &&
                !$artisSedangDibuka &&
                ($tabAktif === 'semua' || $tabAktif === 'album') &&
                !$genreTerpilih
            ): ?>

                <section class="bagian-dashboard">

                    <div class="judul-bagian d-flex justify-content-between align-items-end">

                        <div>
                            <span>RILISAN & KOLEKSI</span>

                            <h3>
                                <?= $kataKunci !== '' ? 'Album Ditemukan' : 'Album Pilihan' ?>
                            </h3>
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

                                <a
                                    href="explore.php?album_id=<?= (int) $album['id'] ?>"
                                    class="kartu-album-explore"
                                >

                                    <div class="sampul-album-explore">

                                        <?php if (!empty($album['cover_image'])): ?>

                                            <img
                                                src="../assets/images/<?= aman(basename($album['cover_image'])) ?>"
                                                alt="<?= aman($album['album_name']) ?>"
                                                loading="lazy"
                                            >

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

                                        <p>
                                            <?= aman($album['artist_name'] ?? 'Berbagai Artis') ?>
                                        </p>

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

            <!-- ARTIS -->
            <?php if (
                !$albumSedangDibuka &&
                !$artisSedangDibuka &&
                ($tabAktif === 'semua' || $tabAktif === 'artis') &&
                !$genreTerpilih
            ): ?>

                <section class="bagian-dashboard bagian-artis-explore">

                    <div class="judul-bagian d-flex justify-content-between align-items-end">

                        <div>
                            <span>MUSISI & KREATOR</span>

                            <h3>
                                <?= $kataKunci !== '' ? 'Artis Ditemukan' : 'Artis di SONORA' ?>
                            </h3>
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

                                <a
                                    href="explore.php?artist_id=<?= (int) $artis['id'] ?>"
                                    class="kartu-artis-explore"
                                >

                                    <div class="foto-artis-explore">

                                        <?php if (!empty($artis['image'])): ?>

                                            <img
                                                src="../assets/images/<?= aman(basename($artis['image'])) ?>"
                                                alt="<?= aman($artis['artist_name']) ?>"
                                                loading="lazy"
                                            >

                                        <?php else: ?>

                                            <div class="avatar-artis-placeholder">
                                                <i class="bi bi-mic-fill"></i>
                                            </div>

                                        <?php endif; ?>

                                    </div>

                                    <div class="detail-artis-explore">

                                        <h4><?= aman($artis['artist_name']) ?></h4>

                                        <span>
                                            <i class="bi bi-music-note-list"></i>
                                            <?= (int) $artis['jumlah_lagu'] ?> Lagu
                                        </span>

                                    </div>

                                    <div class="panah-artis-explore">
                                        <i class="bi bi-arrow-up-right"></i>
                                    </div>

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

            <?php include __DIR__ . '/../includes/footer.php'; ?>

        
            </div>
        <!-- PENUTUP .isi-dashboard -->

    </main>
    <!-- PENUTUP main.konten-utama -->

</div>
<!-- PENUTUP .bungkus-dashboard -->

<!-- OVERLAY SIDEBAR MOBILE -->
<div class="lapisan-sidebar" id="lapisanSidebar"></div>

<!-- FOOTER HARUS DI LUAR MAIN -->
<?php include __DIR__ . '/../includes/footer.php'; ?>

