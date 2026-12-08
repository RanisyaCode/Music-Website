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

// Token keamanan form
if (empty($_SESSION['token_album'])) {
    $_SESSION['token_album'] = bin2hex(random_bytes(32));
}

$daftarArtis = $conn->query("
    SELECT id, artist_name
    FROM artists
    ORDER BY artist_name ASC
")->fetchAll();

$pesanError = [];

$namaAlbum = "";
$idArtis = "";
$tanggalRilis = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['token_album'], $_POST['token'] ?? '')) {
        $pesanError[] = "Permintaan tidak valid. Silakan coba lagi.";
    }

    $namaAlbum = trim($_POST['album_name'] ?? '');
    $idArtis = (int) ($_POST['artist_id'] ?? 0);
    $tanggalRilis = trim($_POST['release_date'] ?? '');

    if ($namaAlbum === '') {
        $pesanError[] = "Nama album wajib diisi.";
    }

    if ($idArtis <= 0) {
        $pesanError[] = "Silakan pilih artis.";
    }

    // Pastikan artis tersedia
    $cekArtis = $conn->prepare("SELECT id FROM artists WHERE id = ?");
    $cekArtis->execute([$idArtis]);

    if (!$cekArtis->fetch()) {
        $pesanError[] = "Artis yang dipilih tidak ditemukan.";
    }

    // Upload cover album
    $namaFile = '';

    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {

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

    if (empty($pesanError)) {

        // Simpan file cover jika ada
        if ($namaFile !== '') {
            $folderUpload = "../../assets/images/";

            if (!is_dir($folderUpload)) {
                mkdir($folderUpload, 0775, true);
            }

            if (!move_uploaded_file(
                $_FILES['cover_image']['tmp_name'],
                $folderUpload . $namaFile
            )) {
                $pesanError[] = "Cover album tidak dapat disimpan.";
            }
        }
    }

    if (empty($pesanError)) {
        try {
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
                ':release_date' => $tanggalRilis !== '' ? $tanggalRilis : null,
                ':cover_image' => $namaFile
            ]);

            header("Location: index.php?status=berhasil_tambah");
            exit;

        } catch (PDOException $e) {
            if ($namaFile !== '' && file_exists("../../assets/images/" . $namaFile)) {
                unlink("../../assets/images/" . $namaFile);
            }

            $pesanError[] = "Album gagal ditambahkan. Silakan coba lagi.";
        }
    }
}

// Pengaturan halaman
$jenisHalaman = 'admin';
$judulHalaman = 'Tambah Album';
$halamanAktif = 'album';
$fileCssTambahan = 'assets/css/form-album.css';

include "../../includes/header.php";
?>

<div class="admin-wrapper">

    <?php include "../../includes/sidebar_admin.php"; ?>

    <main class="main-content">

        <?php include "../../includes/navbar.php"; ?>

        <section class="dashboard-content">

            <div class="form-heading">
                <div>
                    <span class="form-eyebrow">MANAJEMEN MUSIK</span>
                    <h2>Tambah Album Baru</h2>
                    <p>Lengkapi informasi album yang ingin ditambahkan.</p>
                </div>

                <a href="index.php" class="btn-kembali">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>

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

            <?php if (count($daftarArtis) === 0): ?>
                <div class="alert alert-warning">
                    Belum ada data artis. Tambahkan artis terlebih dahulu sebelum membuat album.
                    <a href="../artists/index.php" class="alert-link">Kelola artis</a>
                </div>
            <?php endif; ?>

            <div class="form-album-card">

                <div class="form-card-heading">
                    <div class="form-icon">
                        <i class="bi bi-disc"></i>
                    </div>

                    <div>
                        <h5>Informasi Album</h5>
                        <p>Masukkan detail album di bawah ini.</p>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data">

                    <input
                        type="hidden"
                        name="token"
                        value="<?= aman($_SESSION['token_album']) ?>"
                    >

                    <div class="row g-4">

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
                                required
                            >
                        </div>

                        <div class="col-md-5">
                            <label class="form-label">
                                Artis <span>*</span>
                            </label>

                            <select name="artist_id" class="form-select" required>
                                <option value="">Pilih artis</option>

                                <?php foreach ($daftarArtis as $artis): ?>
                                    <option
                                        value="<?= (int) $artis['id'] ?>"
                                        <?= (int) $idArtis === (int) $artis['id'] ? 'selected' : '' ?>
                                    >
                                        <?= aman($artis['artist_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tanggal Rilis</label>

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

                        <div class="col-md-6">
                            <label class="form-label">Cover Album</label>

                            <input
                                type="file"
                                name="cover_image"
                                class="form-control"
                                accept="image/jpeg,image/png,image/webp"
                            >

                            <small class="form-hint">
                                Format JPG, PNG, WEBP. Maksimal 5 MB.
                            </small>
                        </div>

                    </div>

                    <div class="form-actions">
                        <a href="index.php" class="btn-batal">Batal</a>

                        <button
                            type="submit"
                            class="btn-simpan"
                            <?= count($daftarArtis) === 0 ? 'disabled' : '' ?>
                        >
                            <i class="bi bi-check-circle"></i>
                            Simpan Album
                        </button>
                    </div>

                </form>

            </div>

        </section>

    </main>

</div>

<?php include "../../includes/footer.php"; ?>