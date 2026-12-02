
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

// Ambil ID lagu
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Ambil data lagu
$stmt = $conn->prepare("SELECT * FROM songs WHERE id = :id");
$stmt->execute([':id' => $id]);
$lagu = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lagu) {
    header("Location: index.php");
    exit;
}

// Ambil data artis
$stmtArtis = $conn->prepare("SELECT id, artist_name FROM artists ORDER BY artist_name ASC");
$stmtArtis->execute();
$dataArtis = $stmtArtis->fetchAll(PDO::FETCH_ASSOC);

// Ambil data album
$stmtAlbum = $conn->prepare("SELECT id, album_name FROM albums ORDER BY album_name ASC");
$stmtAlbum->execute();
$dataAlbum = $stmtAlbum->fetchAll(PDO::FETCH_ASSOC);

$pesan = "";

// Proses edit lagu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['title'] ?? '');
    $lirik = trim($_POST['lyrics'] ?? '');
    $artis = $_POST['artist_id'] ?? '';
    $album = !empty($_POST['album_id']) ? $_POST['album_id'] : null;
    $durasi = trim($_POST['duration'] ?? '');

    $folderAudio = "../../assets/audio/";
    $folderCover = "../../assets/images/";

    $audioLama = $lagu['audio_file'];
    $coverLama = $lagu['cover_image'];

    $namaAudio = $audioLama;
    $namaCover = $coverLama;

    if ($judul === '' || $artis === '' || $durasi === '') {
        $pesan = "Judul, artis, dan durasi wajib diisi.";
    } else {
        // Upload audio baru jika dipilih
        if (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['audio_file']['error'] !== UPLOAD_ERR_OK) {
                $pesan = "Gagal mengunggah file audio.";
            } else {
                $ekstensiAudio = strtolower(pathinfo($_FILES['audio_file']['name'], PATHINFO_EXTENSION));
                $ekstensiDiizinkan = ['mp3', 'wav', 'ogg'];

                if (!in_array($ekstensiAudio, $ekstensiDiizinkan)) {
                    $pesan = "Format audio harus MP3, WAV, atau OGG.";
                } else {
                    $namaAudio = uniqid('lagu_', true) . '.' . $ekstensiAudio;

                    if (!is_dir($folderAudio)) {
                        mkdir($folderAudio, 0777, true);
                    }

                    if (!move_uploaded_file($_FILES['audio_file']['tmp_name'], $folderAudio . $namaAudio)) {
                        $pesan = "Gagal menyimpan file audio baru.";
                    }
                }
            }
        }

        // Upload cover baru jika dipilih
        if ($pesan === "" && isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['cover_image']['error'] !== UPLOAD_ERR_OK) {
                $pesan = "Gagal mengunggah cover lagu.";
            } else {
                $ekstensiCover = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
                $coverDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($ekstensiCover, $coverDiizinkan)) {
                    $pesan = "Format cover harus JPG, JPEG, PNG, atau WEBP.";
                } else {
                    $namaCover = uniqid('cover_', true) . '.' . $ekstensiCover;

                    if (!is_dir($folderCover)) {
                        mkdir($folderCover, 0777, true);
                    }

                    if (!move_uploaded_file($_FILES['cover_image']['tmp_name'], $folderCover . $namaCover)) {
                        $pesan = "Gagal menyimpan cover baru.";
                    }
                }
            }
        }

        // Simpan perubahan ke database
        if ($pesan === "") {
            try {
                $query = "UPDATE songs SET
                    artist_id = :artist_id,
                    album_id = :album_id,
                    title = :title,
                    lyrics = :lyrics,
                    duration = :duration,
                    audio_file = :audio_file,
                    cover_image = :cover_image
                    WHERE id = :id";

                $stmt = $conn->prepare($query);
                $stmt->execute([
                    ':artist_id' => $artis,
                    ':album_id' => $album,
                    ':title' => $judul,
                    ':lyrics' => $lirik,
                    ':duration' => $durasi,
                    ':audio_file' => $namaAudio,
                    ':cover_image' => $namaCover ?: null,
                    ':id' => $id
                ]);

                // Hapus file lama setelah data berhasil diperbarui
                if ($namaAudio !== $audioLama && $audioLama && file_exists($folderAudio . $audioLama)) {
                    unlink($folderAudio . $audioLama);
                }

                if ($namaCover !== $coverLama && $coverLama && file_exists($folderCover . $coverLama)) {
                    unlink($folderCover . $coverLama);
                }

                header("Location: index.php?status=berhasil_edit");
                exit;
            } catch (PDOException $e) {
                $pesan = "Gagal memperbarui data lagu.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Lagu - SONORA</title>

    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/bootstrap-icons.css">
    <link rel="stylesheet" href="../../assets/css/admin.css">
    <link rel="stylesheet" href="../../assets/css/kelola-lagu.css">
</head>
<body>

<div class="admin-wrapper">

    <!-- SIDEBAR -->
    <?php include "../../includes/sidebar_admin.php"; ?>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <div class="dashboard-content">

            <div class="form-lagu-card">

                <div class="form-lagu-heading">
                    <div>
                        <h2>Edit Lagu</h2>
                        <p>Perbarui informasi lagu yang sudah tersimpan.</p>
                    </div>

                    <a href="index.php" class="tombol-kembali">
                        <i class="bi bi-arrow-left"></i>
                        Kembali
                    </a>
                </div>

                <?php if ($pesan !== "") : ?>
                    <div class="alert alert-danger">
                        <?= aman($pesan); ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" enctype="multipart/form-data">

                    <!-- INFORMASI LAGU -->
                    <div class="bagian-form-lagu">
                        <h3 class="judul-bagian-lagu">Informasi Lagu</h3>

                        <div class="kelompok-input-lagu">
                            <label for="title">Judul Lagu</label>
                            <input
                                type="text"
                                id="title"
                                name="title"
                                value="<?= aman($_POST['title'] ?? $lagu['title']); ?>"
                                placeholder="Masukkan judul lagu"
                                required
                            >
                        </div>

                        <div class="kelompok-input-lagu">
                            <label for="lyrics">Lirik Lagu</label>
                            <textarea
                                id="lyrics"
                                name="lyrics"
                                rows="8"
                                placeholder="Masukkan lirik lagu di sini..."
                            ><?= aman($_POST['lyrics'] ?? $lagu['lyrics'] ?? ''); ?></textarea>
                            <small>Kamu bisa memperbarui atau mengosongkan lirik lagu.</small>
                        </div>

                        <div class="kisi-input-lagu">

                            <div class="kelompok-input-lagu">
                                <label for="artist_id">Artis</label>
                                <select name="artist_id" id="artist_id" required>
                                    <option value="">Pilih Artis</option>

                                    <?php foreach ($dataArtis as $artisItem) : ?>
                                        <option
                                            value="<?= $artisItem['id']; ?>"
                                            <?= (($_POST['artist_id'] ?? $lagu['artist_id']) == $artisItem['id']) ? 'selected' : ''; ?>
                                        >
                                            <?= aman($artisItem['artist_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="kelompok-input-lagu">
                                <label for="album_id">Album</label>
                                <select name="album_id" id="album_id">
                                    <option value="">Tanpa Album</option>

                                    <?php foreach ($dataAlbum as $albumItem) : ?>
                                        <option
                                            value="<?= $albumItem['id']; ?>"
                                            <?= (($_POST['album_id'] ?? $lagu['album_id']) == $albumItem['id']) ? 'selected' : ''; ?>
                                        >
                                            <?= aman($albumItem['album_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="kelompok-input-lagu">
                                <label for="duration">Durasi</label>
                                <input
                                    type="text"
                                    id="duration"
                                    name="duration"
                                    value="<?= aman($_POST['duration'] ?? $lagu['duration']); ?>"
                                    placeholder="Contoh: 03:45"
                                    required
                                >
                            </div>

                        </div>
                    </div>

                    <!-- FILE LAGU -->
                    <div class="bagian-form-lagu">
                        <h3 class="judul-bagian-lagu">File Lagu</h3>

                        <div class="kelompok-input-lagu">
                            <label for="audio_file">Ganti File Audio</label>
                            <input
                                type="file"
                                id="audio_file"
                                name="audio_file"
                                accept=".mp3,.wav,.ogg"
                            >

                            <small>
                                File saat ini: <?= aman($audioLama); ?>
                                <br>
                                Kosongkan jika tidak ingin mengganti audio.
                            </small>
                        </div>

                        <div class="kelompok-input-lagu">
                            <label for="cover_image">Ganti Cover Lagu</label>
                            <input
                                type="file"
                                id="cover_image"
                                name="cover_image"
                                accept=".jpg,.jpeg,.png,.webp"
                            >

                            <small>
                                File saat ini: <?= aman($coverLama ?: 'Belum ada cover'); ?>
                                <br>
                                Kosongkan jika tidak ingin mengganti cover.
                            </small>
                        </div>
                    </div>

                    <!-- TOMBOL -->
                    <div class="aksi-form-lagu">
                        <a href="index.php" class="tombol-batal-lagu">Batal</a>

                        <button type="submit" class="tombol-simpan-lagu">
                            <i class="bi bi-save"></i>
                            Simpan Perubahan
                        </button>
                    </div>

                </form>
            </div>

        </div>
    </main>
</div>

<script src="../../assets/js/bootstrap.bundle.min.js"></script>
<script src="../../assets/js/admin.js"></script>

</body>
</html>
