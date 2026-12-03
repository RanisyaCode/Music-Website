<?php
session_start();

require_once "../../config/database.php";

// Pastikan hanya admin yang bisa masuk
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Mengamankan teks
function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Mengubah detik menjadi format MM:SS
function formatDurasi($durasi) {
    $durasi = trim((string) $durasi);

    if ($durasi === '') {
        return '-';
    }

    // Mendukung data lama yang sudah berbentuk MM:SS
    if (strpos($durasi, ':') !== false) {
        $bagian = explode(':', $durasi);

        if (count($bagian) === 2) {
            return sprintf('%02d:%02d', (int) $bagian[0], (int) $bagian[1]);
        }

        return '-';
    }

    $totalDetik = (int) $durasi;

    if ($totalDetik < 0) {
        return '-';
    }

    $menit = floor($totalDetik / 60);
    $detik = $totalDetik % 60;

    return sprintf('%02d:%02d', $menit, $detik);
}

$adminName = $_SESSION['name'] ?? 'Administrator';
$kataKunci = trim($_GET['cari'] ?? '');

// Mengambil data lagu beserta artis dan album
$sql = "
    SELECT
        songs.id,
        songs.title,
        songs.lyrics,
        songs.duration,
        songs.audio_file,
        songs.cover_image,
        artists.artist_name,
        albums.album_name
    FROM songs
    LEFT JOIN artists ON songs.artist_id = artists.id
    LEFT JOIN albums ON songs.album_id = albums.id
";

if ($kataKunci !== '') {
    $sql .= "
        WHERE songs.title LIKE :cari
        OR artists.artist_name LIKE :cari
        OR albums.album_name LIKE :cari
    ";
}

$sql .= " ORDER BY songs.id DESC";

$stmt = $conn->prepare($sql);

if ($kataKunci !== '') {
    $stmt->bindValue(':cari', '%' . $kataKunci . '%');
}

$stmt->execute();
$daftarLagu = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Menghitung jumlah seluruh lagu
$totalLagu = (int) $conn->query("SELECT COUNT(*) FROM songs")->fetchColumn();

// Menyiapkan pesan notifikasi
$status = $_GET['status'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Lagu | SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/kelola-lagu.css">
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

            <a href="index.php" class="menu-link active">
                <i class="bi bi-music-note-list"></i>
                <span>Kelola Lagu</span>
            </a>

            <a href="../artists/index.php" class="menu-link">
                <i class="bi bi-mic-fill"></i>
                <span>Kelola Artis</span>
            </a>

            <a href="../albums/index.php" class="menu-link">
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
                        Halaman / Kelola Lagu
                    </div>

                    <h4>Kelola Lagu</h4>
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
            <div class="welcome-section">

                <div>
                    <p class="welcome-date">
                        <i class="bi bi-stars"></i>
                        MANAJEMEN MUSIK SONORA
                    </p>

                    <h1>Kelola Lagu</h1>

                    <p>
                        Atur koleksi lagu, informasi musik, dan file audio
                        yang tersedia di SONORA.
                    </p>
                </div>

                <div class="welcome-decoration">
                    <i class="bi bi-music-note-beamed"></i>
                    <span>SONORA MUSIC</span>
                </div>

            </div>

            <!-- RINGKASAN -->
            <div class="section-heading">

                <div>
                    <h5>Ringkasan Lagu</h5>
                    <p>Informasi jumlah lagu yang tersimpan.</p>
                </div>

                <span class="update-label">
                    <i class="bi bi-arrow-repeat"></i>
                    Data terbaru
                </span>

            </div>

            <div class="stats-grid">

                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-icon icon-purple">
                            <i class="bi bi-music-note-beamed"></i>
                        </div>

                        <span class="stat-tag">Musik</span>
                    </div>

                    <h2><?= number_format($totalLagu) ?></h2>

                    <p>Total lagu tersedia</p>

                    <div class="stat-bottom">
                        <i class="bi bi-vinyl-fill"></i>
                        Koleksi musik SONORA
                    </div>

                </div>

            </div>

            <!-- DAFTAR LAGU -->
            <div class="section-heading users-heading">

                <div>
                    <h5>Daftar Lagu</h5>
                    <p>Kelola seluruh koleksi lagu SONORA.</p>
                </div>

                <a href="add.php" class="tombol-tambah-lagu">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Lagu
                </a>

            </div>

            <!-- PENCARIAN -->
            <div class="pencarian-lagu">

                <form action="" method="GET">

                    <div class="input-pencarian-lagu">
                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            name="cari"
                            placeholder="Cari judul lagu, artis, atau album..."
                            value="<?= aman($kataKunci) ?>"
                        >

                        <?php if ($kataKunci !== ''): ?>
                            <a href="index.php" class="hapus-pencarian-lagu">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>

                    </div>

                    <button type="submit" class="tombol-cari-lagu">
                        Cari
                    </button>

                </form>

            </div>

            <!-- TABEL DESKTOP -->
            <div class="table-card desktop-lagu">

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Judul Lagu</th>
                                <th>Artis</th>
                                <th>Album</th>
                                <th>Durasi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (!empty($daftarLagu)): ?>

                            <?php foreach ($daftarLagu as $nomor => $lagu): ?>

                                <tr>

                                    <td><?= $nomor + 1 ?></td>

                                    <td>
                                        <div class="lagu-cell">

                                            <?php if (!empty($lagu['cover_image'])): ?>

                                                <img
                                                    src="../../assets/images/<?= aman($lagu['cover_image']) ?>"
                                                    alt="Cover lagu"
                                                    class="cover-lagu"
                                                >

                                            <?php else: ?>

                                                <div class="avatar-lagu">
                                                    <i class="bi bi-music-note-beamed"></i>
                                                </div>

                                            <?php endif; ?>

                                            <strong>
                                                <?= aman($lagu['title']) ?>
                                            </strong>

                                        </div>
                                    </td>

                                    <td>
                                        <?= aman($lagu['artist_name'] ?? 'Tidak diketahui') ?>
                                    </td>

                                    <td>
                                        <?= aman($lagu['album_name'] ?? 'Tanpa album') ?>
                                    </td>

                                    <td>
                                        <span class="durasi-lagu">
                                            <?= aman(formatDurasi($lagu['duration'] ?? '')) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="aksi-lagu">

                                            <a
                                                href="edit.php?id=<?= (int) $lagu['id'] ?>"
                                                class="tombol-edit-lagu"
                                                title="Edit lagu"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                            </a>

                                            <form action="delete.php" method="POST" class="form-hapus-lagu">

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
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="empty-data">
                                    <i class="bi bi-music-note-list"></i>
                                    <p>
                                        <?= $kataKunci !== ''
                                            ? 'Lagu tidak ditemukan.'
                                            : 'Belum ada koleksi lagu.' ?>
                                    </p>
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <div class="table-footer">

                    <span>
                        Menampilkan <?= count($daftarLagu) ?> dari
                        <?= $totalLagu ?> lagu
                    </span>

                    <span class="table-footer-brand">
                        <i class="bi bi-soundwave"></i> SONORA
                    </span>

                </div>

            </div>

            <!-- TAMPILAN MOBILE -->
            <div class="mobile-lagu">

                <?php if (!empty($daftarLagu)): ?>

                    <?php foreach ($daftarLagu as $nomor => $lagu): ?>

                        <div class="mobile-lagu-card">

                            <div class="mobile-lagu-top">

                                <div class="mobile-lagu-info">

                                    <?php if (!empty($lagu['cover_image'])): ?>

                                        <img
                                            src="../../assets/images/<?= aman($lagu['cover_image']) ?>"
                                            alt="Cover lagu"
                                            class="mobile-cover-lagu"
                                        >

                                    <?php else: ?>

                                        <div class="mobile-avatar-lagu">
                                            <i class="bi bi-music-note-beamed"></i>
                                        </div>

                                    <?php endif; ?>

                                    <div class="mobile-lagu-nama">
                                        <strong>
                                            <?= aman($lagu['title']) ?>
                                        </strong>

                                        <span>
                                            <?= aman($lagu['artist_name'] ?? 'Tidak diketahui') ?>
                                        </span>
                                    </div>

                                </div>

                                <span class="nomor-lagu">
                                    #<?= $nomor + 1 ?>
                                </span>

                            </div>

                            <div class="mobile-lagu-detail">

                                <div>
                                    <span>Album</span>
                                    <strong>
                                        <?= aman($lagu['album_name'] ?? 'Tanpa album') ?>
                                    </strong>
                                </div>

                                <div>
                                    <span>Durasi</span>
                                    <strong>
                                        <?= aman(formatDurasi($lagu['duration'] ?? '')) ?>
                                    </strong>
                                </div>

                            </div>

                            <div class="mobile-lagu-aksi">

                                <a href="edit.php?id=<?= (int) $lagu['id'] ?>">
                                    <i class="bi bi-pencil-square"></i>
                                    Edit
                                </a>

                                <form action="delete.php" method="POST" class="form-hapus-lagu">

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $lagu['id'] ?>"
                                    >

                                    <button type="submit">
                                        <i class="bi bi-trash3"></i>
                                        Hapus
                                    </button>

                                </form>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="mobile-empty-lagu">
                        <i class="bi bi-music-note-list"></i>
                        <p>
                            <?= $kataKunci !== ''
                                ? 'Lagu tidak ditemukan.'
                                : 'Belum ada koleksi lagu.' ?>
                        </p>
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

<!-- SWEETALERT -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- JAVASCRIPT -->
<script src="../../assets/js/admin.js"></script>
<script src="../../assets/js/kelola-lagu.js"></script>

</body>
</html>