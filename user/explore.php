
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'user') {
    header("Location: ../auth/login.php");
    exit;
}

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function formatDurasi($detik) {
    $detik = (int) $detik;
    if ($detik <= 0) return '00:00';

    return sprintf('%02d:%02d', floor($detik / 60), $detik % 60);
}

$userId = (int) $_SESSION['user_id'];
$namaPengguna = $_SESSION['name'] ?? 'Pengguna';

$genrePilihan = ['Pop', 'Rock', 'R&B', 'Jazz'];

$kataKunci = trim($_GET['cari'] ?? '');
$tabAktif = $_GET['tab'] ?? 'semua';
$genreAktif = trim($_GET['genre'] ?? '');
$albumTerpilih = isset($_GET['album_id']) ? (int) $_GET['album_id'] : 0;
$artisTerpilih = isset($_GET['artist_id']) ? (int) $_GET['artist_id'] : 0;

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
    SELECT song_id FROM favorites WHERE user_id = ?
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
        songs.lyrics,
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
?>

<?php
$judulHalaman = 'Jelajahi Musik - SONORA';
$jenisHalaman = 'user';
$halamanAktif = 'explore';
$fileCssTambahan = '../assets/css/user/user.css';

include __DIR__ . '/../includes/header.php';
?>

<div class="bungkus-dashboard">

    <?php include __DIR__ . '/../includes/sidebar_user.php'; ?>

    <main class="konten-utama konten-dengan-player">

        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <div class="isi-dashboard">

            <!-- HERO -->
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

            <!-- GENRE -->
            <?php if (!$albumSedangDibuka && !$artisSedangDibuka && ($tabAktif === 'semua' || $tabAktif === 'lagu')): ?>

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

            <!-- HASIL PENCARIAN -->
            <?php if ($kataKunci !== ''): ?>

                <div class="info-hasil-cari">
                    <span>
                        Hasil pencarian untuk
                        <strong>"<?= aman($kataKunci) ?>"</strong>
                    </span>

                    <a href="explore.php?tab=<?= aman($tabAktif) ?>">
                        Reset Pencarian
                    </a>
                </div>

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

                                $isFav = in_array((int) $lagu['id'], $idLaguFavorit, true);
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

                                            <img src="<?= $coverLagu ?>" alt="<?= aman($lagu['title']) ?>">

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

                                        <button type="button" class="tombol-detail-kartu" title="Detail lagu">
                                            <i class="bi bi-info-circle"></i>
                                        </button>

                                        <button type="button" class="tombol-putar-kartu" title="Putar lagu">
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

                                <a
                                    href="explore.php?album_id=<?= (int) $album['id'] ?>"
                                    class="kartu-album-explore"
                                >

                                    <div class="sampul-album-explore">

                                        <?php if (!empty($album['cover_image'])): ?>

                                            <img
                                                src="../assets/images/<?= aman(basename($album['cover_image'])) ?>"
                                                alt="<?= aman($album['album_name']) ?>"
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
                            <p>Album belum tersedia saat ini.</p>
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
                                    href="detail-artis.php?id=<?= (int) $artis['id'] ?>"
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
                            <p>Data artis belum tersedia.</p>
                        </div>

                    <?php endif; ?>

                </section>

            <?php endif; ?>

            <?php include __DIR__ . '/../includes/footer.php'; ?>

        </div>
    </main>

</div>

<!-- DRAWER / PANEL DETAIL LAGU -->
<div class="lapisan-detail-lagu" id="lapisanDetailLagu"></div>

<aside class="panel-detail-lagu" id="panelDetailLagu">

    <div class="header-panel-detail">
        <span><i class="bi bi-soundwave"></i> DETAIL LAGU</span>

        <button type="button" class="tombol-tutup-detail" id="tutupDetailLagu" title="Tutup">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="isi-panel-detail">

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

        <div class="kotak-lirik-realtime">

            <div class="judul-lirik-realtime">
                <span><i class="bi bi-chat-quote-fill"></i> LIRIK REAL-TIME</span>
                <small id="statusLirikBadge">Tersinkronisasi</small>
            </div>

            <div class="wadah-baris-lirik" id="wadahBarisLirik">
                <p class="lirik-kosong">Pilih dan putar lagu untuk melihat lirik.</p>
            </div>

        </div>

        <div class="kotak-bio-artis">
            <span><i class="bi bi-person-lines-fill"></i> TENTANG ARTIS</span>
            <p id="detailBio">-</p>
        </div>

    </div>

</aside>

<!-- MINI AUDIO PLAYER -->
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

<!-- CATAT RIWAYAT -->
<script src="../assets/js/user/catat-riwayat.js"></script>

<!-- JAVASCRIPT USER -->
<script src="../assets/js/user.js"></script>

<!-- JAVASCRIPT PEMUTAR MUSIK, DETAIL & LIRIK -->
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

                const ms = match[3]
                    ? parseInt(match[3].padEnd(3, '0'), 10) / 1000
                    : 0;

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

                p.addEventListener('click', function() {

                    if (kartuSedangDilihat !== kartuSedangAktif) {
                        putarDariKartu(kartuSedangDilihat);
                    }

                    audio.currentTime = item.waktu;

                });

                wadahBarisLirik.appendChild(p);

            });

        } else if (teksLirik && teksLirik.trim() !== '') {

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

        if (daftarLirikAktif.length === 0 || kartuSedangDilihat !== kartuSedangAktif) {
            return;
        }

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

        const sedangDiputarIni =
            (kartuSedangDilihat === kartuSedangAktif) && !audio.paused;

        iconPutarDetail.className = sedangDiputarIni
            ? 'bi bi-pause-fill'
            : 'bi bi-play-fill';

        teksPutarDetail.textContent = sedangDiputarIni
            ? 'Jeda Lagu'
            : 'Putar Lagu Ini';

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

            detailCover.innerHTML =
                '<img src="' + kartu.dataset.cover + '" alt="Cover">';

        } else {

            detailCover.innerHTML =
                '<i class="bi bi-music-note-beamed"></i>';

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

            if (ikon) {
                ikon.className = 'bi bi-play-fill';
            }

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

            playerCover.innerHTML =
                '<img src="' + kartu.dataset.cover + '" alt="Cover">';

        } else {

            playerCover.innerHTML =
                '<i class="bi bi-music-note-beamed"></i>';

        }

        if (kartuSedangDilihat === kartu) {
            renderLirik(kartu.dataset.lyrics);
        }

        miniPlayer.classList.add('tampil');

        audio.dataset.songId = kartu.dataset.id;
        audio.src = srcAudio;
        audio.load();

        audio.play().catch(function() {
            Swal.fire({
                icon: 'error',
                title: 'Lagu tidak dapat diputar',
                text: 'Periksa kembali file audio lagu tersebut.',
                background: '#111c32',
                color: '#ffffff',
                confirmButtonColor: '#4778ff'
            });
        });

    }

    // EVENT KARTU LAGU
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

    // DETAIL DARI MINI PLAYER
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

    // PLAY / PAUSE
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

            if (ikon) {
                ikon.className = 'bi bi-pause-fill';
            }

        }

        updateTombolDetail();

    });

    audio.addEventListener('pause', function() {

        iconPlayPause.className = 'bi bi-play-fill';

        if (kartuSedangAktif) {

            const ikon = kartuSedangAktif.querySelector('.tombol-putar-kartu i');

            if (ikon) {
                ikon.className = 'bi bi-play-fill';
            }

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

    // FAVORIT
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

            })
            .catch(function() {

                Swal.fire({
                    icon: 'error',
                    title: 'Gagal memperbarui favorit',
                    text: 'Silakan coba kembali.',
                    background: '#111c32',
                    color: '#ffffff',
                    confirmButtonColor: '#4778ff'
                });

            });

        });

    });

});
</script>
