<?php
session_start();

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/database.php';

// =====================================
// CEK AKSES
// =====================================
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'user'
) {
    header("Location: ../auth/login.php");
    exit;
}

// =====================================
// DATA PENGGUNA
// =====================================
$userId = (int) $_SESSION['user_id'];
$namaPengguna = $_SESSION['name'] ?? 'Pengguna';

// =====================================
// PENGATURAN HALAMAN
// =====================================
$jenisHalaman = 'user';
$judulHalaman = 'Playlist Saya';
$halamanAktif = 'playlist';

// =====================================
// FUNGSI AMAN
// =====================================
function aman($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// =====================================
// FUNGSI FORMAT DURASI
// =====================================
function formatDurasi($detik)
{
    $detik = (int) $detik;

    if ($detik <= 0) {
        return '00:00';
    }

    $menit = floor($detik / 60);
    $sisaDetik = $detik % 60;

    return sprintf('%02d:%02d', $menit, $sisaDetik);
}

// =====================================
// PASTIKAN TABEL PLAYLIST TERSEDIA
// =====================================
$conn->exec("
    CREATE TABLE IF NOT EXISTS playlists (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        playlist_name VARCHAR(150) NOT NULL,
        description TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_playlist_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$conn->exec("
    CREATE TABLE IF NOT EXISTS playlist_songs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        playlist_id INT NOT NULL,
        song_id INT NOT NULL,
        added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unik_playlist_lagu (playlist_id, song_id),
        INDEX idx_ps_playlist (playlist_id),
        INDEX idx_ps_song (song_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// =====================================
// PROSES AKSI POST
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $aksi = $_POST['aksi'] ?? '';

    // =====================================
    // 1. BUAT PLAYLIST BARU
    // =====================================
    if ($aksi === 'tambah_playlist') {

        $namaPlaylist = trim($_POST['playlist_name'] ?? '');
        $deskripsi = trim($_POST['description'] ?? '');

        if ($namaPlaylist === '') {
            header("Location: playlist.php?status=nama_kosong");
            exit;
        }

        $stmt = $conn->prepare("
            INSERT INTO playlists (
                user_id,
                playlist_name,
                description
            )
            VALUES (
                :user_id,
                :nama,
                :deskripsi
            )
        ");

        $stmt->execute([
            ':user_id' => $userId,
            ':nama' => $namaPlaylist,
            ':deskripsi' => $deskripsi !== '' ? $deskripsi : null
        ]);

        $idBaru = $conn->lastInsertId();

        header("Location: playlist.php?id=" . $idBaru . "&status=berhasil_buat");
        exit;
    }

    // =====================================
    // 2. EDIT INFO PLAYLIST
    // =====================================
    if ($aksi === 'edit_playlist') {

        $playlistId = (int) ($_POST['playlist_id'] ?? 0);
        $namaPlaylist = trim($_POST['playlist_name'] ?? '');
        $deskripsi = trim($_POST['description'] ?? '');

        if ($playlistId > 0 && $namaPlaylist !== '') {

            $stmt = $conn->prepare("
                UPDATE playlists
                SET
                    playlist_name = :nama,
                    description = :deskripsi
                WHERE
                    id = :id
                    AND user_id = :user_id
            ");

            $stmt->execute([
                ':nama' => $namaPlaylist,
                ':deskripsi' => $deskripsi !== '' ? $deskripsi : null,
                ':id' => $playlistId,
                ':user_id' => $userId
            ]);
        }

        header("Location: playlist.php?id=" . $playlistId . "&status=berhasil_edit");
        exit;
    }

    // =====================================
    // 3. HAPUS PLAYLIST
    // =====================================
    if ($aksi === 'hapus_playlist') {

        $playlistId = (int) ($_POST['playlist_id'] ?? 0);

        $cek = $conn->prepare("
            SELECT id
            FROM playlists
            WHERE id = ? AND user_id = ?
        ");

        $cek->execute([$playlistId, $userId]);

        if ($cek->fetch()) {

            $conn->prepare("
                DELETE FROM playlist_songs
                WHERE playlist_id = ?
            ")->execute([$playlistId]);

            $conn->prepare("
                DELETE FROM playlists
                WHERE id = ? AND user_id = ?
            ")->execute([$playlistId, $userId]);
        }

        header("Location: playlist.php?status=berhasil_hapus");
        exit;
    }

    // =====================================
    // 4. TAMBAH LAGU KE PLAYLIST
    // =====================================
    if ($aksi === 'tambah_lagu') {

        $playlistId = (int) ($_POST['playlist_id'] ?? 0);
        $songId = (int) ($_POST['song_id'] ?? 0);

        $cek = $conn->prepare("
            SELECT id
            FROM playlists
            WHERE id = ? AND user_id = ?
        ");

        $cek->execute([$playlistId, $userId]);

        if ($cek->fetch() && $songId > 0) {

            $stmt = $conn->prepare("
                INSERT IGNORE INTO playlist_songs (
                    playlist_id,
                    song_id
                )
                VALUES (
                    :pid,
                    :sid
                )
            ");

            $stmt->execute([
                ':pid' => $playlistId,
                ':sid' => $songId
            ]);
        }

        header("Location: playlist.php?id=" . $playlistId . "&status=lagu_ditambah");
        exit;
    }

    // =====================================
    // 5. HAPUS LAGU DARI PLAYLIST
    // =====================================
    if ($aksi === 'hapus_lagu') {

        $playlistId = (int) ($_POST['playlist_id'] ?? 0);
        $songId = (int) ($_POST['song_id'] ?? 0);

        $cek = $conn->prepare("
            SELECT id
            FROM playlists
            WHERE id = ? AND user_id = ?
        ");

        $cek->execute([$playlistId, $userId]);

        if ($cek->fetch() && $songId > 0) {

            $stmt = $conn->prepare("
                DELETE FROM playlist_songs
                WHERE playlist_id = :pid
                AND song_id = :sid
            ");

            $stmt->execute([
                ':pid' => $playlistId,
                ':sid' => $songId
            ]);
        }

        header("Location: playlist.php?id=" . $playlistId . "&status=lagu_dihapus");
        exit;
    }
}

// =====================================
// AMBIL SEMUA PLAYLIST MILIK USER
// =====================================
$stmtPlaylists = $conn->prepare("
    SELECT
        p.id,
        p.playlist_name,
        p.description,
        p.created_at,
        COUNT(ps.song_id) AS jumlah_lagu,
        (
            SELECT s.cover_image
            FROM playlist_songs ps2
            INNER JOIN songs s ON ps2.song_id = s.id
            WHERE
                ps2.playlist_id = p.id
                AND s.cover_image IS NOT NULL
                AND s.cover_image != ''
            ORDER BY ps2.id ASC
            LIMIT 1
        ) AS cover_utama
    FROM playlists p
    LEFT JOIN playlist_songs ps
        ON p.id = ps.playlist_id
    WHERE p.user_id = :user_id
    GROUP BY p.id
    ORDER BY p.id DESC
");

$stmtPlaylists->execute([
    ':user_id' => $userId
]);

$daftarPlaylist = $stmtPlaylists->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// TENTUKAN PLAYLIST AKTIF
// =====================================
$playlistAktifId = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($playlistAktifId === 0 && !empty($daftarPlaylist)) {
    $playlistAktifId = (int) $daftarPlaylist[0]['id'];
}

$playlistAktif = null;

foreach ($daftarPlaylist as $pl) {

    if ((int) $pl['id'] === $playlistAktifId) {
        $playlistAktif = $pl;
        break;
    }
}

// =====================================
// AMBIL LAGU DALAM PLAYLIST
// =====================================
$laguDalamPlaylist = [];
$laguTersediaTambah = [];
$totalDurasiPlaylist = 0;

if ($playlistAktif) {

    $stmtLaguPl = $conn->prepare("
        SELECT
            s.id,
            s.title,
            s.duration,
            s.audio_file,
            s.cover_image,
            a.artist_name,
            al.album_name,
            ps.added_at
        FROM playlist_songs ps
        INNER JOIN songs s
            ON ps.song_id = s.id
        LEFT JOIN artists a
            ON s.artist_id = a.id
        LEFT JOIN albums al
            ON s.album_id = al.id
        WHERE ps.playlist_id = :pid
        ORDER BY ps.id ASC
    ");

    $stmtLaguPl->execute([
        ':pid' => $playlistAktif['id']
    ]);

    $laguDalamPlaylist = $stmtLaguPl->fetchAll(PDO::FETCH_ASSOC);

    foreach ($laguDalamPlaylist as $item) {
        $totalDurasiPlaylist += (int) ($item['duration'] ?? 0);
    }

    // =====================================
    // AMBIL LAGU YANG BELUM MASUK PLAYLIST
    // =====================================
    $stmtKatalog = $conn->prepare("
        SELECT
            s.id,
            s.title,
            s.duration,
            s.cover_image,
            a.artist_name,
            al.album_name
        FROM songs s
        LEFT JOIN artists a
            ON s.artist_id = a.id
        LEFT JOIN albums al
            ON s.album_id = al.id
        WHERE s.id NOT IN (
            SELECT song_id
            FROM playlist_songs
            WHERE playlist_id = :pid
        )
        ORDER BY s.title ASC
    ");

    $stmtKatalog->execute([
        ':pid' => $playlistAktif['id']
    ]);

    $laguTersediaTambah = $stmtKatalog->fetchAll(PDO::FETCH_ASSOC);
}

// =====================================
// STATUS NOTIFIKASI
// =====================================
$status = $_GET['status'] ?? '';

// =====================================
// HEADER
// =====================================
require_once __DIR__ . '/../includes/header.php';
?>

<div class="bungkus-dashboard">

    <!-- SIDEBAR -->
    <?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>

    <!-- KONTEN UTAMA -->
    <main class="konten-utama konten-dengan-player">

        <!-- NAVBAR -->
        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

        <!-- ISI PLAYLIST -->
        <div class="isi-dashboard">

            <!-- HEADER PLAYLIST -->
            <section class="playlist-header-banner">

                <div>
                    <span class="label-sapaan">
                        <i class="bi bi-collection-play-fill"></i>
                        KURASI MUSIKMU SENDIRI
                    </span>

                    <h1>Atur Irama <span>Pilihanmu.</span></h1>

                    <p>
                        Buat playlist untuk setiap suasana hati, kumpulkan lagu favorit,
                        dan putar berurutan kapan saja.
                    </p>
                </div>

                <button
                    type="button"
                    class="tombol-buat-playlist"
                    id="btnBukaModalBuat"
                >
                    <i class="bi bi-plus-lg"></i>
                    Buat Playlist Baru
                </button>

            </section>

            <?php if (!empty($daftarPlaylist)): ?>

                <!-- DAFTAR PLAYLIST -->
                <section class="bagian-dashboard mt-0">

                    <div class="judul-bagian">
                        <span>DAFTAR PLAYLIST (<?= count($daftarPlaylist) ?>)</span>
                        <h3>Koleksi Playlist Kamu</h3>
                    </div>

                    <div class="kisi-playlist-user">

                        <?php foreach ($daftarPlaylist as $pl): ?>

                            <?php
                            $sedangDipilih = (
                                $playlistAktif &&
                                (int) $pl['id'] === (int) $playlistAktif['id']
                            );
                            ?>

                            <a
                                href="playlist.php?id=<?= (int) $pl['id'] ?>"
                                class="kartu-playlist-item <?= $sedangDipilih ? 'aktif' : '' ?>"
                            >

                                <div class="cover-playlist-item">

                                    <?php if (!empty($pl['cover_utama'])): ?>

                                        <img
                                            src="../assets/images/<?= aman(basename($pl['cover_utama'])) ?>"
                                            alt="Cover Playlist"
                                        >

                                    <?php else: ?>

                                        <div class="placeholder-playlist-cover">
                                            <i class="bi bi-music-note-list"></i>
                                        </div>

                                    <?php endif; ?>

                                    <?php if ($sedangDipilih): ?>

                                        <span class="badge-sedang-dibuka">
                                            Dibuka
                                        </span>

                                    <?php endif; ?>

                                </div>

                                <div class="info-playlist-item">
                                    <h4><?= aman($pl['playlist_name']) ?></h4>
                                    <p><?= (int) $pl['jumlah_lagu'] ?> Lagu</p>
                                </div>

                            </a>

                        <?php endforeach; ?>

                    </div>

                </section>

                <!-- DETAIL PLAYLIST -->
                <?php if ($playlistAktif): ?>

                    <section class="kotak-detail-playlist">

                        <!-- HEADER DETAIL -->
                        <div class="detail-playlist-top">

                            <div class="detail-playlist-sampul">

                                <?php if (!empty($playlistAktif['cover_utama'])): ?>

                                    <img
                                        src="../assets/images/<?= aman(basename($playlistAktif['cover_utama'])) ?>"
                                        alt="Cover"
                                    >

                                <?php else: ?>

                                    <div class="placeholder-playlist-besar">
                                        <i class="bi bi-collection-play-fill"></i>
                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="detail-playlist-meta">

                                <span class="label-playlist-tag">
                                    PLAYLIST PRIBADI
                                </span>

                                <h2>
                                    <?= aman($playlistAktif['playlist_name']) ?>
                                </h2>

                                <p class="deskripsi-playlist">
                                    <?= !empty($playlistAktif['description'])
                                        ? aman($playlistAktif['description'])
                                        : 'Belum ada deskripsi untuk playlist ini.' ?>
                                </p>

                                <div class="statistik-playlist">

                                    <span>
                                        <i class="bi bi-person-fill"></i>
                                        <?= aman($namaPengguna) ?>
                                    </span>

                                    <span>•</span>

                                    <span>
                                        <i class="bi bi-music-note-beamed"></i>
                                        <?= count($laguDalamPlaylist) ?> Lagu
                                    </span>

                                    <span>•</span>

                                    <span>
                                        <i class="bi bi-clock"></i>
                                        Total <?= formatDurasi($totalDurasiPlaylist) ?>
                                    </span>

                                </div>

                                <div class="aksi-detail-playlist">

                                    <?php if (!empty($laguDalamPlaylist)): ?>

                                        <button
                                            type="button"
                                            class="tombol-putar-semua"
                                            id="btnPutarSemua"
                                        >
                                            <i class="bi bi-play-fill"></i>
                                            Putar Semua
                                        </button>

                                    <?php endif; ?>

                                    <button
                                        type="button"
                                        class="tombol-tambah-lagu-pl"
                                        id="btnBukaModalLagu"
                                    >
                                        <i class="bi bi-plus-circle"></i>
                                        Tambah Lagu
                                    </button>

                                    <button
                                        type="button"
                                        class="tombol-ikon-pl"
                                        id="btnBukaModalEdit"
                                        title="Edit Playlist"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </button>

                                    <form
                                        action="playlist.php"
                                        method="POST"
                                        class="d-inline"
                                        id="formHapusPlaylist"
                                    >

                                        <input
                                            type="hidden"
                                            name="aksi"
                                            value="hapus_playlist"
                                        >

                                        <input
                                            type="hidden"
                                            name="playlist_id"
                                            value="<?= (int) $playlistAktif['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="tombol-ikon-pl hapus"
                                            title="Hapus Playlist"
                                        >
                                            <i class="bi bi-trash3"></i>
                                        </button>

                                    </form>

                                </div>

                            </div>

                        </div>

                        <!-- DAFTAR LAGU -->
                        <div class="daftar-lagu-playlist">

                            <?php if (!empty($laguDalamPlaylist)): ?>

                                <?php foreach ($laguDalamPlaylist as $index => $lagu): ?>

                                    <?php
                                    $coverLagu = !empty($lagu['cover_image'])
                                        ? '../assets/images/' . aman(basename($lagu['cover_image']))
                                        : '';

                                    $fileAudio = !empty($lagu['audio_file'])
                                        ? '../assets/music/' . aman(basename($lagu['audio_file']))
                                        : '';

                                    $namaArtis = $lagu['artist_name'] ?? 'Artis Tidak Diketahui';
                                    $namaAlbum = $lagu['album_name'] ?? 'Single';
                                    ?>

                                    <div
                                        class="baris-lagu-pl"
                                        data-index="<?= $index ?>"
                                        data-id="<?= (int) $lagu['id'] ?>"
                                        data-title="<?= aman($lagu['title']) ?>"
                                        data-artist="<?= aman($namaArtis) ?>"
                                        data-album="<?= aman($namaAlbum) ?>"
                                        data-duration="<?= (int) $lagu['duration'] ?>"
                                        data-cover="<?= $coverLagu ?>"
                                        data-audio="<?= $fileAudio ?>"
                                    >

                                        <div class="kiri-baris-lagu">

                                            <button
                                                type="button"
                                                class="tombol-nomor-putar"
                                                title="Putar lagu"
                                            >
                                                <span class="nomor-urut">
                                                    <?= $index + 1 ?>
                                                </span>

                                                <i class="bi bi-play-fill ikon-play-baris"></i>
                                            </button>

                                            <div class="thumb-lagu-pl">

                                                <?php if ($coverLagu !== ''): ?>

                                                    <img src="<?= $coverLagu ?>" alt="Cover">

                                                <?php else: ?>

                                                    <i class="bi bi-music-note-beamed"></i>

                                                <?php endif; ?>

                                            </div>

                                            <div class="judul-artis-pl">
                                                <strong><?= aman($lagu['title']) ?></strong>
                                                <span><?= aman($namaArtis) ?></span>
                                            </div>

                                        </div>

                                        <div class="tengah-baris-lagu">
                                            <i class="bi bi-disc"></i>
                                            <?= aman($namaAlbum) ?>
                                        </div>

                                        <div class="kanan-baris-lagu">

                                            <span class="durasi-pl">
                                                <?= formatDurasi($lagu['duration']) ?>
                                            </span>

                                            <form
                                                action="playlist.php"
                                                method="POST"
                                                class="form-hapus-lagu-pl"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="aksi"
                                                    value="hapus_lagu"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="playlist_id"
                                                    value="<?= (int) $playlistAktif['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="song_id"
                                                    value="<?= (int) $lagu['id'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="tombol-keluarkan-lagu"
                                                    title="Hapus dari playlist"
                                                >
                                                    <i class="bi bi-x-lg"></i>
                                                </button>

                                            </form>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <div class="kotak-kosong-explore my-3">
                                    <i class="bi bi-music-note-list"></i>
                                    <h4>Playlist Masih Kosong</h4>
                                    <p>
                                        Klik tombol <strong>"Tambah Lagu"</strong>
                                        di atas untuk mengisi playlist ini.
                                    </p>
                                </div>

                            <?php endif; ?>

                        </div>

                    </section>

                <?php endif; ?>

            <?php else: ?>

                <!-- EMPTY STATE -->
                <div class="kotak-kosong-playlist">

                    <div class="ikon-kosong-pl">
                        <i class="bi bi-collection-play"></i>
                    </div>

                    <h3>Kamu Belum Memiliki Playlist</h3>

                    <p>
                        Mulai buat playlist pertamamu dan susun lagu-lagu favoritmu
                        di SONORA sekarang juga.
                    </p>

                    <button
                        type="button"
                        class="tombol-buat-playlist"
                        id="btnBukaModalBuatKosong"
                    >
                        <i class="bi bi-plus-lg"></i>
                        Buat Playlist Pertama
                    </button>

                </div>

            <?php endif; ?>

            <!-- FOOTER HALAMAN -->
            <footer class="footer-dashboard">
                <p>© <?= date('Y') ?> SONORA. Made for music lovers.</p>
            </footer>

        </div>

    </main>

</div>

<!-- =====================================
     MODAL BOX 1: BUAT PLAYLIST BARU
====================================== -->
<div class="lapisan-modal-pl" id="lapisanModalPl"></div>

<div class="kotak-modal-pl" id="modalBuatPlaylist">

    <div class="header-modal-pl">
        <span>
            <i class="bi bi-plus-circle-fill"></i>
            BUAT PLAYLIST BARU
        </span>

        <button type="button" class="tutup-modal-pl" data-close>
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <form action="playlist.php" method="POST" class="form-modal-pl">

        <input type="hidden" name="aksi" value="tambah_playlist">

        <div class="grup-input-pl">
            <label>Nama Playlist *</label>

            <input
                type="text"
                name="playlist_name"
                placeholder="Contoh: Fokus Ngoding, Chill Malam..."
                required
                maxlength="150"
            >
        </div>

        <div class="grup-input-pl">
            <label>Deskripsi (Opsional)</label>

            <textarea
                name="description"
                rows="3"
                placeholder="Ceritakan suasana playlist ini..."
            ></textarea>
        </div>

        <div class="footer-modal-pl">
            <button type="button" class="btn-batal-pl" data-close>
                Batal
            </button>

            <button type="submit" class="btn-simpan-pl">
                Simpan Playlist
            </button>
        </div>

    </form>

</div>

<!-- =====================================
     MODAL BOX 2: EDIT PLAYLIST
====================================== -->
<?php if ($playlistAktif): ?>

    <div class="kotak-modal-pl" id="modalEditPlaylist">

        <div class="header-modal-pl">
            <span>
                <i class="bi bi-pencil-square"></i>
                EDIT PLAYLIST
            </span>

            <button type="button" class="tutup-modal-pl" data-close>
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <form action="playlist.php" method="POST" class="form-modal-pl">

            <input type="hidden" name="aksi" value="edit_playlist">

            <input
                type="hidden"
                name="playlist_id"
                value="<?= (int) $playlistAktif['id'] ?>"
            >

            <div class="grup-input-pl">
                <label>Nama Playlist *</label>

                <input
                    type="text"
                    name="playlist_name"
                    value="<?= aman($playlistAktif['playlist_name']) ?>"
                    required
                    maxlength="150"
                >
            </div>

            <div class="grup-input-pl">
                <label>Deskripsi</label>

                <textarea name="description" rows="3"><?= aman($playlistAktif['description'] ?? '') ?></textarea>
            </div>

            <div class="footer-modal-pl">
                <button type="button" class="btn-batal-pl" data-close>
                    Batal
                </button>

                <button type="submit" class="btn-simpan-pl">
                    Perbarui
                </button>
            </div>

        </form>

    </div>

    <!-- =====================================
         MODAL BOX 3: TAMBAH LAGU
    ====================================== -->
    <div class="kotak-modal-pl modal-pilih-lagu" id="modalTambahLagu">

        <div class="header-modal-pl">
            <span>
                <i class="bi bi-music-note-beamed"></i>
                TAMBAH LAGU KE PLAYLIST
            </span>

            <button type="button" class="tutup-modal-pl" data-close>
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="isi-modal-pilih-lagu">

            <div class="kotak-cari-modal">
                <i class="bi bi-search"></i>

                <input
                    type="text"
                    id="filterLaguModal"
                    placeholder="Filter judul lagu atau artis..."
                >
            </div>

            <?php if (!empty($laguTersediaTambah)): ?>

                <div class="daftar-pilihan-lagu" id="daftarPilihanLagu">

                    <?php foreach ($laguTersediaTambah as $lagu): ?>

                        <div
                            class="item-pilihan-lagu"
                            data-cari="<?= strtolower(aman($lagu['title'] . ' ' . ($lagu['artist_name'] ?? ''))) ?>"
                        >

                            <div class="info-item-pilihan">

                                <div class="thumb-kecil-pl">

                                    <?php if (!empty($lagu['cover_image'])): ?>

                                        <img
                                            src="../assets/images/<?= aman(basename($lagu['cover_image'])) ?>"
                                            alt="Cover"
                                        >

                                    <?php else: ?>

                                        <i class="bi bi-music-note"></i>

                                    <?php endif; ?>

                                </div>

                                <div>
                                    <strong><?= aman($lagu['title']) ?></strong>

                                    <span>
                                        <?= aman($lagu['artist_name'] ?? 'Artis Tidak Diketahui') ?>
                                        •
                                        <?= formatDurasi($lagu['duration']) ?>
                                    </span>
                                </div>

                            </div>

                            <form action="playlist.php" method="POST">

                                <input
                                    type="hidden"
                                    name="aksi"
                                    value="tambah_lagu"
                                >

                                <input
                                    type="hidden"
                                    name="playlist_id"
                                    value="<?= (int) $playlistAktif['id'] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="song_id"
                                    value="<?= (int) $lagu['id'] ?>"
                                >

                                <button type="submit" class="btn-pilih-lagu-item">
                                    <i class="bi bi-plus-lg"></i>
                                    Tambah
                                </button>

                            </form>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="kotak-kosong-explore my-2">
                    <i class="bi bi-check2-circle"></i>
                    <h4>Semua Lagu Sudah Ditambahkan</h4>
                    <p>
                        Seluruh koleksi lagu di katalog sudah ada
                        di dalam playlist ini.
                    </p>
                </div>

            <?php endif; ?>

        </div>

    </div>

<?php endif; ?>

<!-- =====================================
     OVERLAY SIDEBAR MOBILE
====================================== -->
<div class="lapisan-sidebar" id="lapisanSidebar"></div>

<!-- =====================================
     SWEETALERT
====================================== -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- =====================================
     JAVASCRIPT PLAYLIST
====================================== -->
<script data-page-script="playlist">
(function () {

    window.initPlaylistPage = function () {

        const halamanPlaylist = document.querySelector('.playlist-header-banner');

        if (!halamanPlaylist) return;

        if (halamanPlaylist.dataset.initialized === 'true') return;

        halamanPlaylist.dataset.initialized = 'true';

        // =====================================
        // NOTIFIKASI SWEETALERT STATUS
        // =====================================
        const statusPesan = <?= json_encode($status) ?>;

        const daftarNotif = {
            berhasil_buat: {
                icon: 'success',
                title: 'Playlist Dibuat!',
                text: 'Playlist barumu siap diisi lagu.'
            },

            berhasil_edit: {
                icon: 'success',
                title: 'Playlist Diperbarui!',
                text: 'Perubahan berhasil disimpan.'
            },

            berhasil_hapus: {
                icon: 'success',
                title: 'Playlist Dihapus',
                text: 'Playlist telah dihapus dari koleksimu.'
            },

            lagu_ditambah: {
                icon: 'success',
                title: 'Lagu Ditambahkan',
                text: 'Lagu berhasil masuk ke playlist.'
            },

            lagu_dihapus: {
                icon: 'info',
                title: 'Lagu Dihapus',
                text: 'Lagu dikeluarkan dari playlist.'
            },

            nama_kosong: {
                icon: 'warning',
                title: 'Nama Wajib Diisi',
                text: 'Silakan masukkan nama playlist.'
            }
        };

        if (
            daftarNotif[statusPesan] &&
            typeof Swal !== 'undefined'
        ) {
            Swal.fire({
                icon: daftarNotif[statusPesan].icon,
                title: daftarNotif[statusPesan].title,
                text: daftarNotif[statusPesan].text,
                background: '#111c32',
                color: '#ffffff',
                confirmButtonColor: '#4778ff',
                timer: 2200,
                showConfirmButton: false
            });
        }

        // =====================================
        // KONTROL MODAL
        // =====================================
        const lapisanModal = document.getElementById('lapisanModalPl');

        const modalBuat = document.getElementById('modalBuatPlaylist');
        const modalEdit = document.getElementById('modalEditPlaylist');
        const modalLagu = document.getElementById('modalTambahLagu');

        function bukaModal(el) {

            if (!el || !lapisanModal) return;

            lapisanModal.classList.add('tampil');
            el.classList.add('tampil');
        }

        function tutupSemuaModal() {

            if (lapisanModal) {
                lapisanModal.classList.remove('tampil');
            }

            document.querySelectorAll('.kotak-modal-pl').forEach(modal => {
                modal.classList.remove('tampil');
            });
        }

        const btnBuat1 = document.getElementById('btnBukaModalBuat');
        const btnBuat2 = document.getElementById('btnBukaModalBuatKosong');
        const btnEdit = document.getElementById('btnBukaModalEdit');
        const btnLagu = document.getElementById('btnBukaModalLagu');

        if (btnBuat1) {
            btnBuat1.addEventListener('click', () => bukaModal(modalBuat));
        }

        if (btnBuat2) {
            btnBuat2.addEventListener('click', () => bukaModal(modalBuat));
        }

        if (btnEdit) {
            btnEdit.addEventListener('click', () => bukaModal(modalEdit));
        }

        if (btnLagu) {
            btnLagu.addEventListener('click', () => bukaModal(modalLagu));
        }

        if (lapisanModal) {
            lapisanModal.addEventListener('click', tutupSemuaModal);
        }

        document.querySelectorAll('[data-close]').forEach(btn => {
            btn.addEventListener('click', tutupSemuaModal);
        });

        // =====================================
        // KONFIRMASI HAPUS PLAYLIST
        // =====================================
        const formHapusPl = document.getElementById('formHapusPlaylist');

        if (formHapusPl) {

            formHapusPl.addEventListener('submit', function (e) {

                e.preventDefault();

                if (typeof Swal === 'undefined') {
                    return;
                }

                Swal.fire({
                    title: 'Hapus playlist ini?',
                    text: 'Semua daftar lagu di dalam playlist ini akan ikut terhapus.',
                    icon: 'warning',
                    background: '#111c32',
                    color: '#ffffff',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#e74c3c',
                    cancelButtonColor: '#34425f'
                }).then(res => {

                    if (res.isConfirmed) {
                        formHapusPl.submit();
                    }

                });

            });
        }

        // =====================================
        // FILTER LAGU DI MODAL
        // =====================================
        const inputFilterModal = document.getElementById('filterLaguModal');

        if (inputFilterModal) {

            inputFilterModal.addEventListener('input', function () {

                const kata = this.value.toLowerCase().trim();

                document.querySelectorAll('.item-pilihan-lagu').forEach(item => {

                    const teks = item.dataset.cari || '';

                    item.style.display = teks.includes(kata) ? 'flex' : 'none';

                });

            });
        }

        // =====================================
        // KONFIRMASI HAPUS LAGU
        // =====================================
        document.querySelectorAll('.form-hapus-lagu-pl').forEach(form => {

            form.addEventListener('submit', function (e) {

                e.preventDefault();

                if (typeof Swal === 'undefined') {
                    return;
                }

                Swal.fire({
                    title: 'Keluarkan lagu?',
                    text: 'Lagu ini akan dihapus dari playlist.',
                    icon: 'warning',
                    background: '#111c32',
                    color: '#ffffff',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#e74c3c',
                    cancelButtonColor: '#34425f'
                }).then(res => {

                    if (res.isConfirmed) {
                        form.submit();
                    }

                });

            });

        });

        // =====================================
        // INTEGRASI PLAYER SONORA
        // =====================================
        const barisLaguList = Array.from(
            document.querySelectorAll('.baris-lagu-pl')
        );

        function ambilDaftarLaguValid() {

            return barisLaguList
                .map((baris, index) => {

                    return {
                        indexAsli: index,
                        id: baris.dataset.id,
                        title: baris.dataset.title,
                        artist: baris.dataset.artist,
                        album: baris.dataset.album,
                        duration: baris.dataset.duration,
                        cover: baris.dataset.cover,
                        audio: baris.dataset.audio
                    };

                })
                .filter(lagu => lagu.audio);
        }

        function putarPlaylist(indexAwal) {

            const player = window.sonoraPlayer;

            if (!player || typeof player.playSingleOrList !== 'function') {

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Player belum siap',
                        text: 'Pemutar musik SONORA belum tersedia. Coba muat ulang halaman.',
                        background: '#111c32',
                        color: '#ffffff',
                        confirmButtonColor: '#4778ff'
                    });
                }

                return;
            }

            const daftarLagu = ambilDaftarLaguValid();

            if (daftarLagu.length === 0) {

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Audio tidak tersedia',
                        text: 'Belum ada file audio yang dapat diputar di playlist ini.',
                        background: '#111c32',
                        color: '#ffffff',
                        confirmButtonColor: '#4778ff'
                    });
                }

                return;
            }

            const indeksDalamDaftar = daftarLagu.findIndex(
                lagu => lagu.indexAsli === indexAwal
            );

            if (indeksDalamDaftar < 0) return;

            const daftarUntukPlayer = daftarLagu.map(lagu => ({
                id: lagu.id,
                title: lagu.title,
                artist: lagu.artist,
                album: lagu.album,
                duration: lagu.duration,
                cover: lagu.cover,
                audio: lagu.audio
            }));

            player.playSingleOrList(
                daftarUntukPlayer,
                indeksDalamDaftar
            );
        }

        // =====================================
        // TOMBOL PUTAR PER LAGU
        // =====================================
        barisLaguList.forEach((baris, index) => {

            const tombolPutar = baris.querySelector('.tombol-nomor-putar');
            const informasiLagu = baris.querySelector('.judul-artis-pl');

            if (tombolPutar) {
                tombolPutar.addEventListener('click', () => {
                    putarPlaylist(index);
                });
            }

            if (informasiLagu) {
                informasiLagu.addEventListener('click', () => {
                    putarPlaylist(index);
                });
            }

        });

        // =====================================
        // PUTAR SEMUA LAGU
        // =====================================
        const btnPutarSemua = document.getElementById('btnPutarSemua');

        if (btnPutarSemua) {

            btnPutarSemua.addEventListener('click', () => {
                putarPlaylist(0);
            });

        }

    };

    // Inisialisasi ketika halaman dibuka langsung
    window.initPlaylistPage();

})();
</script>

<!-- =====================================
     FOOTER
====================================== -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>