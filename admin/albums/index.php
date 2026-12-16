
<?php
session_start();

require_once "../../config/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

$kataKunci = trim($_GET['cari'] ?? '');

$sql = "
    SELECT
        albums.id,
        albums.album_name,
        albums.release_date,
        albums.cover_image,
        artists.artist_name
    FROM albums
    LEFT JOIN artists ON albums.artist_id = artists.id
";

if ($kataKunci !== '') {
    $sql .= "
        WHERE albums.album_name LIKE :cari
        OR artists.artist_name LIKE :cari
    ";
}

$sql .= " ORDER BY albums.id DESC";

$stmt = $conn->prepare($sql);

if ($kataKunci !== '') {
    $stmt->bindValue(':cari', '%' . $kataKunci . '%');
}

$stmt->execute();
$daftarAlbum = $stmt->fetchAll();

$totalAlbum = (int) $conn->query("SELECT COUNT(*) FROM albums")->fetchColumn();

$status = $_GET['status'] ?? '';

$jenisHalaman = 'admin';
$judulHalaman = 'Kelola Album';
$halamanAktif = 'album';
$fileCssTambahan = 'assets/css/kelola-album.css';
$fileJsTambahan = 'assets/js/kelola-album.js?v=2';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="admin-wrapper">

<?php require_once __DIR__ . '/../../includes/sidebar_admin.php'; ?>

    <main class="main-content">

    <?php require_once __DIR__ . '/../../includes/navbar.php'; ?>

        <section class="dashboard-content">

            <div class="welcome-section album-welcome">
                <div>
                    <p class="welcome-date">
                        <i class="bi bi-stars"></i>
                        MANAJEMEN MUSIK SONORA
                    </p>

                    <h1>Kelola Album</h1>

                    <p>
                        Atur dan kelola seluruh album musik yang tersedia
                        di dalam koleksi SONORA.
                    </p>
                </div>

                <div class="album-welcome-decoration">
                    <i class="bi bi-disc-fill"></i>
                    <span>ALBUM COLLECTION</span>
                </div>
            </div>

            <!-- Tempat menyimpan status untuk SweetAlert -->
            <div
                id="pesan-album"
                data-status="<?= aman($status) ?>"
                hidden
            ></div>

            <div class="section-heading">
                <div>
                    <h5>Ringkasan Album</h5>
                    <p>Informasi jumlah album yang tersimpan.</p>
                </div>

                <span class="update-label">
                    <i class="bi bi-arrow-repeat"></i>
                    Data terbaru
                </span>
            </div>

            <div class="stats-grid album-stats">
                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon icon-purple">
                            <i class="bi bi-disc-fill"></i>
                        </div>

                        <span class="stat-tag">Album</span>
                    </div>

                    <h2><?= number_format($totalAlbum) ?></h2>
                    <p>Total album tersedia</p>

                    <div class="stat-bottom">
                        <i class="bi bi-vinyl-fill"></i>
                        Koleksi album SONORA
                    </div>
                </div>
            </div>

            <div class="section-heading album-list-heading">
                <div>
                    <h5>Daftar Album</h5>
                    <p>Kelola seluruh koleksi album musik SONORA.</p>
                </div>

                <a href="add.php" class="tombol-tambah-album">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Album
                </a>
            </div>

            <div class="pencarian-album">
                <form action="index.php" method="GET">
                    <div class="input-pencarian-album">
                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            name="cari"
                            placeholder="Cari nama album atau artis..."
                            value="<?= aman($kataKunci) ?>"
                        >

                        <?php if ($kataKunci !== ''): ?>
                            <a href="index.php" title="Reset pencarian">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="tombol-cari-album">
                        Cari
                    </button>
                </form>
            </div>

            <div class="album-grid">

                <?php if (!empty($daftarAlbum)): ?>

                    <?php foreach ($daftarAlbum as $index => $album): ?>

                        <div class="album-card">

                            <div class="album-cover-wrapper">

                                <?php if (!empty($album['cover_image'])): ?>
                                    <img
                                        src="../../assets/images/<?= aman(basename($album['cover_image'])) ?>"
                                        alt="Cover album <?= aman($album['album_name']) ?>"
                                        class="album-cover"
                                    >
                                <?php else: ?>
                                    <div class="album-cover-placeholder">
                                        <i class="bi bi-disc-fill"></i>
                                        <span>SONORA</span>
                                    </div>
                                <?php endif; ?>

                                <span class="album-number">
                                    #<?= str_pad($index + 1, 2, '0', STR_PAD_LEFT) ?>
                                </span>

                                <div class="album-actions">

                                    <a
                                        href="detail.php?id=<?= (int) $album['id'] ?>"
                                        class="tombol-detail-album"
                                        title="Detail album"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    <a
                                        href="edit.php?id=<?= (int) $album['id'] ?>"
                                        class="album-edit"
                                        title="Edit album"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <button
                                        type="button"
                                        class="album-delete tombol-hapus-album"
                                        data-id="<?= (int) $album['id'] ?>"
                                        data-nama="<?= aman($album['album_name']) ?>"
                                        title="Hapus album"
                                    >
                                        <i class="bi bi-trash3"></i>
                                    </button>

                                </div>

                                <div class="album-cover-overlay">
                                    <span>
                                        <i class="bi bi-disc-fill"></i>
                                        SONORA ALBUM
                                    </span>
                                </div>
                            </div>

                            <div class="album-card-content">

                                <div class="album-card-title">
                                    <h3><?= aman($album['album_name']) ?></h3>
                                    <span class="album-badge">ALBUM</span>
                                </div>

                                <p class="album-artist">
                                    <i class="bi bi-person-circle"></i>
                                    <?= aman($album['artist_name'] ?? 'Artis tidak tersedia') ?>
                                </p>

                                <div class="album-divider"></div>

                                <div class="album-card-footer">
                                    <span>
                                        <i class="bi bi-calendar3"></i>

                                        <?= !empty($album['release_date'])
                                            ? aman(date('d M Y', strtotime($album['release_date'])))
                                            : 'Belum ditentukan' ?>
                                    </span>

                                    <a
                                        href="edit.php?id=<?= (int) $album['id'] ?>"
                                        title="Edit informasi album"
                                    >
                                        <i class="bi bi-arrow-up-right"></i>
                                    </a>
                                </div>

                            </div>
                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="album-empty">

                        <div class="album-empty-icon">
                            <i class="bi bi-disc"></i>
                        </div>

                        <?php if ($kataKunci !== ''): ?>
                            <h4>Album Tidak Ditemukan</h4>

                            <p>
                                Tidak ada album yang cocok dengan pencarian
                                "<?= aman($kataKunci) ?>".
                            </p>

                            <a href="index.php" class="tombol-tambah-album">
                                Tampilkan Semua Album
                            </a>

                        <?php else: ?>
                            <h4>Belum Ada Album</h4>

                            <p>
                                Tambahkan album pertama untuk mulai
                                mengelola koleksi musik SONORA.
                            </p>

                            <a href="add.php" class="tombol-tambah-album">
                                <i class="bi bi-plus-lg"></i>
                                Tambah Album Pertama
                            </a>
                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </div>

            <footer class="dashboard-footer">
                <span>© <?= date('Y') ?> SONORA Music Website.</span>

                <span>
                    Dibuat dengan <i class="bi bi-heart-fill"></i>
                    untuk pecinta musik.
                </span>
            </footer>

        </section>

    </main>

</div>

<?php include "../../includes/footer.php"; ?>
