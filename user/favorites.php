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

$userId = (int) $_SESSION['user_id'];
$namaPengguna = $_SESSION['name'] ?? 'Pengguna';

// Pastikan tabel favorites tersedia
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

// Hapus dari favorit jika dikirim via form biasa (fallback non-AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus_favorit') {
    $songId = (int) ($_POST['song_id'] ?? 0);
    if ($songId > 0) {
        $stmtHapus = $conn->prepare("DELETE FROM favorites WHERE user_id = ? AND song_id = ?");
        $stmtHapus->execute([$userId, $songId]);
    }
    header("Location: favorites.php?status=dihapus");
    exit;
}

// Ambil semua lagu favorit user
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
    INNER JOIN songs ON favorites.song_id = songs.id
    LEFT JOIN artists ON songs.artist_id = artists.id
    LEFT JOIN albums ON songs.album_id = albums.id
    WHERE favorites.user_id = :user_id
    ORDER BY favorites.id DESC
");
$stmtFav->execute([':user_id' => $userId]);
$daftarFavorit = $stmtFav->fetchAll();

$totalDurasiFav = 0;
foreach ($daftarFavorit as $lagu) {
    $totalDurasiFav += (int) ($lagu['duration'] ?? 0);
}

$status = $_GET['status'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lagu Favorit - SONORA</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap"
        rel="stylesheet">

    <!-- CSS User -->
    <link rel="stylesheet" href="../assets/css/user/user.css?v=5">
    <link rel="stylesheet" href="../assets/css/user.css?v=5">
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

                <a href="explore.php" class="tautan-menu">
                    <i class="bi bi-compass"></i>
                    <span>Jelajahi</span>
                </a>

                <a href="songs.php" class="tautan-menu">
                    <i class="bi bi-music-note-list"></i>
                    <span>Semua Lagu</span>
                </a>
            </nav>

            <div class="judul-menu">KOLEKSI SAYA</div>

            <nav class="daftar-menu">
                <a href="playlist.php" class="tautan-menu">
                    <i class="bi bi-collection-play"></i>
                    <span>Playlist</span>
                </a>

                <a href="favorites.php" class="tautan-menu aktif">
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
                    <span>KOLEKSI KESUKAANMU</span>
                    <h2>Favorit</h2>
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


            <!-- ISI FAVORITES -->
            <div class="isi-dashboard">

                <!-- BANNER HEADER FAVORIT -->
                <section class="favorit-hero-banner">
                    <div class="ikon-hati-hero">
                        <i class="bi bi-heart-fill"></i>
                    </div>

                    <div class="info-hero-favorit">
                        <span class="label-favorit-tag">KOLEKSI DISUKAI</span>
                        <h1>Lagu <span>Favoritmu.</span></h1>
                        <p>
                            Semua lagu yang kamu beri tanda suka tersimpan di sini
                            dan siap diputar kapan saja.
                        </p>

                        <div class="statistik-playlist mb-0">
                            <span><i class="bi bi-person-fill"></i> <?= aman($namaPengguna) ?></span>
                            <span>•</span>
                            <span><i class="bi bi-heart-fill text-danger"></i> <strong
                                    id="jumlahLaguFavText"><?= count($daftarFavorit) ?></strong> Lagu Disukai</span>
                            <span>•</span>
                            <span><i class="bi bi-clock"></i> Total <?= formatDurasi($totalDurasiFav) ?></span>
                        </div>
                    </div>

                    <?php if (!empty($daftarFavorit)): ?>
                    <button type="button" class="tombol-putar-semua" id="btnPutarSemuaFav">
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
                            <input type="text" id="cariLaguFavorit" placeholder="Filter lagu favorit...">
                        </div>
                    </div>

                    <div class="daftar-lagu-playlist" id="wadahDaftarFavorit">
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

                        <div class="baris-lagu-pl baris-favorit-item" data-id="<?= (int) $lagu['id'] ?>"
                            data-cari="<?= strtolower(aman($lagu['title'] . ' ' . $namaArtis . ' ' . $namaAlbum)) ?>"
                            data-title="<?= aman($lagu['title']) ?>" data-artist="<?= aman($namaArtis) ?>"
                            data-cover="<?= $coverLagu ?>" data-audio="<?= $fileAudio ?>">

                            <div class="kiri-baris-lagu">
                                <button type="button" class="tombol-nomor-putar" title="Putar lagu">
                                    <span class="nomor-urut"><?= $index + 1 ?></span>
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
                                <i class="bi bi-disc"></i> <?= aman($namaAlbum) ?>
                            </div>

                            <div class="kanan-baris-lagu">
                                <span class="durasi-pl"><?= formatDurasi($lagu['duration']) ?></span>

                                <button type="button" class="tombol-love-baris aktif" data-id="<?= (int) $lagu['id'] ?>"
                                    title="Hapus dari Favorit">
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
                        Tekan ikon hati (<i class="bi bi-heart-fill text-danger"></i>) pada kartu lagu
                        di halaman Jelajahi untuk menyimpannya ke daftar favoritmu.
                    </p>
                    <a href="explore.php" class="tombol-buat-playlist">
                        <i class="bi bi-compass"></i>
                        Jelajahi Lagu Sekarang
                    </a>
                </div>

                <?php endif; ?>


                <!-- FOOTER -->
                <footer class="footer-dashboard">
                    <p>© <?= date('Y') ?> SONORA. Made for music lovers.</p>
                </footer>

            </div>

        </main>

    </div>


    <!-- MINI AUDIO PLAYER BAWAH -->
    <div class="mini-player" id="miniPlayer">
        <div class="mini-player-info">
            <div class="mini-player-cover" id="playerCover">
                <i class="bi bi-music-note-beamed"></i>
            </div>
            <div class="mini-player-teks">
                <strong id="playerTitle">Pilih lagu untuk diputar</strong>
                <span id="playerArtist">SONORA Music Player</span>
            </div>
        </div>

        <div class="mini-player-kontrol">
            <button type="button" class="tombol-skip-pl" id="btnPrevTrack" title="Sebelumnya">
                <i class="bi bi-skip-start-fill"></i>
            </button>

            <button type="button" class="tombol-kontrol-utama" id="btnPlayPause" title="Putar / Jeda">
                <i class="bi bi-play-fill" id="iconPlayPause"></i>
            </button>

            <button type="button" class="tombol-skip-pl" id="btnNextTrack" title="Berikutnya">
                <i class="bi bi-skip-end-fill"></i>
            </button>

            <div class="mini-player-progres">
                <span id="waktuSekarang">00:00</span>
                <input type="range" id="seekBar" value="0" min="0" max="100" step="1">
                <span id="waktuTotal">00:00</span>
            </div>
        </div>

        <audio id="audioUtama" preload="metadata"></audio>
    </div>


    <!-- OVERLAY SIDEBAR MOBILE -->
    <div class="lapisan-sidebar" id="lapisanSidebar"></div>


    <!-- SWEETALERT -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- JAVASCRIPT USER -->
    <script src="../assets/js/user.js"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const audio = document.getElementById('audioUtama');
        const miniPlayer = document.getElementById('miniPlayer');
        const btnPlayPause = document.getElementById('btnPlayPause');
        const iconPlayPause = document.getElementById('iconPlayPause');
        const btnPrev = document.getElementById('btnPrevTrack');
        const btnNext = document.getElementById('btnNextTrack');
        const playerTitle = document.getElementById('playerTitle');
        const playerArtist = document.getElementById('playerArtist');
        const playerCover = document.getElementById('playerCover');
        const seekBar = document.getElementById('seekBar');
        const waktuSekarang = document.getElementById('waktuSekarang');
        const waktuTotal = document.getElementById('waktuTotal');

        let indeksAktif = -1;

        function ambilBarisAktifList() {
            return Array.from(document.querySelectorAll('.baris-favorit-item'));
        }

        function formatWaktu(detik) {
            if (isNaN(detik) || detik < 0) return '00:00';
            const m = Math.floor(detik / 60);
            const s = Math.floor(detik % 60);
            return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        }

        function resetTampilanBaris() {
            ambilBarisAktifList().forEach(baris => {
                baris.classList.remove('sedang-diputar');
                const ikon = baris.querySelector('.ikon-play-baris');
                if (ikon) ikon.className = 'bi bi-play-fill ikon-play-baris';
            });
        }

        function putarIndeks(idx) {
            const list = ambilBarisAktifList();
            if (idx < 0 || idx >= list.length) return;

            const baris = list[idx];
            const srcAudio = baris.dataset.audio;

            if (!srcAudio) {
                Swal.fire({
                    icon: 'info',
                    title: 'Audio tidak tersedia',
                    text: 'File audio untuk lagu ini belum tersedia.',
                    background: '#111c32',
                    color: '#ffffff',
                    confirmButtonColor: '#4778ff'
                });
                return;
            }

            if (indeksAktif === idx) {
                if (audio.paused) audio.play();
                else audio.pause();
                return;
            }

            indeksAktif = idx;
            resetTampilanBaris();
            baris.classList.add('sedang-diputar');

            playerTitle.textContent = baris.dataset.title;
            playerArtist.textContent = baris.dataset.artist;

            if (baris.dataset.cover) {
                playerCover.innerHTML = '<img src="' + baris.dataset.cover + '" alt="Cover">';
            } else {
                playerCover.innerHTML = '<i class="bi bi-music-note-beamed"></i>';
            }

            miniPlayer.classList.add('tampil');
            audio.src = srcAudio;
            audio.play();
        }

        ambilBarisAktifList().forEach((baris, idx) => {
            baris.querySelector('.tombol-nomor-putar').addEventListener('click', () => putarIndeks(
                idx));
            baris.querySelector('.judul-artis-pl').addEventListener('click', () => putarIndeks(idx));
        });

        const btnPutarSemua = document.getElementById('btnPutarSemuaFav');
        if (btnPutarSemua) {
            btnPutarSemua.addEventListener('click', () => putarIndeks(0));
        }

        btnPrev.addEventListener('click', () => {
            if (indeksAktif > 0) putarIndeks(indeksAktif - 1);
        });

        btnNext.addEventListener('click', () => {
            const list = ambilBarisAktifList();
            if (indeksAktif >= 0 && indeksAktif < list.length - 1) {
                putarIndeks(indeksAktif + 1);
            }
        });

        btnPlayPause.addEventListener('click', () => {
            if (!audio.src) return;
            if (audio.paused) audio.play();
            else audio.pause();
        });

        audio.addEventListener('play', () => {
            iconPlayPause.className = 'bi bi-pause-fill';
            const list = ambilBarisAktifList();
            if (list[indeksAktif]) {
                const ikon = list[indeksAktif].querySelector('.ikon-play-baris');
                if (ikon) ikon.className = 'bi bi-pause-fill ikon-play-baris';
            }
        });

        audio.addEventListener('pause', () => {
            iconPlayPause.className = 'bi bi-play-fill';
            const list = ambilBarisAktifList();
            if (list[indeksAktif]) {
                const ikon = list[indeksAktif].querySelector('.ikon-play-baris');
                if (ikon) ikon.className = 'bi bi-play-fill ikon-play-baris';
            }
        });

        audio.addEventListener('loadedmetadata', () => {
            waktuTotal.textContent = formatWaktu(audio.duration);
            seekBar.max = Math.floor(audio.duration) || 100;
        });

        audio.addEventListener('timeupdate', () => {
            waktuSekarang.textContent = formatWaktu(audio.currentTime);
            if (!isNaN(audio.duration)) {
                seekBar.value = Math.floor(audio.currentTime);
            }
        });

        seekBar.addEventListener('input', () => {
            audio.currentTime = seekBar.value;
        });

        audio.addEventListener('ended', () => {
            const list = ambilBarisAktifList();
            if (indeksAktif < list.length - 1) {
                putarIndeks(indeksAktif + 1);
            } else {
                iconPlayPause.className = 'bi bi-play-fill';
                seekBar.value = 0;
                waktuSekarang.textContent = '00:00';
                resetTampilanBaris();
            }
        });

        // =====================================
        // FILTER PENCARIAN LAGU FAVORIT
        // =====================================
        const inputCari = document.getElementById('cariLaguFavorit');
        if (inputCari) {
            inputCari.addEventListener('input', function() {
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
        document.querySelectorAll('.tombol-love-baris').forEach(btn => {
            btn.addEventListener('click', function() {
                const songId = this.dataset.id;
                const baris = this.closest('.baris-favorit-item');

                const formData = new FormData();
                formData.append('song_id', songId);

                fetch('toggle_favorite.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'removed') {
                            baris.style.opacity = '0';
                            baris.style.transform = 'translateX(15px)';
                            setTimeout(() => {
                                baris.remove();
                                const sisa = ambilBarisAktifList().length;
                                const labelJumlah = document.getElementById(
                                    'jumlahLaguFavText');
                                if (labelJumlah) labelJumlah.textContent = sisa;
                                if (sisa === 0) location.reload();
                            }, 220);
                        }
                    });
            });
        });
    });
    </script>

</body>

</html>