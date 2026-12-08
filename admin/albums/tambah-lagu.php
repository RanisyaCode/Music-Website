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

// Ambil ID album
$idAlbum = (int) ($_GET['id'] ?? 0);

if ($idAlbum <= 0) {
    header("Location: index.php?status=invalid");
    exit;
}

// Ambil data album
$stmtAlbum = $conn->prepare("
    SELECT albums.*, artists.artist_name
    FROM albums
    LEFT JOIN artists ON albums.artist_id = artists.id
    WHERE albums.id = ?
");

$stmtAlbum->execute([$idAlbum]);
$album = $stmtAlbum->fetch(PDO::FETCH_ASSOC);

if (!$album) {
    header("Location: index.php?status=notfound");
    exit;
}

// Pencarian lagu
$kataKunci = trim($_GET['cari'] ?? '');

$sql = "
    SELECT
        songs.*,
        artists.artist_name
    FROM songs
    LEFT JOIN artists ON songs.artist_id = artists.id
    WHERE songs.album_id IS NULL
";

if ($kataKunci !== '') {
    $sql .= "
        AND (
            songs.title LIKE :cari
            OR artists.artist_name LIKE :cari
        )
    ";
}

$sql .= " ORDER BY songs.id DESC";

$stmtLagu = $conn->prepare($sql);

if ($kataKunci !== '') {
    $stmtLagu->bindValue(':cari', '%' . $kataKunci . '%');
}

$stmtLagu->execute();
$daftarLagu = $stmtLagu->fetchAll(PDO::FETCH_ASSOC);

// Pengaturan halaman
$jenisHalaman = 'admin';
$judulHalaman = 'Tambah Lagu ke Album';
$halamanAktif = 'album';
$fileCssTambahan = 'assets/css/detail-album.css';

include "../../includes/header.php";
?>

<div class="admin-wrapper">

    <?php include "../../includes/sidebar_admin.php"; ?>

    <main class="main-content">

        <?php include "../../includes/navbar.php"; ?>

        <section class="dashboard-content">

            <div class="judul-halaman-album">

                <div>
                    <a
                        href="detail.php?id=<?= $idAlbum; ?>"
                        class="tombol-kembali-album"
                    >
                        <i class="bi bi-arrow-left"></i>
                        Kembali ke Detail Album
                    </a>

                    <p class="label-halaman-album">TAMBAHKAN LAGU</p>

                    <h2><?= aman($album['album_name']); ?></h2>

                    <p class="deskripsi-halaman-album">
                        Pilih lagu yang ingin dimasukkan ke dalam album ini.
                    </p>
                </div>

            </div>

            <!-- INFORMASI ALBUM -->
            <div class="kartu-informasi-album">

                <div class="sampul-informasi-album">
                    <?php
                    $gambarAlbum = !empty($album['cover_image'])
                        ? "../../assets/images/" . basename($album['cover_image'])
                        : "../../assets/images/default-album.png";
                    ?>

                    <img
                        src="<?= aman($gambarAlbum); ?>"
                        alt="Cover <?= aman($album['album_name']); ?>"
                        onerror="this.src='../../assets/images/default-album.png'"
                    >
                </div>

                <div class="isi-informasi-album">

                    <span class="label-kecil-album">ALBUM SONORA</span>

                    <h3><?= aman($album['album_name']); ?></h3>

                    <div class="detail-informasi-album">
                        <p>
                            <i class="bi bi-person"></i>
                            <?= aman($album['artist_name'] ?? 'Artis tidak tersedia'); ?>
                        </p>
                    </div>

                </div>

            </div>

            <!-- DAFTAR LAGU YANG BISA DITAMBAHKAN -->
            <div class="bagian-daftar-lagu-album">

                <div class="judul-daftar-lagu-album">

                    <div>
                        <h3>Pilih Lagu</h3>
                        <p>
                            Lagu yang tersedia dan belum dimasukkan ke album lain.
                        </p>
                    </div>

                </div>

                <!-- PENCARIAN -->
                <form method="GET" action="tambah-lagu.php" class="mb-4">

                    <input
                        type="hidden"
                        name="id"
                        value="<?= $idAlbum; ?>"
                    >

                    <div class="input-group">
                        <input
                            type="text"
                            name="cari"
                            class="form-control"
                            placeholder="Cari judul lagu atau nama artis..."
                            value="<?= aman($kataKunci); ?>"
                        >

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i>
                            Cari
                        </button>

                        <?php if ($kataKunci !== ''): ?>
                            <a
                                href="tambah-lagu.php?id=<?= $idAlbum; ?>"
                                class="btn btn-secondary"
                            >
                                Reset
                            </a>
                        <?php endif; ?>
                    </div>

                </form>

                <?php if (!empty($daftarLagu)): ?>

                    <div class="daftar-lagu-album">

                        <?php foreach ($daftarLagu as $nomor => $lagu): ?>

                            <div class="kartu-lagu-album">

                                <div class="nomor-lagu-album">
                                    <?= $nomor + 1; ?>
                                </div>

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

                                        <div
                                            class="gambar-lagu-kosong"
                                            style="display:none;"
                                        >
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

                                <form
                                    action="simpan-lagu.php"
                                    method="POST"
                                    class="form-lepas-lagu"
                                >

                                    <input
                                        type="hidden"
                                        name="album_id"
                                        value="<?= $idAlbum; ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="lagu_id"
                                        value="<?= (int) $lagu['id']; ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="tombol-tambah-lagu-album"
                                        title="Tambahkan lagu ke album"
                                    >
                                        <i class="bi bi-plus-lg"></i>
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

                        <?php if ($kataKunci !== ''): ?>

                            <h4>Lagu Tidak Ditemukan</h4>

                            <p>
                                Tidak ada lagu yang cocok dengan pencarian
                                "<?= aman($kataKunci); ?>".
                            </p>

                        <?php else: ?>

                            <h4>Semua Lagu Sudah Memiliki Album</h4>

                            <p>
                                Belum ada lagu yang tersedia untuk ditambahkan.
                            </p>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>

<?php include "../../includes/footer.php"; ?>