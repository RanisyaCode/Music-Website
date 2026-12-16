
<?php
require_once __DIR__ . "/../auth-artis.php";

$menuAktif = 'album';
$judulHalaman = 'Tambah Album';
$jenisHalaman = 'artist';
$fileCssTambahan = '../../assets/css/form-album.css';

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Ambil nama artis yang sedang login
$namaArtis = $namaArtis ?? '';

if (isset($conn, $idArtis)) {
    $stmtArtis = $conn->prepare("
        SELECT artist_name
        FROM artists
        WHERE id = :artist_id
        LIMIT 1
    ");
    $stmtArtis->execute([':artist_id' => $idArtis]);
    $dataArtis = $stmtArtis->fetch(PDO::FETCH_ASSOC);

    if ($dataArtis) {
        $namaArtis = $dataArtis['artist_name'];
    }
}

// Token keamanan form
if (empty($_SESSION['token_album_artis'])) {
    $_SESSION['token_album_artis'] = bin2hex(random_bytes(32));
}

$pesanError = [];

$namaAlbum = '';
$tanggalRilis = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validasi token keamanan
    if (!hash_equals(
        $_SESSION['token_album_artis'],
        $_POST['token'] ?? ''
    )) {
        $pesanError[] = "Permintaan tidak valid. Silakan coba lagi.";
    }

    $namaAlbum = trim($_POST['album_name'] ?? '');
    $tanggalRilis = trim($_POST['release_date'] ?? '');

    // Validasi nama album
    if ($namaAlbum === '') {
        $pesanError[] = "Nama album wajib diisi.";
    }

    // Validasi tanggal rilis
    if ($tanggalRilis !== '') {
        $tanggalValid = DateTime::createFromFormat('Y-m-d', $tanggalRilis);

        if (
            !$tanggalValid ||
            $tanggalValid->format('Y-m-d') !== $tanggalRilis
        ) {
            $pesanError[] = "Format tanggal rilis tidak valid.";
        }
    }

    // Validasi cover album
    $namaFile = '';

    if (
        isset($_FILES['cover_image']) &&
        $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['cover_image']['error'] !== UPLOAD_ERR_OK) {

            $pesanError[] = "Cover album gagal diunggah.";

        } else {

            $ukuranMaksimal = 5 * 1024 * 1024;

            if ($_FILES['cover_image']['size'] > $ukuranMaksimal) {

                $pesanError[] = "Ukuran cover maksimal 5 MB.";

            } else {

                $mime = mime_content_type($_FILES['cover_image']['tmp_name']);

                $formatDiizinkan = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($formatDiizinkan[$mime])) {

                    $pesanError[] = "Format cover harus JPG, PNG, atau WEBP.";

                } else {

                    $namaFile = 'album_' . uniqid() . '.' . $formatDiizinkan[$mime];

                }
            }
        }
    }

    // Simpan cover dan data album
    if (empty($pesanError)) {

        $folderUpload = __DIR__ . "/../../assets/images/";
        $lokasiCover = '';

        if ($namaFile !== '') {

            if (!is_dir($folderUpload)) {
                mkdir($folderUpload, 0775, true);
            }

            $lokasiCover = $folderUpload . $namaFile;

            if (!move_uploaded_file(
                $_FILES['cover_image']['tmp_name'],
                $lokasiCover
            )) {
                $pesanError[] = "Cover album tidak dapat disimpan.";
            }
        }

        if (empty($pesanError)) {

            try {

                // artist_id selalu menggunakan ID artis yang login
                $sql = "
                    INSERT INTO albums
                        (artist_id, album_name, release_date, cover_image)
                    VALUES
                        (:artist_id, :album_name, :release_date, :cover_image)
                ";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    ':artist_id' => $idArtis,
                    ':album_name' => $namaAlbum,
                    ':release_date' => $tanggalRilis !== ''
                        ? $tanggalRilis
                        : null,
                    ':cover_image' => $namaFile
                ]);

                header("Location: index.php?status=berhasil_tambah");
                exit;

            } catch (PDOException $e) {

                // Hapus cover jika penyimpanan database gagal
                if (
                    $namaFile !== '' &&
                    file_exists($lokasiCover)
                ) {
                    unlink($lokasiCover);
                }

                $pesanError[] = "Album gagal ditambahkan. Silakan coba lagi.";

            }
        }
    }
}

// Panggil header setelah seluruh proses PHP selesai
include __DIR__ . "/../../includes/header.php";
?>

<div class="admin-wrapper">

    <?php include __DIR__ . "/../../includes/sidebar_artist.php"; ?>

    <main class="main-content">

        <?php include __DIR__ . "/../../includes/navbar.php"; ?>

        <section class="dashboard-content">

            <!-- HEADER FORM -->
            <div class="form-heading">

                <div>

                    <span class="form-eyebrow">
                        RUANG KREASI ARTIS
                    </span>

                    <h2>Tambah Album Baru</h2>

                    <p>
                        Lengkapi informasi album yang ingin kamu tambahkan
                        ke koleksi SONORA.
                    </p>

                </div>

                <a href="index.php" class="btn-kembali">
                    <i class="bi bi-arrow-left"></i>
                    Kembali
                </a>

            </div>

            <!-- PESAN ERROR -->
            <?php if (!empty($pesanError)): ?>

                <div class="alert alert-danger">

                    <strong>Terjadi kesalahan:</strong>

                    <ul class="mb-0 mt-2">

                        <?php foreach ($pesanError as $pesan): ?>

                            <li><?= aman($pesan) ?></li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>

            <!-- FORM ALBUM -->
            <div class="form-album-card">

                <div class="form-card-heading">

                    <div class="form-icon">
                        <i class="bi bi-disc"></i>
                    </div>

                    <div>
                        <h5>Informasi Album</h5>
                        <p>Masukkan detail album yang ingin kamu buat.</p>
                    </div>

                </div>

                <form method="POST" enctype="multipart/form-data">

                    <input
                        type="hidden"
                        name="token"
                        value="<?= aman($_SESSION['token_album_artis']) ?>"
                    >

                    <div class="row g-4">

                        <!-- NAMA ALBUM -->
                        <div class="col-md-7">

                            <label class="form-label">
                                Nama Album <span>*</span>
                            </label>

                            <input
                                type="text"
                                name="album_name"
                                class="form-control"
                                placeholder="Contoh: Melodrama"
                                value="<?= aman($namaAlbum) ?>"
                                maxlength="255"
                                required
                            >

                        </div>

                        <!-- NAMA ARTIS -->
                        <div class="col-md-5">

                            <label class="form-label">
                                Nama Artis
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?= aman($namaArtis) ?>"
                                readonly
                            >

                            <small class="form-hint">
                                Album akan otomatis menjadi milik akunmu.
                            </small>

                        </div>

                        <!-- TANGGAL RILIS -->
                        <div class="col-md-6">

                            <label class="form-label">
                                Tanggal Rilis
                            </label>

                            <input
                                type="date"
                                name="release_date"
                                class="form-control"
                                value="<?= aman($tanggalRilis) ?>"
                            >

                            <small class="form-hint">
                                Tanggal rilis album (opsional).
                            </small>

                        </div>

                        <!-- COVER ALBUM -->
                        <div class="col-md-6">

                            <label class="form-label">
                                Cover Album
                            </label>

                            <input
                                type="file"
                                name="cover_image"
                                class="form-control"
                                accept="image/jpeg,image/png,image/webp"
                            >

                            <small class="form-hint">
                                Format JPG, PNG, atau WEBP. Maksimal 5 MB.
                            </small>

                        </div>

                    </div>

                    <!-- TOMBOL -->
                    <div class="form-actions">

                        <a href="index.php" class="btn-batal">
                            Batal
                        </a>

                        <button type="submit" class="btn-simpan">
                            <i class="bi bi-check-circle"></i>
                            Simpan Album
                        </button>

                    </div>

                </form>

            </div>

        </section>

    </main>

</div>

<?php include __DIR__ . "/../../includes/footer.php"; ?>
