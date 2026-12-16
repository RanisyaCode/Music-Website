<?php
require_once __DIR__ . '/../auth-artis.php';

$menuAktif = 'lagu';
$judulHalaman = 'Kelola Lagu';
$jenisHalaman = 'artist';

function amanLagu($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function formatDurasi($detik) {
    $detik = (int) $detik;
    return floor($detik / 60) . ':' . str_pad($detik % 60, 2, '0', STR_PAD_LEFT);
}

function formatAngkaLagu($angka) {
    return number_format((int) $angka, 0, ',', '.');
}

function labelStatusLagu($status) {
    $daftar = [
        'menunggu' => ['Menunggu', 'status-menunggu'],
        'disetujui' => ['Disetujui', 'status-disetujui'],
        'ditolak' => ['Ditolak', 'status-ditolak']
    ];

    return $daftar[$status ?? 'menunggu'] ?? ['Menunggu', 'status-menunggu'];
}

/* FILTER */
$cari = trim($_GET['cari'] ?? '');
$filterAlbum = $_GET['album'] ?? '';
$filterGenre = trim($_GET['genre'] ?? '');
$filterStatus = $_GET['status'] ?? '';
$urutan = $_GET['urutan'] ?? 'terbaru';

$filterAlbum = ctype_digit((string) $filterAlbum)
    ? (int) $filterAlbum
    : '';

if (!in_array($filterStatus, ['menunggu', 'disetujui', 'ditolak'], true)) {
    $filterStatus = '';
}

$daftarUrutan = [
    'terbaru' => 'songs.id DESC',
    'terlama' => 'songs.id ASC',
    'judul_az' => 'songs.title ASC',
    'judul_za' => 'songs.title DESC',
    'terpopuler' => 'songs.play_count DESC, songs.id DESC'
];

$orderBy = $daftarUrutan[$urutan] ?? $daftarUrutan['terbaru'];

/* ALBUM MILIK ARTIS */
$stmt = $conn->prepare("
    SELECT id, album_name
    FROM albums
    WHERE artist_id = ?
    ORDER BY album_name ASC
");
$stmt->execute([$idArtis]);
$daftarAlbum = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* GENRE */
$stmt = $conn->prepare("
    SELECT DISTINCT genre
    FROM songs
    WHERE artist_id = ?
      AND genre IS NOT NULL
      AND genre != ''
    ORDER BY genre ASC
");
$stmt->execute([$idArtis]);
$daftarGenre = $stmt->fetchAll(PDO::FETCH_COLUMN);

/* RINGKASAN */
$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_lagu,
        COALESCE(SUM(play_count), 0) AS total_putar,
        COALESCE(AVG(duration), 0) AS rata_durasi,
        SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) AS total_menunggu,
        SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) AS total_disetujui,
        SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS total_ditolak
    FROM songs
    WHERE artist_id = ?
");
$stmt->execute([$idArtis]);
$ringkasan = $stmt->fetch(PDO::FETCH_ASSOC);

$totalLagu = (int) ($ringkasan['total_lagu'] ?? 0);
$totalPutar = (int) ($ringkasan['total_putar'] ?? 0);
$rataDurasi = (int) ($ringkasan['rata_durasi'] ?? 0);

/* QUERY DAFTAR LAGU */
$where = ["songs.artist_id = ?"];
$parameter = [$idArtis];

if ($cari !== '') {
    $where[] = "songs.title LIKE ?";
    $parameter[] = '%' . $cari . '%';
}

if ($filterAlbum !== '') {
    $where[] = "songs.album_id = ?";
    $parameter[] = $filterAlbum;
}

if ($filterGenre !== '') {
    $where[] = "songs.genre = ?";
    $parameter[] = $filterGenre;
}

if ($filterStatus !== '') {
    $where[] = "songs.status = ?";
    $parameter[] = $filterStatus;
}

$whereSQL = implode(' AND ', $where);

/* JUMLAH HASIL */
$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM songs
    WHERE $whereSQL
");
$stmt->execute($parameter);
$totalHasil = (int) $stmt->fetchColumn();

/* DATA LAGU */
$stmt = $conn->prepare("
    SELECT
        songs.id,
        songs.title,
        songs.genre,
        songs.duration,
        songs.play_count,
        songs.cover_image,
        songs.audio_file,
        songs.created_at,
        songs.status,
        songs.alasan_penolakan,
        albums.album_name
    FROM songs
    LEFT JOIN albums
        ON albums.id = songs.album_id
        AND albums.artist_id = songs.artist_id
    WHERE $whereSQL
    ORDER BY $orderBy
");
$stmt->execute($parameter);
$daftarLagu = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* PESAN */
$pesan = $_GET['pesan'] ?? '';

$pesanTersedia = [
    'berhasil_tambah',
    'berhasil_edit',
    'berhasil_hapus'
];

/* HEADER */
include __DIR__ . '/../../includes/header.php';
?>

<style>
    .alasan-penolakan-lagu {
        margin-top: 12px;
        padding: 12px 14px;
        border: 1px solid rgba(239, 83, 104, .25);
        border-radius: 12px;
        background: rgba(239, 83, 104, .08);
    }

    .alasan-penolakan-lagu .judul-alasan {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 6px;
        color: #ff8193;
        font-size: 12px;
        font-weight: 700;
    }

    .alasan-penolakan-lagu p {
        margin: 0;
        color: #d5dbea;
        font-size: 12px;
        line-height: 1.65;
        overflow-wrap: anywhere;
    }

    .alasan-kosong-lagu {
        color: #aab5c8 !important;
        font-style: italic;
    }
</style>

<div class="admin-wrapper">

    <?php include __DIR__ . '/../../includes/sidebar_artist.php'; ?>

    <main class="main-content">

        <?php include __DIR__ . '/../../includes/navbar.php'; ?>

        <section class="dashboard-content halaman-kelola-lagu">

            <!-- HERO -->
            <div class="hero-kelola-lagu">
                <div class="hero-lagu-konten">

                    <span class="label-hero-lagu">
                        <i class="bi bi-soundwave"></i>
                        MUSIC MANAGEMENT
                    </span>

                    <h1>Ruang Karya Musikmu</h1>

                    <p>
                        Semua lagu yang kamu buat tersimpan di sini.
                        Pantau status pemeriksaan dan kelola koleksi musikmu.
                    </p>

                    <a href="add.php" class="tombol-tambah-lagu">
                        <i class="bi bi-plus-lg"></i>
                        Tambahkan Lagu
                    </a>

                </div>

                <div class="hero-lagu-ilustrasi">
                    <div class="hero-lagu-lingkaran"></div>
                    <i class="bi bi-vinyl-fill"></i>
                    <span>MY MUSIC LIBRARY</span>
                </div>
            </div>

            <!-- RINGKASAN -->
            <div class="ringkasan-lagu-artis">

                <div class="kartu-ringkasan-lagu">
                    <div class="ikon-ringkasan biru">
                        <i class="bi bi-music-note-list"></i>
                    </div>
                    <div>
                        <span>Total Lagu</span>
                        <h3><?= formatAngkaLagu($totalLagu) ?></h3>
                        <small>Koleksi musikmu</small>
                    </div>
                </div>

                <div class="kartu-ringkasan-lagu">
                    <div class="ikon-ringkasan ungu">
                        <i class="bi bi-play-circle-fill"></i>
                    </div>
                    <div>
                        <span>Total Pemutaran</span>
                        <h3><?= formatAngkaLagu($totalPutar) ?></h3>
                        <small>Seluruh lagu diputar</small>
                    </div>
                </div>

                <div class="kartu-ringkasan-lagu">
                    <div class="ikon-ringkasan hijau">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <span>Rata-rata Durasi</span>
                        <h3><?= formatDurasi($rataDurasi) ?></h3>
                        <small>Durasi setiap lagu</small>
                    </div>
                </div>

            </div>

            <!-- RINGKASAN STATUS -->
            <div class="ringkasan-status-lagu">

                <div>
                    <span class="titik-status menunggu"></span>
                    <div>
                        <small>Menunggu</small>
                        <strong><?= formatAngkaLagu($ringkasan['total_menunggu'] ?? 0) ?></strong>
                    </div>
                </div>

                <div>
                    <span class="titik-status disetujui"></span>
                    <div>
                        <small>Disetujui</small>
                        <strong><?= formatAngkaLagu($ringkasan['total_disetujui'] ?? 0) ?></strong>
                    </div>
                </div>

                <div>
                    <span class="titik-status ditolak"></span>
                    <div>
                        <small>Ditolak</small>
                        <strong><?= formatAngkaLagu($ringkasan['total_ditolak'] ?? 0) ?></strong>
                    </div>
                </div>

            </div>

            <!-- JUDUL KOLEKSI -->
            <div class="judul-koleksi-lagu">
                <div>
                    <span class="subjudul-koleksi-lagu">YOUR COLLECTION</span>
                    <h5>Semua Lagu</h5>
                    <p>Atur dan pantau lagu dari koleksi musikmu.</p>
                </div>

                <div class="jumlah-koleksi-lagu">
                    <i class="bi bi-music-note-beamed"></i>
                    <?= formatAngkaLagu($totalHasil) ?> lagu ditemukan
                </div>
            </div>

            <!-- FILTER -->
            <div class="panel-filter-lagu">
                <form method="GET" action="index.php">

                    <div class="baris-filter-lagu">

                        <div class="kolom-pencarian-lagu">
                            <i class="bi bi-search"></i>
                            <input
                                type="text"
                                name="cari"
                                placeholder="Cari judul lagu..."
                                value="<?= amanLagu($cari) ?>"
                            >
                        </div>

                        <div class="kolom-filter-lagu">
                            <i class="bi bi-disc"></i>
                            <select name="album">
                                <option value="">Semua Album</option>

                                <?php foreach ($daftarAlbum as $album): ?>
                                    <option
                                        value="<?= (int) $album['id'] ?>"
                                        <?= (string) $filterAlbum === (string) $album['id'] ? 'selected' : '' ?>
                                    >
                                        <?= amanLagu($album['album_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="kolom-filter-lagu">
                            <i class="bi bi-tags"></i>
                            <select name="genre">
                                <option value="">Semua Genre</option>

                                <?php foreach ($daftarGenre as $genre): ?>
                                    <option
                                        value="<?= amanLagu($genre) ?>"
                                        <?= $filterGenre === $genre ? 'selected' : '' ?>
                                    >
                                        <?= amanLagu($genre) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="kolom-filter-lagu">
                            <i class="bi bi-check-circle"></i>
                            <select name="status">
                                <option value="">Semua Status</option>
                                <option value="menunggu" <?= $filterStatus === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                                <option value="disetujui" <?= $filterStatus === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                                <option value="ditolak" <?= $filterStatus === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                            </select>
                        </div>

                        <div class="kolom-filter-lagu">
                            <i class="bi bi-sort-down"></i>
                            <select name="urutan">
                                <option value="terbaru" <?= $urutan === 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
                                <option value="terlama" <?= $urutan === 'terlama' ? 'selected' : '' ?>>Terlama</option>
                                <option value="judul_az" <?= $urutan === 'judul_az' ? 'selected' : '' ?>>Judul A - Z</option>
                                <option value="judul_za" <?= $urutan === 'judul_za' ? 'selected' : '' ?>>Judul Z - A</option>
                                <option value="terpopuler" <?= $urutan === 'terpopuler' ? 'selected' : '' ?>>Paling Populer</option>
                            </select>
                        </div>

                        <button type="submit" class="tombol-terapkan-filter">
                            <i class="bi bi-funnel"></i>
                            Terapkan
                        </button>

                        <a href="index.php" class="tombol-reset-filter" title="Reset filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>

                    </div>
                </form>
            </div>

            <!-- HASIL KOLEKSI -->
            <div class="hasil-koleksi-lagu">

                <div class="hasil-koleksi-header">
                    <div>
                        <h6>Koleksi Musik</h6>
                        <span>
                            Menampilkan <?= formatAngkaLagu(count($daftarLagu)) ?>
                            dari <?= formatAngkaLagu($totalHasil) ?> lagu
                        </span>
                    </div>

                    <span class="label-koleksi-artis">
                        <i class="bi bi-person-check-fill"></i>
                        Koleksi Pribadi
                    </span>
                </div>

                <?php if (!empty($daftarLagu)): ?>

                    <div class="grid-koleksi-lagu">

                        <?php foreach ($daftarLagu as $nomor => $lagu): ?>

                            <?php
                            $statusLagu = $lagu['status'] ?? 'menunggu';
                            [$teksStatus, $kelasStatus] = labelStatusLagu($statusLagu);
                            ?>

                            <article class="kartu-musik-artis">

                                <!-- COVER -->
                                <div class="gambar-kartu-lagu">

                                    <?php if (!empty($lagu['cover_image'])): ?>
                                        <img
                                            src="../../assets/images/<?= amanLagu(basename($lagu['cover_image'])) ?>"
                                            alt="Cover <?= amanLagu($lagu['title']) ?>"
                                            loading="lazy"
                                        >
                                    <?php else: ?>
                                        <div class="gambar-lagu-default">
                                            <i class="bi bi-music-note-beamed"></i>
                                        </div>
                                    <?php endif; ?>

                                    <span class="nomor-kartu-lagu">
                                        <?= str_pad($nomor + 1, 2, '0', STR_PAD_LEFT) ?>
                                    </span>

                                    <div class="lapisan-gambar-lagu"></div>

                                </div>

                                <!-- INFORMASI LAGU -->
                                <div class="isi-kartu-lagu">

                                    <div class="judul-kartu-lagu">
                                        <div>
                                            <h6 title="<?= amanLagu($lagu['title']) ?>">
                                                <?= amanLagu($lagu['title']) ?>
                                            </h6>

                                            <p>
                                                <?= amanLagu($lagu['album_name'] ?: 'Single') ?>
                                            </p>
                                        </div>

                                        <span class="ikon-musik-kartu">
                                            <i class="bi bi-music-note"></i>
                                        </span>
                                    </div>

                                    <div class="metadata-kartu-lagu">
                                        <span>
                                            <i class="bi bi-tags"></i>
                                            <?= amanLagu($lagu['genre'] ?: 'Belum ada genre') ?>
                                        </span>

                                        <span>
                                            <i class="bi bi-clock"></i>
                                            <?= formatDurasi($lagu['duration']) ?>
                                        </span>
                                    </div>

                                    <!-- STATUS -->
                                    <div class="status-lagu-artis <?= amanLagu($kelasStatus) ?>">
                                        <i class="bi bi-circle-fill"></i>
                                        <?= amanLagu($teksStatus) ?>
                                    </div>

                                    <?php if ($statusLagu === 'menunggu'): ?>

                                        <p class="keterangan-status-lagu">
                                            Lagu sedang menunggu pemeriksaan admin.
                                        </p>

                                    <?php elseif ($statusLagu === 'disetujui'): ?>

                                        <p class="keterangan-status-lagu">
                                            Lagu telah disetujui dan dapat ditampilkan kepada pengguna.
                                        </p>

                                    <?php elseif ($statusLagu === 'ditolak'): ?>

                                        <p class="keterangan-status-lagu">
                                            Lagu belum disetujui. Periksa alasan penolakan berikut dan perbaiki lagumu.
                                        </p>

                                        <div class="alasan-penolakan-lagu">
                                            <div class="judul-alasan">
                                                <i class="bi bi-exclamation-circle-fill"></i>
                                                Alasan Penolakan Admin
                                            </div>

                                            <?php if (!empty(trim((string) ($lagu['alasan_penolakan'] ?? '')))): ?>
                                                <p><?= nl2br(amanLagu($lagu['alasan_penolakan'])) ?></p>
                                            <?php else: ?>
                                                <p class="alasan-kosong-lagu">
                                                    Admin belum memberikan keterangan penolakan.
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                    <?php endif; ?>

                                    <!-- FOOTER KARTU -->
                                    <div class="footer-kartu-lagu">

                                        <div class="jumlah-putar-lagu">
                                            <i class="bi bi-play-fill"></i>
                                            <?= formatAngkaLagu($lagu['play_count']) ?>
                                            <small>diputar</small>
                                        </div>

                                        <div class="aksi-kartu-lagu">

                                            <a
                                                href="edit.php?id=<?= (int) $lagu['id'] ?>"
                                                class="tombol-edit-lagu"
                                                title="Edit lagu"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                            </a>

                                            <form
                                                action="delete.php"
                                                method="POST"
                                                class="form-hapus-lagu-artis"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $lagu['id'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="tombol-hapus-lagu"
                                                    title="Hapus lagu"
                                                >
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>

                                        </div>
                                    </div>

                                </div>
                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="kosong-koleksi-musik">

                        <div class="ikon-kosong-koleksi">
                            <i class="bi bi-music-note-list"></i>
                        </div>

                        <h5>Lagu Tidak Ditemukan</h5>

                        <p>
                            Tidak ada lagu yang cocok dengan pencarian
                            atau filter yang kamu pilih.
                        </p>

                        <a href="index.php" class="tombol-reset-kosong">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            Tampilkan Semua Lagu
                        </a>

                    </div>

                <?php endif; ?>

            </div>

            <footer class="dashboard-footer">
                <span>© <?= date('Y') ?> SONORA Music Website.</span>
                <span>Ruang kreasi musikmu.</span>
            </footer>

        </section>

    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.querySelectorAll('.form-hapus-lagu-artis').forEach(function(form) {

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        Swal.fire({
            title: 'Hapus lagu ini?',
            text: 'Lagu yang dihapus tidak dapat dikembalikan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal',
            background: '#111c30',
            color: '#f4f7ff',
            confirmButtonColor: '#e34f64',
            cancelButtonColor: '#34445f',
            reverseButtons: true
        }).then((hasil) => {

            if (hasil.isConfirmed) {
                form.submit();
            }

        });
    });

});

/* NOTIFIKASI */
<?php if (in_array($pesan, $pesanTersedia, true)): ?>

const pesanLagu = <?= json_encode($pesan) ?>;

const informasiPesan = {
    berhasil_tambah: {
        judul: 'Lagu Berhasil Dikirim!',
        teks: 'Lagu masuk ke daftar menunggu pemeriksaan admin.'
    },
    berhasil_edit: {
        judul: 'Lagu Berhasil Diperbarui!',
        teks: 'Perubahan tersimpan dan lagu kembali menunggu pemeriksaan admin.'
    },
    berhasil_hapus: {
        judul: 'Lagu Dihapus!',
        teks: 'Lagu berhasil dihapus dari koleksimu.'
    }
};

Swal.fire({
    icon: 'success',
    title: informasiPesan[pesanLagu].judul,
    text: informasiPesan[pesanLagu].teks,
    background: '#111c30',
    color: '#f4f7ff',
    confirmButtonColor: '#3998ff'
});

<?php endif; ?>
</script>

<script src="../../assets/js/admin.js"></script>
<script src="../../assets/js/artist.js"></script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>