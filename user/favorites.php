
<?php
session_start();

date_default_timezone_set('Asia/Jakarta');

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

require_once __DIR__ . '/../config/database.php';

// =====================================
// DATA PENGGUNA
// =====================================
$userId = (int) $_SESSION['user_id'];
$namaPengguna = $_SESSION['name'] ?? 'Pengguna';

// =====================================
// PENGATURAN HALAMAN
// =====================================
$jenisHalaman = 'user';
$judulHalaman = 'Favorit';
$halamanAktif = 'favorites';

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
// PASTIKAN TABEL FAVORITES TERSEDIA
// =====================================
$conn->exec("
    CREATE TABLE IF NOT EXISTS favorites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        song_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unik_user_favorit (user_id, song_id),
        INDEX idx_fav_user (user_id),
        INDEX idx_fav_song (song_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// =====================================
// HAPUS FAVORIT VIA FORM BIASA
// FALLBACK NON-AJAX
// =====================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['aksi'] ?? '') === 'hapus_favorit'
) {
    $songId = (int) ($_POST['song_id'] ?? 0);

    if ($songId > 0) {
        $stmtHapus = $conn->prepare("
            DELETE FROM favorites
            WHERE user_id = ?
            AND song_id = ?
        ");

        $stmtHapus->execute([
            $userId,
            $songId
        ]);
    }

    header("Location: favorites.php?status=dihapus");
    exit;
}

// =====================================
// AMBIL SEMUA LAGU FAVORIT USER
// =====================================
$stmtFav = $conn->prepare("
    SELECT
        songs.id,
        songs.title,
        songs.duration,
        songs.audio_file,
        songs.cover_image,
        artists.artist_name,
        albums.album_name,
        favorites.created_at AS liked_at
    FROM favorites
    INNER JOIN songs
        ON favorites.song_id = songs.id
    LEFT JOIN artists
        ON songs.artist_id = artists.id
    LEFT JOIN albums
        ON songs.album_id = albums.id
    WHERE favorites.user_id = :user_id
    ORDER BY favorites.id DESC
");

$stmtFav->execute([
    ':user_id' => $userId
]);

$daftarFavorit = $stmtFav->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// HITUNG TOTAL DURASI FAVORIT
// =====================================
$totalDurasiFav = 0;

foreach ($daftarFavorit as $lagu) {
    $totalDurasiFav += (int) ($lagu['duration'] ?? 0);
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

        <!-- ISI FAVORITES -->
        <div class="isi-dashboard">

            <!-- BANNER HEADER FAVORIT -->
            <section class="favorit-hero-banner">

                <div class="ikon-hati-hero">
                    <i class="bi bi-heart-fill"></i>
                </div>

                <div class="info-hero-favorit">

                    <span class="label-favorit-tag">
                        KOLEKSI DISUKAI
                    </span>

                    <h1>Lagu <span>Favoritmu.</span></h1>

                    <p>
                        Semua lagu yang kamu beri tanda suka tersimpan di sini
                        dan siap diputar kapan saja.
                    </p>

                    <div class="statistik-playlist mb-0">

                        <span>
                            <i class="bi bi-person-fill"></i>
                            <?= aman($namaPengguna) ?>
                        </span>

                        <span>•</span>

                        <span>
                            <i class="bi bi-heart-fill text-danger"></i>

                            <strong id="jumlahLaguFavText">
                                <?= count($daftarFavorit) ?>
                            </strong>

                            Lagu Disukai
                        </span>

                        <span>•</span>

                        <span>
                            <i class="bi bi-clock"></i>
                            Total <?= formatDurasi($totalDurasiFav) ?>
                        </span>

                    </div>

                </div>

                <?php if (!empty($daftarFavorit)): ?>

                    <button
                        type="button"
                        class="tombol-putar-semua"
                        id="btnPutarSemuaFav"
                    >
                        <i class="bi bi-play-fill"></i>
                        Putar Semua
                    </button>

                <?php endif; ?>

            </section>

            <?php if (!empty($daftarFavorit)): ?>

                <!-- KOTAK DAFTAR LAGU FAVORIT -->
                <section class="kotak-detail-playlist">

                    <div class="header-list-favorit">

                        <div>
                            <h4>Daftar Lagu Disukai</h4>
                            <span>Klik judul lagu untuk langsung memutar</span>
                        </div>

                        <div class="kotak-cari-favorit">
                            <i class="bi bi-search"></i>

                            <input
                                type="text"
                                id="cariLaguFavorit"
                                placeholder="Filter lagu favorit..."
                            >
                        </div>

                    </div>

                    <div
                        class="daftar-lagu-playlist"
                        id="wadahDaftarFavorit"
                    >

                        <?php foreach ($daftarFavorit as $index => $lagu): ?>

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
                                class="baris-lagu-pl baris-favorit-item"
                                data-id="<?= (int) $lagu['id'] ?>"
                                data-index="<?= $index ?>"
                                data-duration="<?= (int) ($lagu['duration'] ?? 0) ?>"
                                data-album="<?= aman($namaAlbum) ?>"
                                data-cari="<?= strtolower(aman($lagu['title'] . ' ' . $namaArtis . ' ' . $namaAlbum)) ?>"
                                data-title="<?= aman($lagu['title']) ?>"
                                data-artist="<?= aman($namaArtis) ?>"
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

                                            <img
                                                src="<?= $coverLagu ?>"
                                                alt="Cover"
                                            >

                                        <?php else: ?>

                                            <i class="bi bi-music-note-beamed"></i>

                                        <?php endif; ?>

                                    </div>

                                    <div class="judul-artis-pl">

                                        <strong>
                                            <?= aman($lagu['title']) ?>
                                        </strong>

                                        <span>
                                            <?= aman($namaArtis) ?>
                                        </span>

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

                                    <button
                                        type="button"
                                        class="tombol-love-baris aktif"
                                        data-id="<?= (int) $lagu['id'] ?>"
                                        title="Hapus dari Favorit"
                                    >
                                        <i class="bi bi-heart-fill"></i>
                                    </button>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </section>

            <?php else: ?>

                <!-- EMPTY STATE JIKA BELUM ADA LAGU FAVORIT -->
                <div class="kotak-kosong-playlist">

                    <div class="ikon-kosong-fav">
                        <i class="bi bi-heart"></i>
                    </div>

                    <h3>Belum Ada Lagu Favorit</h3>

                    <p>
                        Tekan ikon hati
                        (<i class="bi bi-heart-fill text-danger"></i>)
                        pada kartu lagu di halaman Jelajahi untuk
                        menyimpannya ke daftar favoritmu.
                    </p>

                    <a
                        href="explore.php"
                        class="tombol-buat-playlist"
                    >
                        <i class="bi bi-compass"></i>
                        Jelajahi Lagu Sekarang
                    </a>

                </div>

            <?php endif; ?>

            <!-- FOOTER -->
            <footer class="footer-dashboard">
                <p>
                    © <?= date('Y') ?> SONORA. Made for music lovers.
                </p>
            </footer>

        </div>

    </main>

</div>

<!-- OVERLAY SIDEBAR MOBILE -->
<div class="lapisan-sidebar" id="lapisanSidebar"></div>

<!-- SWEETALERT -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- JAVASCRIPT FAVORIT -->
<script data-page-script="favorites">
(function () {

    window.initFavoritesPage = function () {

        const wadahFavorit = document.getElementById('wadahDaftarFavorit');

        if (!wadahFavorit) return;

        if (wadahFavorit.dataset.initialized === 'true') return;

        wadahFavorit.dataset.initialized = 'true';

        // =====================================
        // STATUS NOTIFIKASI
        // =====================================
        const statusPesan = <?= json_encode($status) ?>;

        if (statusPesan === 'dihapus' && typeof Swal !== 'undefined') {

            Swal.fire({
                icon: 'success',
                title: 'Lagu Dihapus',
                text: 'Lagu berhasil dihapus dari daftar favorit.',
                background: '#111c32',
                color: '#ffffff',
                confirmButtonColor: '#4778ff',
                timer: 2000,
                showConfirmButton: false
            });

        }

        // =====================================
        // AMBIL BARIS FAVORIT
        // =====================================
        function ambilBarisAktifList() {

            return Array.from(
                wadahFavorit.querySelectorAll('.baris-favorit-item')
            );

        }

        // =====================================
        // RESET TAMPILAN BARIS
        // =====================================
        function resetTampilanBaris() {

            ambilBarisAktifList().forEach(baris => {

                baris.classList.remove('sedang-diputar');

                const ikon = baris.querySelector('.ikon-play-baris');

                if (ikon) {
                    ikon.className = 'bi bi-play-fill ikon-play-baris';
                }

            });

        }

        // =====================================
        // PUTAR LAGU MENGGUNAKAN PLAYER UTAMA
        // =====================================
        function putarIndeks(idx) {

            const daftarBaris = ambilBarisAktifList();

            if (idx < 0 || idx >= daftarBaris.length) return;

            const player = window.sonoraPlayer;

            if (!player || typeof player.playSingleOrList !== 'function') {

                if (typeof Swal !== 'undefined') {

                    Swal.fire({
                        icon: 'info',
                        title: 'Player Belum Siap',
                        text: 'Pemutar musik SONORA belum tersedia. Coba muat ulang halaman.',
                        background: '#111c32',
                        color: '#ffffff',
                        confirmButtonColor: '#4778ff'
                    });

                }

                return;
            }

            const laguTerpilih = daftarBaris[idx];

            const audioTerpilih = laguTerpilih.dataset.audio;

            if (!audioTerpilih) {

                if (typeof Swal !== 'undefined') {

                    Swal.fire({
                        icon: 'info',
                        title: 'Audio Tidak Tersedia',
                        text: 'File audio untuk lagu ini belum tersedia.',
                        background: '#111c32',
                        color: '#ffffff',
                        confirmButtonColor: '#4778ff'
                    });

                }

                return;
            }

            // Ambil lagu yang memiliki file audio
            const daftarLaguValid = daftarBaris
                .map((baris, index) => ({
                    indexAsli: index,
                    baris: baris
                }))
                .filter(item => item.baris.dataset.audio);

            const indeksDalamDaftar = daftarLaguValid.findIndex(
                item => item.indexAsli === idx
            );

            if (indeksDalamDaftar < 0) return;

            // Susun daftar lagu untuk player SONORA
            const daftarUntukPlayer = daftarLaguValid.map(item => {

                const baris = item.baris;

                return {
                    id: baris.dataset.id,
                    title: baris.dataset.title,
                    artist: baris.dataset.artist,
                    album: baris.dataset.album,
                    duration: baris.dataset.duration,
                    cover: baris.dataset.cover,
                    audio: baris.dataset.audio
                };

            });

            resetTampilanBaris();

            laguTerpilih.classList.add('sedang-diputar');

            const ikon = laguTerpilih.querySelector('.ikon-play-baris');

            if (ikon) {
                ikon.className = 'bi bi-pause-fill ikon-play-baris';
            }

            player.playSingleOrList(
                daftarUntukPlayer,
                indeksDalamDaftar
            );

        }

        // =====================================
        // TOMBOL PUTAR PER LAGU
        // =====================================
        ambilBarisAktifList().forEach((baris, idx) => {

            const tombolPutar = baris.querySelector('.tombol-nomor-putar');

            const judulLagu = baris.querySelector('.judul-artis-pl');

            if (tombolPutar) {

                tombolPutar.addEventListener('click', function () {
                    putarIndeks(idx);
                });

            }

            if (judulLagu) {

                judulLagu.addEventListener('click', function () {
                    putarIndeks(idx);
                });

            }

        });

        // =====================================
        // PUTAR SEMUA LAGU
        // =====================================
        const btnPutarSemua = document.getElementById('btnPutarSemuaFav');

        if (btnPutarSemua) {

            btnPutarSemua.addEventListener('click', function () {
                putarIndeks(0);
            });

        }

        // =====================================
        // FILTER PENCARIAN LAGU FAVORIT
        // =====================================
        const inputCari = document.getElementById('cariLaguFavorit');

        if (inputCari) {

            inputCari.addEventListener('input', function () {

                const kata = this.value.toLowerCase().trim();

                ambilBarisAktifList().forEach(baris => {

                    const teks = baris.dataset.cari || '';

                    baris.style.display = teks.includes(kata) ? 'flex' : 'none';

                });

            });

        }

        // =====================================
        // UNLIKE / HAPUS DARI FAVORIT REAL-TIME
        // =====================================
        wadahFavorit.querySelectorAll('.tombol-love-baris').forEach(btn => {

            btn.addEventListener('click', function () {

                const tombol = this;

                const songId = tombol.dataset.id;

                const baris = tombol.closest('.baris-favorit-item');

                if (!songId || !baris) return;

                tombol.disabled = true;

                const formData = new FormData();

                formData.append('song_id', songId);

                fetch('toggle_favorite.php', {
                    method: 'POST',
                    body: formData
                })

                .then(res => {

                    if (!res.ok) {
                        throw new Error('Gagal menghubungi server.');
                    }

                    return res.json();

                })

                .then(data => {

                    if (data.status === 'removed') {

                        baris.style.opacity = '0';
                        baris.style.transform = 'translateX(15px)';

                        setTimeout(() => {

                            baris.remove();

                            const sisa = ambilBarisAktifList().length;

                            const labelJumlah = document.getElementById(
                                'jumlahLaguFavText'
                            );

                            if (labelJumlah) {
                                labelJumlah.textContent = sisa;
                            }

                            // Jika semua favorit terhapus,
                            // muat ulang untuk menampilkan empty state.
                            if (sisa === 0) {
                                window.location.reload();
                            }

                        }, 220);

                    } else {

                        tombol.disabled = false;

                        if (typeof Swal !== 'undefined') {

                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal Menghapus',
                                text: 'Lagu gagal dihapus dari favorit.',
                                background: '#111c32',
                                color: '#ffffff',
                                confirmButtonColor: '#4778ff'
                            });

                        }

                    }

                })

                .catch(error => {

                    tombol.disabled = false;

                    console.error(error);

                    if (typeof Swal !== 'undefined') {

                        Swal.fire({
                            icon: 'error',
                            title: 'Terjadi Kesalahan',
                            text: 'Tidak dapat menghubungi server.',
                            background: '#111c32',
                            color: '#ffffff',
                            confirmButtonColor: '#4778ff'
                        });

                    }

                });

            });

        });

    };

    // Inisialisasi saat halaman dibuka langsung
    window.initFavoritesPage();

})();
</script>

<!-- FOOTER -->
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
