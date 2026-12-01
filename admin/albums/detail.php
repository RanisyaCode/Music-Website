
<?php
session_start();

require_once "../../config/database.php";

// Cek apakah yang masuk adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Mengamankan teks agar tidak menjalankan kode HTML
function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Ambil ID album dari URL
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php?status=invalid");
    exit;
}

// Ambil data album
$stmt = $conn->prepare("
    SELECT albums.*, artists.artist_name
    FROM albums
    LEFT JOIN artists ON albums.artist_id = artists.id
    WHERE albums.id = ?
");

$stmt->execute([$id]);
$album = $stmt->fetch(PDO::FETCH_ASSOC);

// Jika album tidak ditemukan
if (!$album) {
    header("Location: index.php?status=notfound");
    exit;
}

// Ambil semua lagu yang ada di album
$stmt = $conn->prepare("
    SELECT songs.*, artists.artist_name
    FROM songs
    LEFT JOIN artists ON songs.artist_id = artists.id
    WHERE songs.album_id = ?
    ORDER BY songs.id DESC
");

$stmt->execute([$id]);
$daftarLagu = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hitung jumlah lagu
$jumlahLagu = count($daftarLagu);

// Ambil gambar album
$gambarAlbum = !empty($album['cover_image'])
    ? "../../assets/images/" . basename($album['cover_image'])
    : "../../assets/images/default-album.png";

// Ambil status untuk notifikasi
$status = $_GET['status'] ?? '';

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Album - SONORA</title>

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
                    <a href="index.php" class="tombol-kembali-album">
                        <i class="bi bi-arrow-left"></i>
                        Kembali ke Kelola Album
                    </a>

                    <p class="label-halaman-album">INFORMASI ALBUM</p>

                    <h2><?= aman($album['album_name']); ?></h2>

                    <p class="deskripsi-halaman-album">
                        Informasi album dan daftar lagu yang terdapat di dalamnya.
                    </p>
                </div>

                <a href="tambah-lagu.php?id=<?= $id; ?>" class="tombol-tambah-lagu-album">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Lagu
                </a>

            </div>

            <!-- INFORMASI ALBUM -->
            <div class="kartu-informasi-album">

                <div class="sampul-informasi-album">
                    <img
                        src="<?= aman($gambarAlbum); ?>"
                        alt="Cover album <?= aman($album['album_name']); ?>"
                        onerror="this.src='../../assets/images/default-album.png'"
                    >
                </div>

                <div class="isi-informasi-album">

                    <span class="label-kecil-album">
                        ALBUM SONORA
                    </span>

                    <h3><?= aman($album['album_name']); ?></h3>

                    <div class="detail-informasi-album">

                        <p>
                            <i class="bi bi-person"></i>
                            <?= aman($album['artist_name'] ?? 'Artis tidak tersedia'); ?>
                        </p>

                        <p>
                            <i class="bi bi-calendar-event"></i>

                            <?php if (!empty($album['release_date'])): ?>
                                <?= date('d F Y', strtotime($album['release_date'])); ?>
                            <?php else: ?>
                                Tanggal tidak tersedia
                            <?php endif; ?>

                        </p>

                    </div>

                    <div class="jumlah-lagu-album">
                        <i class="bi bi-music-note-list"></i>
                        <?= $jumlahLagu; ?> Lagu
                    </div>

                </div>

            </div>

            <!-- DAFTAR LAGU -->
            <div class="bagian-daftar-lagu-album">

                <div class="judul-daftar-lagu-album">

                    <div>
                        <h3>Daftar Lagu</h3>
                        <p>Semua lagu yang termasuk dalam album ini.</p>
                    </div>

                    <span class="jumlah-daftar-lagu">
                        <?= $jumlahLagu; ?> Lagu
                    </span>

                </div>

                <?php if ($jumlahLagu > 0): ?>

                    <div class="daftar-lagu-album">

                        <?php foreach ($daftarLagu as $nomor => $lagu): ?>

                            <div class="kartu-lagu-album">

                                <div class="nomor-lagu-album">
                                    <?= $nomor + 1; ?>
                                </div>

                                <!-- GAMBAR LAGU -->
                                <div class="gambar-lagu-album">

                                    <?php
                                    $gambarLagu = !empty($lagu['cover_image'])
                                        ? "../../assets/images/" . basename($lagu['cover_image'])
                                        : "";
                                    ?>

                                    <?php if ($gambarLagu !== ''): ?>

                                        <img
                                            src="<?= aman($gambarLagu); ?>"
                                            alt="<?= aman($lagu['title']); ?>"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='grid';"
                                        >

                                        <div class="gambar-lagu-kosong" style="display:none;">
                                            <i class="bi bi-music-note-beamed"></i>
                                        </div>

                                    <?php else: ?>

                                        <div class="gambar-lagu-kosong">
                                            <i class="bi bi-music-note-beamed"></i>
                                        </div>

                                    <?php endif; ?>

                                </div>

                                <div class="informasi-lagu-album">

                                    <h5><?= aman($lagu['title']); ?></h5>

                                    <p>
                                        <?= aman($lagu['artist_name'] ?? 'Artis tidak tersedia'); ?>
                                    </p>

                                </div>

                                <div class="durasi-lagu-album">
                                    <?php
                                    $durasi = (int) ($lagu['duration'] ?? 0);

                                    echo floor($durasi / 60) . ':' .
                                        str_pad($durasi % 60, 2, '0', STR_PAD_LEFT);
                                    ?>
                                </div>

                                <!-- FORM LEPAS LAGU -->
                                <form
                                    action="lepas-lagu.php"
                                    method="POST"
                                    class="form-lepas-lagu"
                                    onsubmit="return konfirmasiLepasLagu(event, this);"
                                >

                                    <input type="hidden" name="album_id" value="<?= $id; ?>">

                                    <input type="hidden" name="lagu_id" value="<?= (int) $lagu['id']; ?>">

                                    <button
                                        type="submit"
                                        class="tombol-lepas-lagu"
                                        title="Lepaskan lagu dari album"
                                    >
                                        <i class="bi bi-link-45deg"></i>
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

                        <h4>Belum Ada Lagu</h4>

                        <p>
                            Album ini belum memiliki lagu.
                            Tambahkan lagu agar album lebih lengkap.
                        </p>

                        <a href="tambah-lagu.php?id=<?= $id; ?>" class="tombol-tambah-lagu-album">
                            <i class="bi bi-plus-lg"></i>
                            Tambahkan Lagu
                        </a>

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

<!-- SWEETALERT2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>

// Konfirmasi sebelum melepas lagu
function konfirmasiLepasLagu(event, form) {

    event.preventDefault();

    Swal.fire({
        title: 'Lepaskan Lagu?',
        text: 'Lagu ini akan dikeluarkan dari album, tetapi tetap tersimpan di database.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c4c',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Lepaskan',
        cancelButtonText: 'Batal',
        background: '#111c33',
        color: '#f4f7ff'
    }).then((hasil) => {

        if (hasil.isConfirmed) {
            form.submit();
        }

    });

    return false;
}

// Notifikasi setelah proses melepas lagu
const status = <?= json_encode($status); ?>;

if (status === 'berhasil_lepas') {

    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: 'Lagu berhasil dilepaskan dari album.',
        background: '#111c33',
        color: '#f4f7ff',
        confirmButtonColor: '#3998ff'
    });

} else if (status === 'gagal_lepas') {

    Swal.fire({
        icon: 'error',
        title: 'Gagal!',
        text: 'Lagu gagal dilepaskan dari album.',
        background: '#111c33',
        color: '#f4f7ff',
        confirmButtonColor: '#3998ff'
    });

} else if (status === 'lagu_tidak_ditemukan') {

    Swal.fire({
        icon: 'warning',
        title: 'Lagu Tidak Ditemukan',
        text: 'Lagu tersebut tidak ditemukan di album ini.',
        background: '#111c33',
        color: '#f4f7ff',
        confirmButtonColor: '#3998ff'
    });

}

</script>

<script>
const tombolMenu = document.getElementById("tombolMenu");
const sidebar = document.querySelector(".sidebar");

if (tombolMenu && sidebar) {
    tombolMenu.addEventListener("click", function () {
        sidebar.classList.toggle("show");
    });
}
</script>

</body>
</html>
