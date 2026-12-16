
<?php
require_once __DIR__ . '/../includes/artist_check.php';
require_once __DIR__ . '/auth-artis.php';

$menuAktif = 'dashboard';
$halamanAktif = 'dashboard';
$judulHalaman = 'Dashboard Artis';
$jenisHalaman = 'artist';

/* =========================================
   FUNGSI
========================================= */

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function durasiLagu($detik) {
    $detik = (int) $detik;
    return floor($detik / 60) . ':' . str_pad($detik % 60, 2, '0', STR_PAD_LEFT);
}

function formatAngka($angka) {
    return number_format((int) $angka, 0, ',', '.');
}

function tanggalRingkas($tanggal) {
    if (empty($tanggal)) return '-';
    return date('d M Y', strtotime($tanggal));
}

/* =========================================
   PROFIL ARTIS
========================================= */

$stmt = $conn->prepare("
    SELECT artist_name, image, status
    FROM artists
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$idArtis]);
$dataProfil = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$dataProfil) {
    exit('Profil artis tidak ditemukan.');
}

$namaArtis = $dataProfil['artist_name'];
$statusArtis = $dataProfil['status'] ?? 'menunggu';

/* =========================================
   STATISTIK LAGU
========================================= */

$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_lagu,
        COALESCE(SUM(play_count), 0) AS total_putar
    FROM songs
    WHERE artist_id = ?
");
$stmt->execute([$idArtis]);
$statistikLagu = $stmt->fetch(PDO::FETCH_ASSOC);

$totalLagu = (int) $statistikLagu['total_lagu'];
$totalPutar = (int) $statistikLagu['total_putar'];

/* =========================================
   STATISTIK ALBUM
========================================= */

$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM albums
    WHERE artist_id = ?
");
$stmt->execute([$idArtis]);
$totalAlbum = (int) $stmt->fetchColumn();

/* =========================================
   STATISTIK PENGIKUT
========================================= */

$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM artist_follows
    WHERE artist_id = ?
");
$stmt->execute([$idArtis]);
$totalPengikut = (int) $stmt->fetchColumn();

/* =========================================
   STATISTIK ULASAN
========================================= */

$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_ulasan,
        COALESCE(AVG(r.rating), 0) AS rata_rating
    FROM reviews r
    INNER JOIN songs s ON s.id = r.target_id
    WHERE r.target_type = 'song'
      AND s.artist_id = ?
");
$stmt->execute([$idArtis]);
$statistikUlasan = $stmt->fetch(PDO::FETCH_ASSOC);

$totalUlasan = (int) $statistikUlasan['total_ulasan'];
$rataRating = round((float) $statistikUlasan['rata_rating'], 1);

/* =========================================
   LAGU TERBARU
========================================= */

$stmt = $conn->prepare("
    SELECT id, title, cover_image, duration, play_count, created_at
    FROM songs
    WHERE artist_id = ?
    ORDER BY id DESC
    LIMIT 5
");
$stmt->execute([$idArtis]);
$laguTerbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   LAGU TERPOPULER
========================================= */

$stmt = $conn->prepare("
    SELECT id, title, cover_image, duration, play_count
    FROM songs
    WHERE artist_id = ?
    ORDER BY play_count DESC, id DESC
    LIMIT 5
");
$stmt->execute([$idArtis]);
$laguPopuler = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   ALBUM TERBARU
========================================= */

$stmt = $conn->prepare("
    SELECT
        a.id,
        a.album_name,
        a.cover_image,
        a.release_date,
        (
            SELECT COUNT(*)
            FROM songs s
            WHERE s.album_id = a.id
              AND s.artist_id = a.artist_id
        ) AS jumlah_lagu
    FROM albums a
    WHERE a.artist_id = ?
    ORDER BY a.id DESC
    LIMIT 4
");
$stmt->execute([$idArtis]);
$albumTerbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   PENGIKUT TERBARU
========================================= */

$stmt = $conn->prepare("
    SELECT
        u.name,
        u.username,
        af.created_at
    FROM artist_follows af
    INNER JOIN users u ON u.id = af.user_id
    WHERE af.artist_id = ?
    ORDER BY af.created_at DESC
    LIMIT 5
");
$stmt->execute([$idArtis]);
$pengikutTerbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   ULASAN TERBARU
========================================= */

$stmt = $conn->prepare("
    SELECT
        r.rating,
        r.comment,
        r.created_at,
        u.name AS nama_pengguna,
        s.title AS judul_lagu
    FROM reviews r
    INNER JOIN users u ON u.id = r.user_id
    INNER JOIN songs s ON s.id = r.target_id
    WHERE r.target_type = 'song'
      AND s.artist_id = ?
    ORDER BY r.created_at DESC
    LIMIT 5
");
$stmt->execute([$idArtis]);
$ulasanTerbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   STATUS PROFIL
========================================= */

$statusLabel = [
    'menunggu' => 'Menunggu Persetujuan',
    'disetujui' => 'Profil Disetujui',
    'ditolak' => 'Profil Ditolak'
];

$statusTeks = $statusLabel[$statusArtis] ?? 'Status Tidak Diketahui';

$statusClass = [
    'menunggu' => 'status-menunggu',
    'disetujui' => 'status-disetujui',
    'ditolak' => 'status-ditolak'
];

$statusTampilan = $statusClass[$statusArtis] ?? 'status-menunggu';

$nilaiMaksimal = 1;

foreach ($laguPopuler as $lagu) {
    $nilaiMaksimal = max($nilaiMaksimal, (int) $lagu['play_count']);
}

/* =========================================
   HEADER
========================================= */

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-wrapper">

    <?php include __DIR__ . '/../includes/sidebar_artist.php'; ?>

    <main class="main-content">

        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <section class="dashboard-content dashboard-artis">

            <!-- SAPAAN -->
            <div class="welcome-section welcome-artis">
                <div class="welcome-artis-content">

                    <div class="welcome-date">
                        <i class="bi bi-stars"></i>
                        RUANG KREASI MUSIK SONORA
                    </div>

                    <h1>Halo, <?= aman($namaArtis) ?>!</h1>

                    <p>
                        Selamat datang di ruang kreatifmu.
                        Kelola lagu, album, dan pantau perkembangan
                        musikmu bersama SONORA.
                    </p>

                    <div class="welcome-actions">
                        <a href="songs/add.php" class="tombol-artis-utama">
                            <i class="bi bi-plus-lg"></i>
                            Tambah Lagu
                        </a>

                        <a href="albums/add.php" class="tombol-artis-sekunder">
                            <i class="bi bi-disc"></i>
                            Buat Album
                        </a>
                    </div>
                </div>

                <div class="welcome-decoration">
                    <div class="dekorasi-lingkaran dekorasi-satu"></div>
                    <div class="dekorasi-lingkaran dekorasi-dua"></div>
                    <i class="bi bi-music-note-beamed"></i>
                    <span>ARTIST SPACE</span>
                </div>
            </div>

            <!-- STATUS PROFIL -->
            <div class="status-profil-artis">
                <div class="status-profil-kiri">
                    <div class="status-profil-icon">
                        <i class="bi bi-patch-check-fill"></i>
                    </div>

                    <div>
                        <strong>Status Profil Artis</strong>
                        <p>Status persetujuan profil artis kamu saat ini.</p>
                    </div>
                </div>

                <span class="label-status-artis <?= aman($statusTampilan) ?>">
                    <?= aman($statusTeks) ?>
                </span>
            </div>

            <!-- STATISTIK -->
            <div class="section-heading">
                <div>
                    <h5>Ringkasan Musik</h5>
                    <p>Statistik dari seluruh karya musik milikmu.</p>
                </div>
            </div>

            <div class="stats-grid stats-grid-artis">

                <div class="stat-card stat-artis">
                    <div class="stat-top">
                        <div class="stat-icon icon-blue">
                            <i class="bi bi-music-note-list"></i>
                        </div>
                        <span class="stat-tag">Koleksi</span>
                    </div>
                    <h2><?= formatAngka($totalLagu) ?></h2>
                    <p>Total lagu</p>
                    <div class="stat-bottom">
                        <i class="bi bi-soundwave"></i>
                        Lagu yang kamu miliki
                    </div>
                </div>

                <div class="stat-card stat-artis">
                    <div class="stat-top">
                        <div class="stat-icon icon-pink">
                            <i class="bi bi-disc-fill"></i>
                        </div>
                        <span class="stat-tag">Album</span>
                    </div>
                    <h2><?= formatAngka($totalAlbum) ?></h2>
                    <p>Total album</p>
                    <div class="stat-bottom">
                        <i class="bi bi-collection"></i>
                        Koleksi album musik
                    </div>
                </div>

                <div class="stat-card stat-artis">
                    <div class="stat-top">
                        <div class="stat-icon icon-purple">
                            <i class="bi bi-play-circle-fill"></i>
                        </div>
                        <span class="stat-tag">Pemutaran</span>
                    </div>
                    <h2><?= formatAngka($totalPutar) ?></h2>
                    <p>Total pemutaran</p>
                    <div class="stat-bottom">
                        <i class="bi bi-headphones"></i>
                        Jumlah lagu diputar
                    </div>
                </div>

                <div class="stat-card stat-artis">
                    <div class="stat-top">
                        <div class="stat-icon icon-green">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <span class="stat-tag">Pengikut</span>
                    </div>
                    <h2><?= formatAngka($totalPengikut) ?></h2>
                    <p>Total pengikut</p>
                    <div class="stat-bottom">
                        <i class="bi bi-person-heart"></i>
                        Pendengar yang mengikuti
                    </div>
                </div>

            </div>

            <!-- STATISTIK ULASAN -->
            <div class="section-heading">
                <div>
                    <h5>Respons Pendengar</h5>
                    <p>Lihat bagaimana pendengar menikmati karya musikmu.</p>
                </div>
            </div>

            <div class="ringkasan-ulasan-artis">

                <div class="kartu-rating-artis">
                    <div class="rating-icon-artis">
                        <i class="bi bi-star-fill"></i>
                    </div>

                    <div>
                        <span>Rating Rata-rata</span>
                        <div class="rating-angka-artis">
                            <?= number_format($rataRating, 1, ',', '.') ?>
                            <small>/ 5</small>
                        </div>

                        <div class="rating-bintang-artis">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star<?= $i <= round($rataRating) ? '-fill' : '' ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>

                <div class="kartu-total-ulasan">
                    <div class="ulasan-icon-artis">
                        <i class="bi bi-chat-square-heart-fill"></i>
                    </div>

                    <div>
                        <span>Total Ulasan</span>
                        <strong><?= formatAngka($totalUlasan) ?></strong>
                        <small>Ulasan dari seluruh lagu milikmu</small>
                    </div>
                </div>

            </div>

            <!-- KONTEN DUA KOLOM -->
            <div class="konten-dashboard-artis">

                <!-- LAGU TERBARU -->
                <div class="panel-artis panel-lagu-terbaru">
                    <div class="panel-artis-header">
                        <div>
                            <h5>Lagu Terbaru</h5>
                            <p>Karya yang terakhir kamu tambahkan.</p>
                        </div>

                        <a href="songs/index.php" class="tautan-lihat-semua">
                            Lihat Semua
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>

                    <?php if (!empty($laguTerbaru)): ?>
                        <div class="daftar-lagu-dashboard">

                            <?php foreach ($laguTerbaru as $index => $lagu): ?>
                                <div class="baris-lagu-artis">

                                    <div class="nomor-lagu-artis">
                                        <?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?>
                                    </div>

                                    <?php if (!empty($lagu['cover_image'])): ?>
                                        <img
                                            src="../assets/images/<?= aman(basename($lagu['cover_image'])) ?>"
                                            alt="Cover <?= aman($lagu['title']) ?>"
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

                                    <div class="detail-lagu-artis">
                                        <span>
                                            <i class="bi bi-play-fill"></i>
                                            <?= formatAngka($lagu['play_count']) ?>
                                        </span>
                                        <small><?= durasiLagu($lagu['duration']) ?></small>
                                    </div>

                                </div>
                            <?php endforeach; ?>

                        </div>
                    <?php else: ?>
                        <div class="kosong-lagu-artis">
                            <div class="ikon-kosong-artis">
                                <i class="bi bi-music-note-beamed"></i>
                            </div>
                            <h5>Belum Ada Lagu</h5>
                            <p>Kamu belum memiliki lagu. Yuk, tambahkan karya pertamamu!</p>
                            <a href="songs/add.php" class="tombol-artis-utama">
                                <i class="bi bi-plus-lg"></i>
                                Tambah Lagu
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- LAGU TERPOPULER -->
                <div class="panel-artis panel-lagu-populer">
                    <div class="panel-artis-header">
                        <div>
                            <h5>Lagu Terpopuler</h5>
                            <p>Lagu dengan pemutaran terbanyak.</p>
                        </div>

                        <div class="ikon-panel-artis">
                            <i class="bi bi-fire"></i>
                        </div>
                    </div>

                    <?php if (!empty($laguPopuler)): ?>
                        <div class="daftar-populer-artis">

                            <?php foreach ($laguPopuler as $index => $lagu): ?>
                                <?php
                                $jumlahPutar = (int) $lagu['play_count'];
                                $persentase = ($jumlahPutar / $nilaiMaksimal) * 100;
                                ?>

                                <div class="item-populer-artis">
                                    <div class="populer-info">
                                        <span class="populer-nomor"><?= $index + 1 ?></span>

                                        <div class="populer-judul">
                                            <strong><?= aman($lagu['title']) ?></strong>
                                            <small><?= formatAngka($jumlahPutar) ?> pemutaran</small>
                                        </div>
                                    </div>

                                    <div class="garis-populer">
                                        <div
                                            class="isi-garis-populer"
                                            style="width: <?= $persentase ?>%;"
                                        ></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                        </div>
                    <?php else: ?>
                        <div class="kosong-ringkas-artis">
                            <i class="bi bi-bar-chart-line"></i>
                            <p>Belum ada data lagu populer.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <!-- ALBUM TERBARU -->
            <div class="panel-artis panel-album-dashboard">
                <div class="panel-artis-header">
                    <div>
                        <h5>Album Saya</h5>
                        <p>Koleksi album yang sudah kamu buat.</p>
                    </div>

                    <a href="albums/index.php" class="tautan-lihat-semua">
                        Lihat Semua
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                <?php if (!empty($albumTerbaru)): ?>
                    <div class="grid-album-artis">

                        <?php foreach ($albumTerbaru as $album): ?>
                            <div class="kartu-album-artis">

                                <?php if (!empty($album['cover_image'])): ?>
                                    <img
                                        src="../assets/images/<?= aman(basename($album['cover_image'])) ?>"
                                        alt="Cover <?= aman($album['album_name']) ?>"
                                    >
                                <?php else: ?>
                                    <div class="cover-album-kosong">
                                        <i class="bi bi-disc"></i>
                                    </div>
                                <?php endif; ?>

                                <div class="info-album-artis">
                                    <strong><?= aman($album['album_name']) ?></strong>
                                    <span><?= formatAngka($album['jumlah_lagu']) ?> lagu</span>
                                    <small><?= tanggalRingkas($album['release_date']) ?></small>
                                </div>

                            </div>
                        <?php endforeach; ?>

                    </div>
                <?php else: ?>
                    <div class="kosong-album-artis">
                        <div class="ikon-kosong-artis">
                            <i class="bi bi-disc"></i>
                        </div>
                        <h5>Belum Ada Album</h5>
                        <p>Buat album untuk mengelompokkan karya musikmu.</p>
                        <a href="albums/add.php" class="tombol-artis-utama">
                            <i class="bi bi-plus-lg"></i>
                            Buat Album
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- AKTIVITAS PENDENGAR -->
            <div class="section-heading">
                <div>
                    <h5>Aktivitas Pendengar</h5>
                    <p>Pengikut dan ulasan terbaru dari pendengar musikmu.</p>
                </div>
            </div>

            <div class="aktivitas-pendengar-artis">

                <!-- PENGIKUT TERBARU -->
                <div class="panel-artis panel-aktivitas-artis">

                    <div class="panel-artis-header">
                        <div>
                            <h5>Pengikut Terbaru</h5>
                            <p>Pendengar yang baru mengikuti akunmu.</p>
                        </div>

                        <div class="ikon-panel-artis ikon-pengikut-artis">
                            <i class="bi bi-people-fill"></i>
                        </div>
                    </div>

                    <?php if (!empty($pengikutTerbaru)): ?>

                        <div class="daftar-pengikut-artis">

                            <?php foreach ($pengikutTerbaru as $pengikut): ?>
                                <div class="baris-pengikut-artis">

                                    <div class="avatar-pengikut-artis">
                                        <i class="bi bi-person-fill"></i>
                                    </div>

                                    <div class="info-pengikut-artis">
                                        <strong><?= aman($pengikut['name']) ?></strong>
                                        <span>
                                            @<?= aman($pengikut['username']) ?>
                                        </span>
                                    </div>

                                    <small class="tanggal-pengikut-artis">
                                        <?= tanggalRingkas($pengikut['created_at']) ?>
                                    </small>

                                </div>
                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="kosong-aktivitas-artis">
                            <i class="bi bi-people"></i>
                            <strong>Belum Ada Pengikut</strong>
                            <span>Pengikut yang mengikuti akunmu akan muncul di sini.</span>
                        </div>

                    <?php endif; ?>

                </div>

                <!-- ULASAN TERBARU -->
                <div class="panel-artis panel-aktivitas-artis">

                    <div class="panel-artis-header">
                        <div>
                            <h5>Ulasan Terbaru</h5>
                            <p>Pendapat pendengar tentang lagu-lagumu.</p>
                        </div>

                        <div class="ikon-panel-artis ikon-ulasan-artis">
                            <i class="bi bi-chat-square-heart-fill"></i>
                        </div>
                    </div>

                    <?php if (!empty($ulasanTerbaru)): ?>

                        <div class="daftar-ulasan-artis">

                            <?php foreach ($ulasanTerbaru as $ulasan): ?>
                                <div class="item-ulasan-artis">

                                    <div class="ulasan-atas-artis">

                                        <div class="avatar-ulasan-artis">
                                            <i class="bi bi-person-fill"></i>
                                        </div>

                                        <div class="info-ulasan-artis">
                                            <strong><?= aman($ulasan['nama_pengguna']) ?></strong>
                                            <span>
                                                Mengulas <?= aman($ulasan['judul_lagu']) ?>
                                            </span>
                                        </div>

                                        <div class="nilai-ulasan-artis">
                                            <i class="bi bi-star-fill"></i>
                                            <?= (int) $ulasan['rating'] ?>/5
                                        </div>

                                    </div>

                                    <?php if (!empty(trim($ulasan['comment'] ?? ''))): ?>
                                        <p class="komentar-ulasan-artis">
                                            "<?= aman($ulasan['comment']) ?>"
                                        </p>
                                    <?php else: ?>
                                        <p class="komentar-ulasan-kosong">
                                            Pengguna memberikan rating tanpa komentar.
                                        </p>
                                    <?php endif; ?>

                                    <small class="tanggal-ulasan-artis">
                                        <i class="bi bi-clock"></i>
                                        <?= tanggalRingkas($ulasan['created_at']) ?>
                                    </small>

                                </div>
                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="kosong-aktivitas-artis">
                            <i class="bi bi-chat-square-heart"></i>
                            <strong>Belum Ada Ulasan</strong>
                            <span>Ulasan dari pendengar akan muncul di sini.</span>
                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <!-- AKSES CEPAT -->
            <div class="panel-artis panel-akses-cepat">

                <div class="panel-artis-header">
                    <div>
                        <h5>Akses Cepat</h5>
                        <p>Kelola ruang musikmu dengan lebih mudah.</p>
                    </div>
                </div>

                <div class="grid-akses-artis">

                    <a href="songs/add.php" class="kartu-akses-artis">
                        <div class="akses-icon akses-biru">
                            <i class="bi bi-music-note-plus"></i>
                        </div>
                        <div>
                            <strong>Tambah Lagu</strong>
                            <span>Unggah karya musik baru</span>
                        </div>
                        <i class="bi bi-arrow-up-right akses-panah"></i>
                    </a>

                    <a href="albums/add.php" class="kartu-akses-artis">
                        <div class="akses-icon akses-pink">
                            <i class="bi bi-disc"></i>
                        </div>
                        <div>
                            <strong>Buat Album</strong>
                            <span>Kelompokkan lagu menjadi album</span>
                        </div>
                        <i class="bi bi-arrow-up-right akses-panah"></i>
                    </a>

                    <a href="profile.php" class="kartu-akses-artis">
                        <div class="akses-icon akses-ungu">
                            <i class="bi bi-person-gear"></i>
                        </div>
                        <div>
                            <strong>Profil Artis</strong>
                            <span>Perbarui identitas dan bio</span>
                        </div>
                        <i class="bi bi-arrow-up-right akses-panah"></i>
                    </a>

                    <a href="songs/index.php" class="kartu-akses-artis">
                        <div class="akses-icon akses-hijau">
                            <i class="bi bi-collection-play"></i>
                        </div>
                        <div>
                            <strong>Koleksi Lagu</strong>
                            <span>Lihat dan kelola semua lagu</span>
                        </div>
                        <i class="bi bi-arrow-up-right akses-panah"></i>
                    </a>

                </div>
            </div>

            <!-- FOOTER DASHBOARD -->
            <footer class="dashboard-footer">
                <span>© <?= date('Y') ?> SONORA Music Website.</span>
                <span>Ruang kreasi musikmu.</span>
            </footer>

        </section>

    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
