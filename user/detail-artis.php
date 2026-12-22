
<?php

session_start();
require_once "../config/database.php";

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'user') {
    header("Location: ../auth/login.php");
    exit;
}

date_default_timezone_set('Asia/Jakarta');

// =====================================
// FUNGSI BANTU
// =====================================

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function formatDurasi($detik) {
    $detik = (int) $detik;

    return floor($detik / 60) . ':' .
        str_pad($detik % 60, 2, '0', STR_PAD_LEFT);
}

// =====================================
// MENGATUR LOKASI FILE GAMBAR DAN AUDIO
// =====================================

function jalurMedia($file, $folder, $default = '') {

    $file = trim((string) $file);

    if ($file === '') {
        return $default;
    }

    if (preg_match('~^(https?:)?//~i', $file)) {
        return $file;
    }

    $file = str_replace('\\', '/', $file);

    if (substr($file, 0, 3) === '../') {
        return $file;
    }

    if (substr($file, 0, 7) === 'assets/') {
        return '../' . $file;
    }

    return '../assets/' . trim($folder, '/') . '/' .
        rawurlencode(basename($file));
}

// =====================================
// DATA USER DAN ARTIS
// =====================================

$userId = (int) $_SESSION['user_id'];

$artistId = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($artistId <= 0) {
    header("Location: explore.php");
    exit;
}

// =====================================
// CSRF TOKEN
// =====================================

if (empty($_SESSION['csrf_detail_artis'])) {
    $_SESSION['csrf_detail_artis'] = bin2hex(random_bytes(32));
}

// =====================================
// PROSES FOLLOW DAN ULASAN
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    $permintaanAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    // Validasi CSRF
    if (!hash_equals($_SESSION['csrf_detail_artis'], $token)) {

        if ($permintaanAjax) {
            http_response_code(403);

            header('Content-Type: application/json; charset=utf-8');

            echo json_encode([
                'status' => 'gagal',
                'pesan' => 'Permintaan tidak valid. Silakan muat ulang halaman.'
            ]);

            exit;
        }

        die("Permintaan tidak valid. Silakan muat ulang halaman.");
    }

    $aksi = $_POST['aksi'] ?? '';

    // =====================================
    // FOLLOW / UNFOLLOW ARTIS
    // =====================================

    if ($aksi === 'follow') {

        // Periksa apakah user sudah mengikuti artis
        $cekFollow = $conn->prepare("
            SELECT id
            FROM artist_follows
            WHERE user_id = ? AND artist_id = ?
            LIMIT 1
        ");

        $cekFollow->execute([$userId, $artistId]);

        if ($cekFollow->fetch()) {

            // Batalkan follow
            $hapusFollow = $conn->prepare("
                DELETE FROM artist_follows
                WHERE user_id = ? AND artist_id = ?
            ");

            $hapusFollow->execute([
                $userId,
                $artistId
            ]);

        } else {

            // Tambahkan follow
            $tambahFollow = $conn->prepare("
                INSERT INTO artist_follows
                (user_id, artist_id, created_at)
                VALUES (?, ?, NOW())
            ");

            $tambahFollow->execute([
                $userId,
                $artistId
            ]);
        }

        // Periksa status follow terbaru
        $cekStatusFollow = $conn->prepare("
            SELECT id
            FROM artist_follows
            WHERE user_id = ? AND artist_id = ?
            LIMIT 1
        ");

        $cekStatusFollow->execute([
            $userId,
            $artistId
        ]);

        $sudahFollowTerbaru = (bool) $cekStatusFollow->fetch();

        // Hitung jumlah pengikut terbaru
        $hitungPengikut = $conn->prepare("
            SELECT COUNT(*)
            FROM artist_follows
            WHERE artist_id = ?
        ");

        $hitungPengikut->execute([$artistId]);

        $jumlahPengikutTerbaru = (int) $hitungPengikut->fetchColumn();

        // Jika menggunakan AJAX, kirim JSON tanpa reload
        if ($permintaanAjax) {

            header('Content-Type: application/json; charset=utf-8');

            echo json_encode([
                'status' => 'berhasil',
                'sudah_follow' => $sudahFollowTerbaru,
                'jumlah_pengikut' => $jumlahPengikutTerbaru
            ]);

            exit;
        }

        // Fallback jika JavaScript tidak tersedia
        header("Location: detail-artis.php?id=" . $artistId);
        exit;
    }

    // =====================================
    // PROSES ULASAN
    // =====================================

    if ($aksi === 'ulasan') {

        $jenisTarget = $_POST['target_type'] ?? '';

        $targetId = (int) ($_POST['target_id'] ?? 0);

        $rating = (int) ($_POST['rating'] ?? 0);

        $komentar = trim($_POST['comment'] ?? '');

        $targetValid = false;

        // Validasi target lagu
        if ($jenisTarget === 'song') {

            $cekTarget = $conn->prepare("
                SELECT id
                FROM songs
                WHERE id = ? AND artist_id = ?
                LIMIT 1
            ");

            $cekTarget->execute([
                $targetId,
                $artistId
            ]);

            $targetValid = (bool) $cekTarget->fetch();

        } elseif ($jenisTarget === 'album') {

            // Validasi target album
            $cekTarget = $conn->prepare("
                SELECT id
                FROM albums
                WHERE id = ? AND artist_id = ?
                LIMIT 1
            ");

            $cekTarget->execute([
                $targetId,
                $artistId
            ]);

            $targetValid = (bool) $cekTarget->fetch();
        }

        // Validasi dan simpan ulasan
        if (
            $targetValid &&
            $rating >= 1 &&
            $rating <= 5 &&
            $komentar !== ''
        ) {

            $simpanUlasan = $conn->prepare("
                INSERT INTO reviews
                (user_id, target_type, target_id, rating, comment, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");

            $simpanUlasan->execute([
                $userId,
                $jenisTarget,
                $targetId,
                $rating,
                $komentar
            ]);

            header("Location: detail-artis.php?id=" . $artistId . "#ulasan");
            exit;
        }

        header("Location: detail-artis.php?id=" . $artistId . "#form-ulasan");
        exit;
    }
}

// =====================================
// AMBIL DATA ARTIS
// =====================================

$stmtArtis = $conn->prepare("
    SELECT
        a.*,
        COUNT(DISTINCT s.id) AS jumlah_lagu,
        COUNT(DISTINCT al.id) AS jumlah_album,
        (
            SELECT COUNT(*)
            FROM artist_follows af
            WHERE af.artist_id = a.id
        ) AS jumlah_pengikut

    FROM artists a

    LEFT JOIN songs s
        ON s.artist_id = a.id

    LEFT JOIN albums al
        ON al.artist_id = a.id

    WHERE a.id = ?

    GROUP BY a.id
    LIMIT 1
");

$stmtArtis->execute([$artistId]);

$artis = $stmtArtis->fetch(PDO::FETCH_ASSOC);

if (!$artis) {
    header("Location: explore.php");
    exit;
}

// =====================================
// CEK STATUS FOLLOW
// =====================================

$stmtFollow = $conn->prepare("
    SELECT id
    FROM artist_follows
    WHERE user_id = ? AND artist_id = ?
    LIMIT 1
");

$stmtFollow->execute([
    $userId,
    $artistId
]);

$sudahFollow = (bool) $stmtFollow->fetch();

// =====================================
// AMBIL LAGU MILIK ARTIS
// =====================================

$stmtLagu = $conn->prepare("
    SELECT
        s.*,
        al.album_name

    FROM songs s

    LEFT JOIN albums al
        ON al.id = s.album_id

    WHERE s.artist_id = ?

    ORDER BY s.play_count DESC, s.id DESC
");

$stmtLagu->execute([$artistId]);

$daftarLagu = $stmtLagu->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// AMBIL ALBUM MILIK ARTIS
// =====================================

$stmtAlbum = $conn->prepare("
    SELECT
        al.*,
        (
            SELECT COUNT(*)
            FROM songs s
            WHERE s.album_id = al.id
        ) AS jumlah_lagu

    FROM albums al

    WHERE al.artist_id = ?

    ORDER BY al.release_date DESC, al.id DESC
");

$stmtAlbum->execute([$artistId]);

$daftarAlbum = $stmtAlbum->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// AMBIL ULASAN LAGU DAN ALBUM ARTIS
// =====================================

$stmtUlasan = $conn->prepare("
    SELECT
        r.*,
        u.name,
        u.avatar,

        CASE
            WHEN r.target_type = 'song' THEN (
                SELECT s.title
                FROM songs s
                WHERE s.id = r.target_id
            )

            ELSE (
                SELECT al.album_name
                FROM albums al
                WHERE al.id = r.target_id
            )
        END AS nama_target

    FROM reviews r

    INNER JOIN users u
        ON u.id = r.user_id

    WHERE
        (
            r.target_type = 'song'

            AND r.target_id IN (
                SELECT id
                FROM songs
                WHERE artist_id = ?
            )
        )

        OR

        (
            r.target_type = 'album'

            AND r.target_id IN (
                SELECT id
                FROM albums
                WHERE artist_id = ?
            )
        )

    ORDER BY r.created_at DESC

    LIMIT 10
");

$stmtUlasan->execute([
    $artistId,
    $artistId
]);

$daftarUlasan = $stmtUlasan->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// PENGATURAN HALAMAN
// =====================================

$judulHalaman = 'Detail Artis - SONORA';

$jenisHalaman = 'user';

$halamanAktif = 'explore';

$fileCssTambahan = '../assets/css/user/user.css';

// =====================================
// FOTO ARTIS
// =====================================

$fotoArtis = jalurMedia(
    $artis['image'] ?? '',
    'images',
    '../assets/images/default-artist.png'
);

// =====================================
// JUMLAH DATA ARTIS
// =====================================

$jumlahLagu = (int) $artis['jumlah_lagu'];

$jumlahAlbum = (int) $artis['jumlah_album'];

$jumlahPengikut = (int) $artis['jumlah_pengikut'];

// =====================================
// HEADER
// =====================================

include "../includes/header.php";

?>

<main class="konten-utama">

    <div class="konten-detail-artis">

        <div class="detail-artis-container">

            <!-- =====================================
                 TOMBOL KEMBALI
            ====================================== -->

            <a href="explore.php" class="detail-tombol-kembali">

                <i class="bi bi-arrow-left"></i>

                <span>Kembali ke Jelajahi</span>

            </a>

            <!-- =====================================
                 HERO ARTIS
            ====================================== -->

            <section class="detail-hero-artis">

                <div class="detail-hero-latar"></div>

                <div class="detail-hero-isi">

                    <div class="detail-foto-artis">

                        <img
                            src="<?= aman($fotoArtis) ?>"
                            alt="<?= aman($artis['artist_name']) ?>"
                            onerror="this.src='../assets/images/default-artist.png'"
                        >

                    </div>

                    <div class="detail-info-artis">

                        <span class="detail-label-artis">

                            <i class="bi bi-patch-check-fill"></i>

                            ARTIS SONORA

                        </span>

                        <h1>
                            <?= aman($artis['artist_name']) ?>
                        </h1>

                        <p class="detail-bio-artis">

                            <?= !empty($artis['bio'])
                                ? nl2br(aman($artis['bio']))
                                : 'Belum ada deskripsi untuk artis ini.' ?>

                        </p>

                        <div class="detail-statistik-artis">

                            <span>

                                <strong>
                                    <?= number_format($jumlahLagu) ?>
                                </strong>

                                Lagu

                            </span>

                            <span class="detail-pemisah-statistik"></span>

                            <span>

                                <strong>
                                    <?= number_format($jumlahAlbum) ?>
                                </strong>

                                Album

                            </span>

                            <span class="detail-pemisah-statistik"></span>

                            <span>

                                <strong id="jumlahPengikutArtis">
                                    <?= number_format($jumlahPengikut) ?>
                                </strong>

                                Pengikut

                            </span>

                        </div>

                        <div class="detail-aksi-artis">

                            <!-- FORM FOLLOW AJAX -->

                            <form method="POST" data-follow-form>

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= aman($_SESSION['csrf_detail_artis']) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="follow"
                                >

                                <button
                                    type="submit"
                                    class="detail-tombol-follow <?= $sudahFollow ? 'sudah-follow' : '' ?>"
                                >

                                    <i class="bi <?= $sudahFollow ? 'bi-check-lg' : 'bi-plus-lg' ?>"></i>

                                    <?= $sudahFollow ? 'Mengikuti' : 'Ikuti Artis' ?>

                                </button>

                            </form>

                            <!-- TOMBOL BAGIKAN -->

                            <button
                                type="button"
                                class="detail-tombol-bagikan"
                                id="tombolBagikan"
                                data-url="<?= aman('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>"
                            >

                                <i class="bi bi-share"></i>

                                Bagikan

                            </button>

                        </div>

                    </div>

                </div>

            </section>

                    
            <!-- =====================================
                DAFTAR LAGU ARTIS
            ====================================== -->

            <section class="detail-bagian" id="bagian-lagu">

                <div class="detail-judul-bagian">
                    <div>
                        <span class="detail-subjudul">KOLEKSI MUSIK</span>

                        <h2>Lagu dari <?= aman($artis['artist_name']) ?></h2>

                        <p>Dengarkan lagu-lagu yang tersedia dari artis ini.</p>
                    </div>

                    <span class="detail-jumlah-badge">
                        <?= $jumlahLagu ?> lagu
                    </span>
                </div>

                <?php if (!empty($daftarLagu)): ?>

                    <div class="detail-daftar-lagu">

                        <?php foreach ($daftarLagu as $index => $lagu): ?>

                            <?php
                                $audioUrl = jalurMedia(
                                    $lagu['audio_file'] ?? '',
                                    'music',
                                    ''
                                );

                                $coverUrl = jalurMedia(
                                    $lagu['cover_image'] ?? '',
                                    'images',
                                    $fotoArtis
                                );

                                $durasi = formatDurasi(
                                    $lagu['duration'] ?? 0
                                );

                                $namaAlbum = $lagu['album_name'] ?: 'Single';

                                $tanggalRilis = $lagu['release_date'] ?? '';

                                $tahunRilis = !empty($tanggalRilis)
                                    ? date('Y', strtotime($tanggalRilis))
                                    : 'Rilisan SONORA';

                                $bioLagu = $artis['bio'] ?? '';

                                $lirikLagu = $lagu['lyrics'] ?? '';
                            ?>

                            <!-- KARTU LAGU TERHUBUNG KE MINI PLAYER -->

                            <article
                                class="detail-kartu-lagu kartu-lagu-explore"

                                data-id="<?= (int) $lagu['id'] ?>"

                                data-title="<?= aman($lagu['title']) ?>"

                                data-artist="<?= aman($artis['artist_name']) ?>"

                                data-album="<?= aman($namaAlbum) ?>"

                                data-release="<?= aman($tahunRilis) ?>"

                                data-duration="<?= aman($durasi) ?>"

                                data-bio="<?= aman($bioLagu) ?>"

                                data-lyrics="<?= aman($lirikLagu) ?>"

                                data-cover="<?= aman($coverUrl) ?>"

                                data-audio="<?= aman($audioUrl) ?>"
                            >

                                <div class="detail-lagu-utama">

                                    <span class="detail-nomor-lagu">
                                        <?= str_pad(
                                            $index + 1,
                                            2,
                                            '0',
                                            STR_PAD_LEFT
                                        ) ?>
                                    </span>

                                    <img
                                        class="detail-cover-lagu"
                                        src="<?= aman($coverUrl) ?>"
                                        alt="<?= aman($lagu['title']) ?>"
                                        onerror="this.src='<?= aman($fotoArtis) ?>'"
                                    >

                                    <div class="detail-info-lagu">

                                        <h3>
                                            <?= aman($lagu['title']) ?>
                                        </h3>

                                        <p>
                                            <?= aman($namaAlbum) ?>

                                            <span>•</span>

                                            <?= number_format(
                                                (int) $lagu['play_count']
                                            ) ?> kali diputar
                                        </p>

                                    </div>

                                    <span class="detail-durasi-lagu">
                                        <?= aman($durasi) ?>
                                    </span>

                                    <!-- TOMBOL PLAY MINI PLAYER -->

                                    <button
                                        type="button"
                                        class="detail-tombol-putar tombol-putar-kartu"
                                        <?= $audioUrl === '' ? 'disabled' : '' ?>
                                        aria-label="Putar lagu"
                                        title="Putar lagu"
                                    >
                                        <i class="bi bi-play-fill"></i>
                                    </button>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="detail-kosong">

                        <i class="bi bi-music-note-list"></i>

                        <h3>Belum ada lagu</h3>

                        <p>
                            Artis ini belum memiliki lagu yang tersedia.
                        </p>

                    </div>

                <?php endif; ?>

            </section>


            <!-- =====================================
                 DAFTAR ALBUM
            ====================================== -->

            <section class="detail-bagian">

                <div class="detail-judul-bagian">

                    <div>

                        <span class="detail-subjudul">
                            KARYA ARTIS
                        </span>

                        <h2>Album</h2>

                        <p>
                            Kumpulan album yang dirilis oleh artis ini.
                        </p>

                    </div>

                    <span class="detail-jumlah-badge">
                        <?= $jumlahAlbum ?> album
                    </span>

                </div>

                <?php if (!empty($daftarAlbum)): ?>

                    <div class="detail-grid-album">

                        <?php foreach ($daftarAlbum as $album): ?>

                            <?php

                            $coverAlbum = jalurMedia(
                                $album['cover_image'] ?? '',
                                'images',
                                $fotoArtis
                            );

                            ?>

                            <article class="detail-kartu-album">

                                <div class="detail-album-gambar">

                                    <img
                                        src="<?= aman($coverAlbum) ?>"
                                        alt="<?= aman($album['album_name']) ?>"
                                        onerror="this.src='<?= aman($fotoArtis) ?>'"
                                    >

                                    <span class="detail-album-overlay">
                                        <i class="bi bi-disc"></i>
                                    </span>

                                </div>

                                <div class="detail-album-info">

                                    <h3>
                                        <?= aman($album['album_name']) ?>
                                    </h3>

                                    <p>

                                        <?= !empty($album['release_date'])
                                            ? date(
                                                'Y',
                                                strtotime($album['release_date'])
                                            )
                                            : 'Tahun tidak diketahui' ?>

                                        <span>•</span>

                                        <?= (int) $album['jumlah_lagu'] ?> lagu

                                    </p>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="detail-kosong detail-kosong-kecil">

                        <i class="bi bi-disc"></i>

                        <p>Belum ada album yang tersedia.</p>

                    </div>

                <?php endif; ?>

            </section>

            <!-- =====================================
                 ULASAN
            ====================================== -->

            <section class="detail-bagian" id="ulasan">

                <div class="detail-judul-bagian">

                    <div>

                        <span class="detail-subjudul">
                            KATA PENDENGAR
                        </span>

                        <h2>Ulasan pendengar</h2>

                        <p>
                            Lihat pendapat pendengar tentang karya artis ini.
                        </p>

                    </div>

                </div>

                <div class="detail-ulasan-layout">

                    <div class="detail-daftar-ulasan">

                        <?php if (!empty($daftarUlasan)): ?>

                            <?php foreach ($daftarUlasan as $ulasan): ?>

                                <?php

                                $avatarUlasan = jalurMedia(
                                    $ulasan['avatar'] ?? '',
                                    'images',
                                    '../assets/images/default-avatar.png'
                                );

                                ?>

                                <article class="detail-kartu-ulasan">

                                    <div class="ulasan-avatar">

                                        <img
                                            src="<?= aman($avatarUlasan) ?>"
                                            alt="<?= aman($ulasan['name']) ?>"
                                            onerror="this.src='../assets/images/default-avatar.png'"
                                        >

                                    </div>

                                    <div class="ulasan-isi">

                                        <div class="ulasan-kepala">

                                            <div>

                                                <h3>
                                                    <?= aman($ulasan['name']) ?>
                                                </h3>

                                                <span>

                                                    <?= $ulasan['target_type'] === 'song'
                                                        ? 'Lagu'
                                                        : 'Album' ?>:

                                                    <?= aman(
                                                        $ulasan['nama_target'] ?? 'Karya artis'
                                                    ) ?>

                                                </span>

                                            </div>

                                            <time>
                                                <?= date(
                                                    'd M Y',
                                                    strtotime($ulasan['created_at'])
                                                ) ?>
                                            </time>

                                        </div>

                                        <div class="ulasan-rating">

                                            <?php for (
                                                $bintang = 1;
                                                $bintang <= 5;
                                                $bintang++
                                            ): ?>

                                                <i class="bi <?= $bintang <=
                                                    (int) $ulasan['rating']
                                                    ? 'bi-star-fill'
                                                    : 'bi-star' ?>"></i>

                                            <?php endfor; ?>

                                        </div>

                                        <p>
                                            <?= nl2br(aman($ulasan['comment'])) ?>
                                        </p>

                                    </div>

                                </article>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="detail-kosong">

                                <i class="bi bi-chat-square-text"></i>

                                <h3>Belum ada ulasan</h3>

                                <p>
                                    Jadilah pendengar pertama yang memberikan ulasan.
                                </p>

                            </div>

                        <?php endif; ?>

                    </div>

                    <!-- =====================================
                         FORM ULASAN
                    ====================================== -->

                    <div class="detail-form-ulasan" id="form-ulasan">

                        <div class="form-ulasan-judul">

                            <span class="detail-subjudul">
                                BAGIKAN PENDAPATMU
                            </span>

                            <h3>Tulis ulasan</h3>

                            <p>
                                Berikan penilaian untuk lagu atau album artis ini.
                            </p>

                        </div>

                        <?php if (
                            !empty($daftarLagu) ||
                            !empty($daftarAlbum)
                        ): ?>

                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= aman($_SESSION['csrf_detail_artis']) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="ulasan"
                                >

                                <label for="target_type">
                                    Jenis karya
                                </label>

                                <select
                                    name="target_type"
                                    id="target_type"
                                    required
                                >

                                    <?php if (!empty($daftarLagu)): ?>

                                        <option value="song">
                                            Lagu
                                        </option>

                                    <?php endif; ?>

                                    <?php if (!empty($daftarAlbum)): ?>

                                        <option value="album">
                                            Album
                                        </option>

                                    <?php endif; ?>

                                </select>

                                <label for="target_id">
                                    Pilih karya
                                </label>

                                <select
                                    name="target_id"
                                    id="target_id"
                                    required
                                >

                                    <?php foreach ($daftarLagu as $lagu): ?>

                                        <option
                                            value="<?= (int) $lagu['id'] ?>"
                                            data-type="song"
                                        >

                                            <?= aman($lagu['title']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                    <?php foreach ($daftarAlbum as $album): ?>

                                        <option
                                            value="<?= (int) $album['id'] ?>"
                                            data-type="album"
                                        >

                                            <?= aman($album['album_name']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <label for="rating">
                                    Penilaian
                                </label>

                                <select
                                    name="rating"
                                    id="rating"
                                    required
                                >

                                    <option value="">
                                        Pilih penilaian
                                    </option>

                                    <option value="5">
                                        5 - Sangat bagus
                                    </option>

                                    <option value="4">
                                        4 - Bagus
                                    </option>

                                    <option value="3">
                                        3 - Cukup
                                    </option>

                                    <option value="2">
                                        2 - Kurang
                                    </option>

                                    <option value="1">
                                        1 - Tidak sesuai
                                    </option>

                                </select>

                                <label for="comment">
                                    Ulasan
                                </label>

                                <textarea
                                    name="comment"
                                    id="comment"
                                    rows="4"
                                    maxlength="1000"
                                    placeholder="Bagaimana pendapatmu tentang karya ini?"
                                    required
                                ></textarea>

                                <button
                                    type="submit"
                                    class="detail-tombol-kirim-ulasan"
                                >

                                    Kirim ulasan

                                    <i class="bi bi-arrow-right"></i>

                                </button>

                            </form>

                        <?php else: ?>

                            <p class="detail-form-tidak-tersedia">
                                Belum ada lagu atau album yang bisa diberi ulasan.
                            </p>

                        <?php endif; ?>

                    </div>

                </div>

            </section>

        </div>

    </div>

</main>

<!-- =====================================
     JAVASCRIPT DETAIL ARTIS
====================================== -->

<script
    src="../assets/js/user/detail-artis.js"
    data-page-script
></script>

<?php include "../includes/footer.php"; ?>
