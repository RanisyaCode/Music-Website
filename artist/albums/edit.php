
<?php
require_once __DIR__ . "/../auth-artis.php";

function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Token keamanan form
if (empty($_SESSION['token_album_artis'])) {
    $_SESSION['token_album_artis'] = bin2hex(random_bytes(32));
}

// Ambil ID album
$idAlbum = (int) ($_GET['id'] ?? 0);

if ($idAlbum <= 0) {
    header("Location: index.php?status=notfound");
    exit;
}

// Ambil album yang benar-benar milik artis login
$stmt = $conn->prepare("
    SELECT *
    FROM albums
    WHERE id = ?
    AND artist_id = ?
    LIMIT 1
");

$stmt->execute([$idAlbum, $idArtis]);
$album = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$album) {
    header("Location: index.php?status=notfound");
    exit;
}

$pesanError = [];

$namaAlbum = $album['album_name'];
$tanggalRilis = $album['release_date'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validasi token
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

    // Validasi tanggal
    if ($tanggalRilis !== '') {

        $tanggalValid = DateTime::createFromFormat('Y-m-d', $tanggalRilis);

        if (
            !$tanggalValid ||
            $tanggalValid->format('Y-m-d') !== $tanggalRilis
        ) {
            $pesanError[] = "Format tanggal rilis tidak valid.";
        }
    }

    // Cover lama tetap digunakan jika tidak upload baru
    $namaFile = $album['cover_image'];
    $fileBaruBerhasil = false;
    $lokasiCoverBaru = '';

    // Jika artis memilih cover baru
    if (
        isset($_FILES['cover_image']) &&
        $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['cover_image']['error'] !== UPLOAD_ERR_OK) {

            $pesanError[] = "Cover album gagal diunggah.";

        } elseif ($_FILES['cover_image']['size'] > 5 * 1024 * 1024) {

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

    // Upload cover baru
    if (
        empty($pesanError) &&
        $namaFile !== $album['cover_image']
    ) {

        $folderUpload = __DIR__ . "/../../assets/images/";

        if (!is_dir($folderUpload)) {
            mkdir($folderUpload, 0775, true);
        }

        $lokasiCoverBaru = $folderUpload . $namaFile;

        if (move_uploaded_file(
            $_FILES['cover_image']['tmp_name'],
            $lokasiCoverBaru
        )) {

            $fileBaruBerhasil = true;

        } else {

            $pesanError[] = "Cover album tidak dapat disimpan.";

        }
    }

    // Simpan perubahan
    if (empty($pesanError)) {

        try {

            // Kepemilikan album tetap diperiksa saat UPDATE
            $sql = "
                UPDATE albums
                SET
                    album_name = :album_name,
                    release_date = :release_date,
                    cover_image = :cover_image
                WHERE id = :id
                AND artist_id = :artist_id
            ";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':album_name' => $namaAlbum,
                ':release_date' => $tanggalRilis !== ''
                    ? $tanggalRilis
                    : null,
                ':cover_image' => $namaFile,
                ':id' => $idAlbum,
                ':artist_id' => $idArtis
            ]);

            // Hapus cover lama setelah perubahan berhasil
            if ($fileBaruBerhasil && !empty($album['cover_image'])) {

                $coverLama = __DIR__ . "/../../assets/images/" .
                    basename($album['cover_image']);

                if (is_file($coverLama)) {
                    unlink($coverLama);
                }
            }

            header("Location: index.php?status=berhasil_edit");
            exit;

        } catch (PDOException $e) {

            // Hapus cover baru jika database gagal diperbarui
            if ($fileBaruBerhasil && is_file($lokasiCoverBaru)) {
                unlink($lokasiCoverBaru);
            }

            $pesanError[] = "Album gagal diperbarui. Silakan coba lagi.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Album | SONORA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/form-album.css">
    <link rel="stylesheet" href="../../assets/css/artist.css">

</head>

<body>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <?php
    $menuAktif = 'album';
    include __DIR__ . "/../../includes/sidebar_artist.php";
    ?>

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
                        Halaman / Album Saya / Edit Album
                    </div>

                    <h4>Edit Album</h4>
                </div>

            </div>

            <div class="topbar-right">

                <div class="admin-status">
                    <span class="status-dot"></span>
                    Artis Aktif
                </div>

                <div class="topbar-avatar">
                    <i class="bi bi-person-fill"></i>
                </div>

            </div>

        </header>

        <!-- CONTENT -->
        <section class="dashboard-content">

            <!-- HEADER FORM -->
            <div class="form-heading">

                <div>

                    <span class="form-eyebrow">
                        RUANG KREASI ARTIS
                    </span>

                    <h2>Edit Album</h2>

                    <p>
                        Perbarui informasi album yang sudah kamu miliki.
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
                        <i class="bi bi-pencil-square"></i>
                    </div>

                    <div>
                        <h5>Informasi Album</h5>
                        <p>Ubah detail album sesuai kebutuhan.</p>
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
                                Pemilik album tidak dapat diubah.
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

                        <!-- COVER BARU -->
                        <div class="col-md-6">

                            <label class="form-label">
                                Ganti Cover Album
                            </label>

                            <input
                                type="file"
                                name="cover_image"
                                class="form-control"
                                accept="image/jpeg,image/png,image/webp"
                            >

                            <small class="form-hint">
                                Kosongkan jika tidak ingin mengganti cover.
                                Format JPG, PNG, WEBP. Maksimal 5 MB.
                            </small>

                        </div>

                        <!-- COVER SAAT INI -->
                        <?php if (!empty($album['cover_image'])): ?>

                            <div class="col-12">

                                <label class="form-label">
                                    Cover Saat Ini
                                </label>

                                <div class="cover-preview">

                                    <img
                                        src="../../assets/images/<?= aman(basename($album['cover_image'])) ?>"
                                        alt="Cover album <?= aman($album['album_name']) ?>"
                                    >

                                </div>

                            </div>

                        <?php endif; ?>

                    </div>

                    <!-- TOMBOL -->
                    <div class="form-actions">

                        <a href="index.php" class="btn-batal">
                            Batal
                        </a>

                        <button type="submit" class="btn-simpan">
                            <i class="bi bi-check-circle"></i>
                            Simpan Perubahan
                        </button>

                    </div>

                </form>

            </div>

        </section>

    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../assets/js/admin.js"></script>

</body>
</html>
