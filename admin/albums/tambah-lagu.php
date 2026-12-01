
<?php
session_start();

require_once "../../config/database.php";

// Cek hak akses admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

$idAlbum = (int) ($_GET['id'] ?? 0);

if ($idAlbum <= 0) {
    header("Location: index.php?status=invalid");
    exit;
}

// Ambil informasi album
$stmt = $conn->prepare("
    SELECT albums.*, artists.artist_name
    FROM albums
    LEFT JOIN artists ON albums.artist_id = artists.id
    WHERE albums.id = ?
");
$stmt->execute([$idAlbum]);

$album = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$album) {
    header("Location: index.php?status=notfound");
    exit;
}

// Pencarian lagu
$cari = trim($_GET['cari'] ?? '');

// Ambil lagu yang belum memiliki album
$sql = "
    SELECT
        songs.id,
        songs.title,
        songs.duration,
        songs.audio_file,
        songs.cover_image,
        artists.artist_name
    FROM songs
    LEFT JOIN artists ON songs.artist_id = artists.id
    WHERE songs.album_id IS NULL
";

$parameter = [];

if ($cari !== '') {
    $sql .= "
        AND (
            songs.title LIKE ?
            OR artists.artist_name LIKE ?
        )
    ";

    $parameter[] = "%$cari%";
    $parameter[] = "%$cari%";
}

$sql .= " ORDER BY songs.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($parameter);

$daftarLagu = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Lagu - SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/detail-album.css">
</head>

<body>

<div class="admin-wrapper">

    <?php include "../../includes/sidebar_admin.php"; ?>

    <main class="main-content">

        <section class="dashboard-content">

            <!-- JUDUL HALAMAN -->
            <div class="judul-halaman-album">

                <div>
                    <a href="detail.php?id=<?= $idAlbum; ?>" class="tombol-kembali-album">
                        <i class="bi bi-arrow-left"></i>
                        Kembali ke Detail Album
                    </a>

                    <p class="label-halaman-album">KELOLA ISI ALBUM</p>

                    <h2>Tambah Lagu</h2>

                    <p class="deskripsi-halaman-album">
                        Pilih lagu yang ingin dimasukkan ke album
                        <strong><?= aman($album['album_name']); ?></strong>.
                    </p>
                </div>

            </div>

            <!-- PENCARIAN -->
            <div class="bagian-pencarian-lagu">

                <form action="" method="GET" class="form-pencarian-lagu">

                    <input type="hidden" name="id" value="<?= $idAlbum; ?>">

                    <div class="kolom-pencarian-lagu">
                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            name="cari"
                            placeholder="Cari judul lagu atau nama artis..."
                            value="<?= aman($cari); ?>"
                        >
                    </div>

                    <button type="submit" class="tombol-cari-lagu">
                        <i class="bi bi-search"></i>
                        Cari Lagu
                    </button>

                    <?php if ($cari !== ''): ?>
                        <a href="tambah-lagu.php?id=<?= $idAlbum; ?>" class="tombol-reset-cari">
                            Reset
                        </a>
                    <?php endif; ?>

                </form>

            </div>

            <!-- DAFTAR LAGU -->
            <div class="bagian-daftar-lagu-album">

                <div class="judul-daftar-lagu-album">

                    <div>
                        <h3>Lagu yang Tersedia</h3>
                        <p>Pilih lagu yang belum dimasukkan ke album lain.</p>
                    </div>

                    <span class="jumlah-daftar-lagu">
                        <?= count($daftarLagu); ?> Lagu
                    </span>

                </div>

                <?php if (count($daftarLagu) > 0): ?>

                    <div class="daftar-lagu-album">

                        <?php foreach ($daftarLagu as $nomor => $lagu): ?>

                            <div class="kartu-lagu-album">

                                <!-- NOMOR LAGU -->
                                <div class="nomor-lagu-album">
                                    <?= $nomor + 1; ?>
                                </div>

                                <!-- GAMBAR COVER -->
                                <div class="gambar-lagu-album">

                                    <?php
                                    $lokasiCover = "../../assets/images/" . ($lagu['cover_image'] ?? '');
                                    ?>

                                    <?php if (!empty($lagu['cover_image']) && file_exists($lokasiCover)): ?>

                                        <img
                                            src="<?= aman($lokasiCover); ?>"
                                            alt="<?= aman($lagu['title']); ?>"
                                        >

                                    <?php else: ?>

                                        <div class="gambar-lagu-kosong">
                                            <i class="bi bi-music-note-beamed"></i>
                                        </div>

                                    <?php endif; ?>

                                </div>

                                <!-- INFORMASI LAGU -->
                                <div class="informasi-lagu-album">

                                    <h5><?= aman($lagu['title']); ?></h5>

                                    <p>
                                        <?= aman($lagu['artist_name'] ?? 'Artis tidak tersedia'); ?>
                                    </p>

                                </div>

                                <!-- DURASI -->
                                <div class="durasi-lagu-album">
                                    <?php
                                    $durasi = (int) ($lagu['duration'] ?? 0);

                                    echo floor($durasi / 60) . ':' .
                                        str_pad($durasi % 60, 2, '0', STR_PAD_LEFT);
                                    ?>
                                </div>

                                <!-- TOMBOL TAMBAHKAN -->
                                <form action="simpan-lagu.php" method="POST">

                                    <input type="hidden" name="album_id" value="<?= $idAlbum; ?>">

                                    <input type="hidden" name="lagu_id" value="<?= (int) $lagu['id']; ?>">

                                    <button type="submit" class="tombol-pilih-lagu">
                                        <i class="bi bi-plus-lg"></i>
                                        Tambahkan
                                    </button>

                                </form>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="album-belum-ada-lagu">

                        <div class="ikon-album-kosong">
                            <i class="bi bi-music-note-list"></i>
                        </div>

                        <h4>Tidak Ada Lagu Tersedia</h4>

                        <p>
                            <?php if ($cari !== ''): ?>
                                Lagu yang kamu cari tidak ditemukan atau sudah memiliki album.
                            <?php else: ?>
                                Semua lagu sudah memiliki album atau belum ada lagu yang ditambahkan.
                            <?php endif; ?>
                        </p>

                    </div>

                <?php endif; ?>

            </div>

            <!-- FOOTER -->
            <footer class="dashboard-footer">
                <span>© 2026 SONORA Music Website</span>
                <span>Dibuat dengan <i class="bi bi-heart-fill"></i> untuk pecinta musik</span>
            </footer>

        </section>

    </main>

</div>

</body>
</html>
