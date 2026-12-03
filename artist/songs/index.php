<?php
require_once "../auth-artis.php";

$menuAktif = 'lagu';

$cari = trim($_GET['cari'] ?? '');

$stmt = $conn->prepare("
    SELECT
        songs.*,
        albums.album_name
    FROM songs
    LEFT JOIN albums ON albums.id = songs.album_id
    WHERE songs.artist_id = ?
    AND songs.title LIKE ?
    ORDER BY songs.id DESC
");

$stmt->execute([$idArtis, '%' . $cari . '%']);
$daftarLagu = $stmt->fetchAll(PDO::FETCH_ASSOC);

function amanLagu($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function formatDurasi($detik) {
    $detik = (int) $detik;
    return floor($detik / 60) . ':' . str_pad($detik % 60, 2, '0', STR_PAD_LEFT);
}

$pesan = $_GET['pesan'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Lagu | SONORA Artis</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/artist.css">
</head>

<body>

<div class="admin-wrapper">

    <?php include "../../includes/sidebar_artist.php"; ?>

    <main class="main-content">

        <header class="topbar">

            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle">
                    <i class="bi bi-list"></i>
                </button>

                <div>
                    <div class="breadcrumb-text">Halaman / Kelola Lagu</div>
                    <h4>Kelola Lagu</h4>
                </div>
            </div>

            <div class="topbar-right">
                <div class="admin-status">
                    <span class="status-dot"></span>
                    Artis Aktif
                </div>

                <div class="topbar-avatar">
                    <i class="bi bi-mic-fill"></i>
                </div>
            </div>

        </header>


        <section class="dashboard-content">

            <div class="welcome-section">
                <div>
                    <p class="welcome-date">
                        <i class="bi bi-music-note-list"></i>
                        KOLEKSI MUSIKMU
                    </p>

                    <h1>Kelola Lagu</h1>

                    <p>Tambahkan dan kelola seluruh lagu milikmu.</p>
                </div>

                <div class="welcome-decoration">
                    <i class="bi bi-music-note-beamed"></i>
                    <span>MY SONGS</span>
                </div>
            </div>


            <div class="section-heading">
                <div>
                    <h5>Daftar Lagu</h5>
                    <p>Lagu yang terhubung dengan akun Artismu.</p>
                </div>

                <a href="add.php" class="tombol-artis-utama">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Lagu
                </a>
            </div>


            <div class="pencarian-artis">
                <form method="GET">

                    <div class="input-pencarian-artis">
                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            name="cari"
                            placeholder="Cari judul lagu..."
                            value="<?= amanLagu($cari) ?>"
                        >

                        <?php if ($cari !== ''): ?>
                            <a href="index.php" class="hapus-pencarian-artis">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="tombol-cari-artis">
                        Cari
                    </button>

                </form>
            </div>


            <div class="kartu-daftar-lagu">

                <?php if (!empty($daftarLagu)): ?>

                    <?php foreach ($daftarLagu as $nomor => $lagu): ?>

                        <div class="baris-lagu-artis">

                            <?php if (!empty($lagu['cover_image'])): ?>
                                <img
                                    src="../../assets/images/<?= amanLagu($lagu['cover_image']) ?>"
                                    class="cover-lagu-artis"
                                    alt="Cover lagu"
                                >
                            <?php else: ?>
                                <div class="cover-lagu-kosong">
                                    <i class="bi bi-music-note"></i>
                                </div>
                            <?php endif; ?>

                            <div class="info-lagu-artis">
                                <strong><?= amanLagu($lagu['title']) ?></strong>
                                <span>
                                    <?= amanLagu($lagu['album_name'] ?? 'Single') ?>
                                </span>
                            </div>

                            <span class="durasi-lagu-artis">
                                <?= formatDurasi($lagu['duration']) ?>
                            </span>

                            <div class="aksi-lagu-artis">

                                <a
                                    href="edit.php?id=<?= (int) $lagu['id'] ?>"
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

                                    <button type="submit" title="Hapus lagu">
                                        <i class="bi bi-trash3"></i>
                                    </button>

                                </form>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="kosong-lagu-artis">
                        <i class="bi bi-music-note-beamed"></i>
                        <h5>Lagu Belum Tersedia</h5>
                        <p>
                            <?= $cari !== ''
                                ? 'Judul lagu tidak ditemukan.'
                                : 'Kamu belum menambahkan lagu.' ?>
                        </p>

                        <?php if ($cari === ''): ?>
                            <a href="add.php" class="tombol-artis-utama">
                                Tambah Lagu
                            </a>
                        <?php endif; ?>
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
<script src="../../assets/js/admin.js"></script>
<script src="../../assets/js/artist.js"></script>

<?php if ($pesan === 'berhasil_tambah'): ?>
<script>
Swal.fire({
    icon: 'success',
    title: 'Lagu Ditambahkan!',
    text: 'Lagu berhasil disimpan.',
    background: '#111c30',
    color: '#f4f7ff',
    confirmButtonColor: '#477cff'
});
</script>

<?php elseif ($pesan === 'berhasil_edit'): ?>
<script>
Swal.fire({
    icon: 'success',
    title: 'Lagu Diperbarui!',
    text: 'Perubahan lagu berhasil disimpan.',
    background: '#111c30',
    color: '#f4f7ff',
    confirmButtonColor: '#477cff'
});
</script>

<?php elseif ($pesan === 'berhasil_hapus'): ?>
<script>
Swal.fire({
    icon: 'success',
    title: 'Lagu Dihapus!',
    text: 'Lagu berhasil dihapus dari koleksimu.',
    background: '#111c30',
    color: '#f4f7ff',
    confirmButtonColor: '#477cff'
});
</script>
<?php endif; ?>

</body>
</html>