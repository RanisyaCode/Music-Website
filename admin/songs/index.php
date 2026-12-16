
<?php
session_start();

require_once "../../config/database.php";

// ==========================================
// KEAMANAN ADMIN
// ==========================================
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// ==========================================
// FUNGSI
// ==========================================
function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function formatDurasi($durasi) {
    $durasi = trim((string) $durasi);

    if ($durasi === '') {
        return '00:00';
    }

    if (strpos($durasi, ':') !== false) {
        $bagian = explode(':', $durasi);

        if (count($bagian) === 2) {
            return sprintf('%02d:%02d', (int) $bagian[0], (int) $bagian[1]);
        }

        return '00:00';
    }

    $detik = max(0, (int) $durasi);

    return sprintf('%02d:%02d', floor($detik / 60), $detik % 60);
}

function statusLagu($status) {
    $data = [
        'menunggu' => [
            'label' => 'Menunggu',
            'ikon' => 'bi-hourglass-split',
            'class' => 'status-menunggu'
        ],
        'disetujui' => [
            'label' => 'Disetujui',
            'ikon' => 'bi-check-circle-fill',
            'class' => 'status-disetujui'
        ],
        'ditolak' => [
            'label' => 'Ditolak',
            'ikon' => 'bi-x-circle-fill',
            'class' => 'status-ditolak'
        ]
    ];

    return $data[$status] ?? $data['menunggu'];
}

// ==========================================
// FILTER
// ==========================================
$kataKunci = trim($_GET['cari'] ?? '');
$filterStatus = $_GET['status'] ?? 'semua';

$statusValid = ['semua', 'menunggu', 'disetujui', 'ditolak'];

if (!in_array($filterStatus, $statusValid, true)) {
    $filterStatus = 'semua';
}

// ==========================================
// TOKEN
// ==========================================
if (empty($_SESSION['token_persetujuan_lagu'])) {
    $_SESSION['token_persetujuan_lagu'] = bin2hex(random_bytes(32));
}

if (empty($_SESSION['token_hapus_lagu'])) {
    $_SESSION['token_hapus_lagu'] = bin2hex(random_bytes(32));
}

// ==========================================
// RINGKASAN
// ==========================================
$stmtJumlah = $conn->query("
    SELECT
        COUNT(*) AS semua,
        SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) AS menunggu,
        SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) AS disetujui,
        SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS ditolak
    FROM songs
");

$jumlah = $stmtJumlah->fetch(PDO::FETCH_ASSOC);

$totalSemua = (int) ($jumlah['semua'] ?? 0);
$totalMenunggu = (int) ($jumlah['menunggu'] ?? 0);
$totalDisetujui = (int) ($jumlah['disetujui'] ?? 0);
$totalDitolak = (int) ($jumlah['ditolak'] ?? 0);

// ==========================================
// AMBIL DATA LAGU
// ==========================================
$sql = "
    SELECT
        songs.id,
        songs.title,
        songs.lyrics,
        songs.duration,
        songs.audio_file,
        songs.cover_image,
        songs.status,
        songs.alasan_penolakan,
        songs.play_count,
        artists.artist_name,
        albums.album_name
    FROM songs
    LEFT JOIN artists ON songs.artist_id = artists.id
    LEFT JOIN albums ON songs.album_id = albums.id
    WHERE 1=1
";

$parameter = [];

if ($filterStatus !== 'semua') {
    $sql .= " AND songs.status = :status";
    $parameter[':status'] = $filterStatus;
}

if ($kataKunci !== '') {
    $sql .= "
        AND (
            songs.title LIKE :cari
            OR artists.artist_name LIKE :cari
            OR albums.album_name LIKE :cari
        )
    ";

    $parameter[':cari'] = '%' . $kataKunci . '%';
}

$sql .= " ORDER BY songs.id DESC";

$stmt = $conn->prepare($sql);

foreach ($parameter as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->execute();

$daftarLagu = $stmt->fetchAll(PDO::FETCH_ASSOC);

// PERBAIKAN ERROR VARIABEL
$totalDitampilkan = count($daftarLagu);

// ==========================================
// NOTIFIKASI
// ==========================================
$hasil = $_GET['hasil'] ?? '';

$notifikasi = [
    'berhasil_setuju' => [
        'class' => 'success',
        'ikon' => 'bi-check-circle-fill',
        'pesan' => 'Lagu berhasil disetujui.'
    ],
    'berhasil_tolak' => [
        'class' => 'success',
        'ikon' => 'bi-check-circle-fill',
        'pesan' => 'Lagu berhasil ditolak.'
    ],
    'berhasil_hapus' => [
        'class' => 'success',
        'ikon' => 'bi-check-circle-fill',
        'pesan' => 'Lagu berhasil dihapus.'
    ],
    'gagal' => [
        'class' => 'danger',
        'ikon' => 'bi-exclamation-circle-fill',
        'pesan' => 'Tindakan gagal diproses. Silakan coba kembali.'
    ]
];

$fileCssTambahan = 'assets/css/kelola-lagu.css';
$fileJsTambahan = 'assets/js/kelola-lagu.js';

$halamanAktif = 'lagu';

include "../../includes/header.php";
?>

<body>

<div class="admin-wrapper">

    <?php include "../../includes/sidebar_admin.php"; ?>

    <main class="main-content">

        <?php include "../../includes/navbar.php"; ?>

        <section class="dashboard-content halaman-kelola-lagu">

            <!-- HEADER -->
            <div class="hero-kelola-lagu">

                <div class="hero-kelola-info">

                    <div class="hero-kelola-label">
                        <span class="hero-label-dot"></span>
                        MUSIC MANAGEMENT
                    </div>

                    <h1>Kelola Lagu</h1>

                    <p>
                        Kelola koleksi musik dan tinjau lagu yang
                        dikirimkan oleh para artis SONORA.
                    </p>

                    <a href="add.php" class="tombol-tambah-modern">
                        <i class="bi bi-plus-lg"></i>
                        Tambah Lagu
                    </a>

                </div>

                <div class="hero-kelola-visual">
                    <div class="hero-orbit hero-orbit-satu"></div>
                    <div class="hero-orbit hero-orbit-dua"></div>

                    <div class="hero-music-icon">
                        <i class="bi bi-disc-fill"></i>
                    </div>

                    <i class="bi bi-music-note hero-note hero-note-satu"></i>
                    <i class="bi bi-music-note-beamed hero-note hero-note-dua"></i>
                    <i class="bi bi-soundwave hero-wave"></i>
                </div>

            </div>

            <!-- NOTIFIKASI -->
            <?php if (isset($notifikasi[$hasil])): ?>
                <div class="notifikasi-lagu notifikasi-<?= aman($notifikasi[$hasil]['class']) ?>">
                    <i class="bi <?= aman($notifikasi[$hasil]['ikon']) ?>"></i>
                    <span><?= aman($notifikasi[$hasil]['pesan']) ?></span>
                    <button type="button" class="tutup-notifikasi" aria-label="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            <?php endif; ?>

            <!-- STATISTIK -->
            <div class="judul-bagian-lagu">
                <div>
                    <span class="subjudul-bagian">OVERVIEW</span>
                    <h2>Ringkasan Koleksi</h2>
                    <p>Pantau seluruh aktivitas koleksi lagu SONORA.</p>
                </div>
            </div>

            <div class="statistik-lagu-grid">

                <div class="statistik-lagu-card statistik-total">
                    <div class="statistik-atas">
                        <div class="statistik-ikon">
                            <i class="bi bi-music-note-list"></i>
                        </div>
                        <span class="statistik-keterangan">Seluruh koleksi</span>
                    </div>

                    <div class="statistik-angka"><?= number_format($totalSemua) ?></div>

                    <div class="statistik-bawah">
                        <span>Total lagu tersimpan</span>
                        <i class="bi bi-arrow-up-right"></i>
                    </div>
                </div>

                <div class="statistik-lagu-card statistik-menunggu">
                    <div class="statistik-atas">
                        <div class="statistik-ikon">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                        <span class="statistik-keterangan">Perlu diperiksa</span>
                    </div>

                    <div class="statistik-angka"><?= number_format($totalMenunggu) ?></div>

                    <div class="statistik-bawah">
                        <span>Menunggu persetujuan</span>
                        <i class="bi bi-clock"></i>
                    </div>
                </div>

                <div class="statistik-lagu-card statistik-disetujui">
                    <div class="statistik-atas">
                        <div class="statistik-ikon">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <span class="statistik-keterangan">Sudah lolos</span>
                    </div>

                    <div class="statistik-angka"><?= number_format($totalDisetujui) ?></div>

                    <div class="statistik-bawah">
                        <span>Lagu telah disetujui</span>
                        <i class="bi bi-check2-all"></i>
                    </div>
                </div>

                <div class="statistik-lagu-card statistik-ditolak">
                    <div class="statistik-atas">
                        <div class="statistik-ikon">
                            <i class="bi bi-x-circle"></i>
                        </div>
                        <span class="statistik-keterangan">Perlu diperbaiki</span>
                    </div>

                    <div class="statistik-angka"><?= number_format($totalDitolak) ?></div>

                    <div class="statistik-bawah">
                        <span>Lagu ditolak</span>
                        <i class="bi bi-exclamation-circle"></i>
                    </div>
                </div>

            </div>

            <!-- DAFTAR LAGU -->
            <div class="bagian-daftar-lagu">

                <div class="judul-bagian-lagu judul-daftar-modern">
                    <div>
                        <span class="subjudul-bagian">MUSIC LIBRARY</span>
                        <h2>Perpustakaan Lagu</h2>
                        <p>Pilih lagu untuk diperiksa atau dikelola.</p>
                    </div>
                </div>

                <!-- FILTER -->
                <div class="filter-lagu-modern">

                    <div class="tab-status-lagu">

                        <a href="index.php?status=semua"
                           class="tab-lagu <?= $filterStatus === 'semua' ? 'aktif' : '' ?>">
                            Semua <span><?= $totalSemua ?></span>
                        </a>

                        <a href="index.php?status=menunggu"
                           class="tab-lagu <?= $filterStatus === 'menunggu' ? 'aktif' : '' ?>">
                            Menunggu <span><?= $totalMenunggu ?></span>
                        </a>

                        <a href="index.php?status=disetujui"
                           class="tab-lagu <?= $filterStatus === 'disetujui' ? 'aktif' : '' ?>">
                            Disetujui <span><?= $totalDisetujui ?></span>
                        </a>

                        <a href="index.php?status=ditolak"
                           class="tab-lagu <?= $filterStatus === 'ditolak' ? 'aktif' : '' ?>">
                            Ditolak <span><?= $totalDitolak ?></span>
                        </a>

                    </div>

                    <form action="index.php" method="GET" class="form-cari-modern">

                        <input type="hidden" name="status" value="<?= aman($filterStatus) ?>">

                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            name="cari"
                            value="<?= aman($kataKunci) ?>"
                            placeholder="Cari lagu, artis, album..."
                        >

                        <?php if ($kataKunci !== ''): ?>
                            <a href="index.php?status=<?= aman($filterStatus) ?>" class="hapus-cari-modern">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>

                        <button type="submit">Cari</button>

                    </form>

                </div>

                <!-- INFORMASI HASIL -->
                <div class="info-hasil-lagu">
                    <span>
                        Menampilkan <strong><?= $totalDitampilkan ?></strong>
                        lagu
                        <?php if ($filterStatus !== 'semua'): ?>
                            dengan status <strong><?= aman(ucfirst($filterStatus)) ?></strong>
                        <?php endif; ?>
                    </span>

                    <?php if ($kataKunci !== ''): ?>
                        <span class="kata-kunci-aktif">
                            Pencarian: "<?= aman($kataKunci) ?>"
                        </span>
                    <?php endif; ?>
                </div>

                <!-- GRID KARTU -->
                <?php if (!empty($daftarLagu)): ?>

                    <div class="grid-kartu-lagu">

                        <?php foreach ($daftarLagu as $lagu): ?>

                            <?php
                                $statusInfo = statusLagu($lagu['status'] ?? 'menunggu');
                                $idLagu = (int) $lagu['id'];
                                $audioFile = basename($lagu['audio_file'] ?? '');
                                $coverFile = basename($lagu['cover_image'] ?? '');
                                $statusSekarang = $lagu['status'] ?? 'menunggu';
                            ?>

                            <article class="kartu-lagu-modern">

                                <!-- COVER -->
                                <div class="kartu-cover-area">

                                    <?php if ($coverFile !== ''): ?>
                                        <img
                                            src="../../assets/images/<?= aman($coverFile) ?>"
                                            alt="Cover <?= aman($lagu['title']) ?>"
                                            class="cover-modern"
                                            loading="lazy"
                                        >
                                    <?php else: ?>
                                        <div class="cover-kosong-modern">
                                            <i class="bi bi-music-note-beamed"></i>
                                        </div>
                                    <?php endif; ?>

                                    <span class="status-lagu-modern <?= aman($statusInfo['class']) ?>">
                                        <i class="bi <?= aman($statusInfo['ikon']) ?>"></i>
                                        <?= aman($statusInfo['label']) ?>
                                    </span>

                                    <span class="durasi-cover">
                                        <?= aman(formatDurasi($lagu['duration'])) ?>
                                    </span>

                                </div>

                                <!-- INFORMASI -->
                                <div class="isi-kartu-lagu">

                                    <div class="informasi-utama-lagu">

                                        <div class="nama-lagu-modern">
                                            <h3><?= aman($lagu['title']) ?></h3>
                                            <p>
                                                <i class="bi bi-mic"></i>
                                                <?= aman($lagu['artist_name'] ?? 'Tidak diketahui') ?>
                                            </p>
                                        </div>

                                        <div class="album-lagu-modern">
                                            <i class="bi bi-disc"></i>
                                            <span><?= aman($lagu['album_name'] ?? 'Tanpa album') ?></span>
                                        </div>

                                    </div>

                                    <!-- PEMUTAR AUDIO CUSTOM -->
                                    <?php if ($audioFile !== ''): ?>

                                        <div class="pemutar-lagu-modern" data-audio-player>

                                            <audio
                                                data-audio
                                                preload="metadata"
                                                src="../../assets/music/<?= aman($audioFile) ?>"
                                            ></audio>

                                            <div class="pemutar-label">
                                                <i class="bi bi-soundwave"></i>
                                                Preview lagu
                                            </div>

                                            <div class="kontrol-audio-sonora">

                                                <button
                                                    type="button"
                                                    class="tombol-play-audio"
                                                    data-player-toggle
                                                    aria-label="Putar lagu"
                                                >
                                                    <i class="bi bi-play-fill"></i>
                                                </button>

                                                <div class="detail-kontrol-audio">

                                                    <input
                                                        type="range"
                                                        class="slider-audio-sonora"
                                                        data-player-seek
                                                        min="0"
                                                        max="100"
                                                        value="0"
                                                        step="0.1"
                                                        aria-label="Posisi lagu"
                                                    >

                                                    <div class="waktu-audio-sonora">
                                                        <span data-player-current>0:00</span>
                                                        <span data-player-duration>0:00</span>
                                                    </div>

                                                </div>

                                            </div>

                                            <div class="status-audio-sonora" data-player-status>
                                                Siap diputar
                                            </div>

                                        </div>

                                    <?php else: ?>

                                        <div class="audio-tidak-tersedia">
                                            <i class="bi bi-exclamation-circle"></i>
                                            File audio tidak tersedia
                                        </div>

                                    <?php endif; ?>

                                    <!-- ALASAN PENOLAKAN -->
                                    <?php if ($statusSekarang === 'ditolak' && !empty($lagu['alasan_penolakan'])): ?>

                                        <div class="alasan-ditolak-modern">
                                            <div>
                                                <i class="bi bi-info-circle-fill"></i>
                                                <strong>Alasan penolakan sebelumnya</strong>
                                            </div>

                                            <p><?= aman($lagu['alasan_penolakan']) ?></p>
                                        </div>

                                    <?php endif; ?>

                                    <!-- AKSI: BERLAKU UNTUK SEMUA STATUS -->
                                    <div class="aksi-kartu-lagu">

                                        <form
                                            action="approve.php"
                                            method="POST"
                                            class="form-aksi-lagu form-setujui"
                                        >
                                            <input type="hidden" name="id" value="<?= $idLagu ?>">
                                            <input
                                                type="hidden"
                                                name="token"
                                                value="<?= aman($_SESSION['token_persetujuan_lagu']) ?>"
                                            >

                                            <button type="submit" class="tombol-setujui-modern">
                                                <i class="bi bi-check-lg"></i>
                                                <?= $statusSekarang === 'disetujui' ? 'Setujui ulang' : 'Setujui' ?>
                                            </button>
                                        </form>

                                        <button
                                            type="button"
                                            class="tombol-tolak-modern"
                                            data-toggle-alasan="<?= $idLagu ?>"
                                        >
                                            <i class="bi bi-x-lg"></i>
                                            <?= $statusSekarang === 'ditolak' ? 'Ubah penolakan' : 'Tolak' ?>
                                        </button>

                                        <a
                                            href="edit.php?id=<?= $idLagu ?>"
                                            class="tombol-edit-modern"
                                            title="Edit lagu"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form
                                            action="delete.php"
                                            method="POST"
                                            class="form-hapus-lagu form-hapus-modern"
                                        >
                                            <input type="hidden" name="id" value="<?= $idLagu ?>">

                                            <button
                                                type="submit"
                                                class="tombol-hapus-modern"
                                                title="Hapus lagu"
                                            >
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>

                                    </div>

                                    <!-- FORM PENOLAKAN: SEMUA STATUS -->
                                    <div
                                        class="form-alasan-modern"
                                        id="alasan<?= $idLagu ?>"
                                        hidden
                                    >

                                        <form action="reject.php" method="POST">

                                            <input type="hidden" name="id" value="<?= $idLagu ?>">
                                            <input
                                                type="hidden"
                                                name="token"
                                                value="<?= aman($_SESSION['token_persetujuan_lagu']) ?>"
                                            >

                                            <label for="alasanInput<?= $idLagu ?>">
                                                <?= $statusSekarang === 'ditolak' ? 'Perbarui alasan penolakan' : 'Alasan penolakan' ?>
                                            </label>

                                            <textarea
                                                id="alasanInput<?= $idLagu ?>"
                                                name="alasan_penolakan"
                                                maxlength="1000"
                                                rows="3"
                                                placeholder="Jelaskan alasan lagu tidak dapat disetujui..."
                                                required
                                            ><?= $statusSekarang === 'ditolak' ? aman($lagu['alasan_penolakan'] ?? '') : '' ?></textarea>

                                            <div class="aksi-alasan-modern">

                                                <button
                                                    type="button"
                                                    class="batal-alasan-modern"
                                                    data-toggle-alasan="<?= $idLagu ?>"
                                                >
                                                    Batal
                                                </button>

                                                <button type="submit" class="kirim-alasan-modern">
                                                    Simpan penolakan
                                                </button>

                                            </div>

                                        </form>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="kosong-koleksi-lagu">

                        <div class="ikon-kosong-lagu">
                            <i class="bi bi-music-note-list"></i>
                        </div>

                        <h3>
                            <?php if ($kataKunci !== ''): ?>
                                Lagu tidak ditemukan
                            <?php elseif ($filterStatus === 'menunggu'): ?>
                                Tidak ada lagu menunggu
                            <?php elseif ($filterStatus === 'disetujui'): ?>
                                Belum ada lagu disetujui
                            <?php elseif ($filterStatus === 'ditolak'): ?>
                                Belum ada lagu ditolak
                            <?php else: ?>
                                Belum ada koleksi lagu
                            <?php endif; ?>
                        </h3>

                        <p>
                            <?php if ($kataKunci !== ''): ?>
                                Coba gunakan kata kunci pencarian lainnya.
                            <?php else: ?>
                                Lagu yang tersedia akan muncul di halaman ini.
                            <?php endif; ?>
                        </p>

                        <?php if ($kataKunci !== '' || $filterStatus !== 'semua'): ?>
                            <a href="index.php" class="tombol-reset-lagu">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                Lihat semua lagu
                            </a>
                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </div>

            <!-- FOOTER -->
            <footer class="dashboard-footer">

                <span>
                    © <?= date('Y') ?> SONORA Music Website.
                </span>

                <span>
                    Dibuat dengan <i class="bi bi-heart-fill"></i>
                    untuk pecinta musik.
                </span>

            </footer>

        </section>

    </main>

</div>

<?php include "../../includes/footer.php"; ?>
</body>
</html>
