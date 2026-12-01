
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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Album | SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/kelola-album.css">
</head>

<body>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <a href="../../index.php" class="brand">
            <span class="brand-icon">
                <i class="bi bi-soundwave"></i>
            </span>
            <span>SONORA</span>
        </a>

        <div class="sidebar-label">MENU UTAMA</div>

        <nav class="sidebar-menu">

            <a href="../dashboard.php" class="menu-link">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard</span>
            </a>

            <a href="../songs/index.php" class="menu-link">
                <i class="bi bi-music-note-list"></i>
                <span>Kelola Lagu</span>
            </a>

            <a href="../artists/index.php" class="menu-link">
                <i class="bi bi-mic-fill"></i>
                <span>Kelola Artis</span>
            </a>

            <a href="index.php" class="menu-link active">
                <i class="bi bi-disc-fill"></i>
                <span>Kelola Album</span>
            </a>

            <a href="../users/index.php" class="menu-link">
                <i class="bi bi-people-fill"></i>
                <span>Data Pengguna</span>
            </a>

        </nav>

        <div class="sidebar-footer">

            <a href="../../auth/logout.php"
               class="menu-link logout-link"
               id="logoutButton">

                <i class="bi bi-box-arrow-left"></i>
                <span>Keluar</span>

            </a>

        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">

            <div class="topbar-left">

                <button class="menu-toggle" id="menuToggle">
                    <i class="bi bi-list"></i>
                </button>

                <div>
                    <div class="breadcrumb-text">
                        Halaman / Kelola Album
                    </div>

                    <h4>Kelola Album</h4>
                </div>

            </div>

            <div class="topbar-right">

                <div class="admin-status">
                    <span class="status-dot"></span>
                    Admin Aktif
                </div>

                <div class="topbar-avatar">
                    <i class="bi bi-person-fill"></i>
                </div>

            </div>

        </header>

        <!-- CONTENT -->
        <section class="dashboard-content">

            <!-- HEADER HALAMAN -->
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

            <!-- NOTIFIKASI -->
            <?php if ($status === 'berhasil_tambah'): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Album berhasil ditambahkan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

            <?php elseif ($status === 'berhasil_edit'): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Album berhasil diperbarui.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

            <?php elseif ($status === 'berhasil_hapus'): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    Album berhasil dihapus.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>

            <?php elseif ($status === 'gagal_hapus'): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>
                    Album gagal dihapus.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- STATISTIK -->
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

            <!-- JUDUL DAN TOMBOL TAMBAH -->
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

            <!-- PENCARIAN -->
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

            <!-- GRID ALBUM -->
            <div class="album-grid">

                <?php if (!empty($daftarAlbum)): ?>

                    <?php foreach ($daftarAlbum as $index => $album): ?>

                        <div class="album-card">

                            <!-- COVER -->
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
                                    <a href="detail.php?id=<?= (int) $album['id']; ?>"
                                        class="tombol-detail-album">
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

                            <!-- INFORMASI ALBUM -->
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/admin.js"></script>
<script src="../../assets/js/kelola-album.js?v=2"></script>

</body>
</html>
