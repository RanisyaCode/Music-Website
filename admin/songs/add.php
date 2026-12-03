<?php
session_start();

require_once "../../config/database.php";

// Cek hak akses admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// Fungsi untuk mengamankan teks
function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Mengubah format MM:SS menjadi detik
function konversiDurasiKeDetik($durasi) {
    if (!preg_match('/^(\d{1,3}):([0-5]\d)$/', $durasi, $hasil)) {
        return false;
    }

    $menit = (int) $hasil[1];
    $detik = (int) $hasil[2];

    $totalDetik = ($menit * 60) + $detik;

    return $totalDetik > 0 ? $totalDetik : false;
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
$jenisPesan = "";

// Proses tambah lagu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['title'] ?? '');
    $lirik = trim($_POST['lyrics'] ?? '');
    $artis = $_POST['artist_id'] ?? '';
    $album = !empty($_POST['album_id']) ? $_POST['album_id'] : null;

    $durasiInput = trim($_POST['duration'] ?? '');
    $durasi = konversiDurasiKeDetik($durasiInput);

    $audio = $_FILES['audio_file'] ?? null;
    $cover = $_FILES['cover_image'] ?? null;

    $folderAudio = "../../assets/music/";
    $folderCover = "../../assets/images/";

    $namaAudio = "";
    $namaCover = "";

    if ($judul === '' || $artis === '' || $durasiInput === '') {
        $pesan = "Judul, artis, dan durasi wajib diisi.";
        $jenisPesan = "error";
    } elseif ($durasi === false) {
        $pesan = "Format durasi harus MM:SS, contoh 03:30.";
        $jenisPesan = "error";
    } elseif (!$audio || $audio['error'] !== UPLOAD_ERR_OK) {
        $pesan = "File audio wajib diunggah.";
        $jenisPesan = "error";
    } else {
        $ekstensiAudio = strtolower(pathinfo($audio['name'], PATHINFO_EXTENSION));
        $ekstensiDiizinkan = ['mp3', 'wav', 'ogg'];

        if (!in_array($ekstensiAudio, $ekstensiDiizinkan, true)) {
            $pesan = "Format audio harus MP3, WAV, atau OGG.";
            $jenisPesan = "error";
        } else {
            $namaAudio = uniqid('lagu_', true) . '.' . $ekstensiAudio;

            if (!is_dir($folderAudio)) {
                mkdir($folderAudio, 0777, true);
            }

            if (!move_uploaded_file($audio['tmp_name'], $folderAudio . $namaAudio)) {
                $pesan = "Gagal mengunggah file audio.";
                $jenisPesan = "error";
            }
        }

        if ($pesan === "") {
            if ($cover && $cover['error'] === UPLOAD_ERR_OK) {
                $ekstensiCover = strtolower(pathinfo($cover['name'], PATHINFO_EXTENSION));
                $coverDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($ekstensiCover, $coverDiizinkan, true)) {
                    $pesan = "Format cover harus JPG, JPEG, PNG, atau WEBP.";
                    $jenisPesan = "error";
                } else {
                    $namaCover = uniqid('cover_', true) . '.' . $ekstensiCover;

                    if (!is_dir($folderCover)) {
                        mkdir($folderCover, 0777, true);
                    }

                    if (!move_uploaded_file($cover['tmp_name'], $folderCover . $namaCover)) {
                        $pesan = "Gagal mengunggah cover lagu.";
                        $jenisPesan = "error";
                    }
                }
            }
        }

        if ($pesan === "") {
            try {
                $query = "INSERT INTO songs
                    (artist_id, album_id, title, lyrics, duration, audio_file, cover_image)
                    VALUES
                    (:artist_id, :album_id, :title, :lyrics, :duration, :audio_file, :cover_image)";

                $stmt = $conn->prepare($query);
                $stmt->execute([
                    ':artist_id' => $artis,
                    ':album_id' => $album,
                    ':title' => $judul,
                    ':lyrics' => $lirik,
                    ':duration' => $durasi,
                    ':audio_file' => $namaAudio,
                    ':cover_image' => $namaCover ?: null
                ]);

                header("Location: index.php?status=berhasil_tambah");
                exit;
            } catch (PDOException $e) {
                $pesan = "Gagal menyimpan data lagu.";
                $jenisPesan = "error";

                if ($namaAudio && file_exists($folderAudio . $namaAudio)) {
                    unlink($folderAudio . $namaAudio);
                }

                if ($namaCover && file_exists($folderCover . $namaCover)) {
                    unlink($folderCover . $namaCover);
                }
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
    <title>Tambah Lagu - SONORA</title>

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
                        <h2>Tambah Lagu</h2>
                        <p>Tambahkan lagu baru ke dalam koleksi SONORA.</p>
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
                                placeholder="Masukkan judul lagu"
                                value="<?= aman($_POST['title'] ?? '') ?>"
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
                            ><?= aman($_POST['lyrics'] ?? '') ?></textarea>

                            <small>Bagian lirik boleh dikosongkan.</small>
                        </div>

                        <div class="kisi-input-lagu">

                            <div class="kelompok-input-lagu">
                                <label for="artist_id">Artis</label>
                                <select name="artist_id" id="artist_id" required>
                                    <option value="">Pilih Artis</option>

                                    <?php foreach ($dataArtis as $artisItem) : ?>
                                        <option
                                            value="<?= $artisItem['id']; ?>"
                                            <?= (($_POST['artist_id'] ?? '') == $artisItem['id']) ? 'selected' : ''; ?>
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
                                            <?= (($_POST['album_id'] ?? '') == $albumItem['id']) ? 'selected' : ''; ?>
                                        >
                                            <?= aman($albumItem['album_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="kelompok-input-lagu">
                                <label for="duration">Durasi Lagu (MM:SS)</label>

                                <input
                                    type="text"
                                    id="duration"
                                    name="duration"
                                    placeholder="Contoh: 03:30"
                                    pattern="[0-9]{1,3}:[0-5][0-9]"
                                    title="Gunakan format menit:detik, contoh 03:30"
                                    value="<?= aman($_POST['duration'] ?? '') ?>"
                                    maxlength="6"
                                    required
                                >

                                <small>Masukkan durasi dengan format menit:detik, contoh 03:30.</small>
                            </div>

                        </div>
                    </div>

                    <!-- FILE LAGU -->
                    <div class="bagian-form-lagu">
                        <h3 class="judul-bagian-lagu">File Lagu</h3>

                        <div class="kelompok-input-lagu">
                            <label for="audio_file">File Audio</label>
                            <input
                                type="file"
                                id="audio_file"
                                name="audio_file"
                                accept=".mp3,.wav,.ogg"
                                required
                            >
                            <small>Format yang diperbolehkan: MP3, WAV, dan OGG.</small>
                        </div>

                        <div class="kelompok-input-lagu">
                            <label for="cover_image">Cover Lagu</label>
                            <input
                                type="file"
                                id="cover_image"
                                name="cover_image"
                                accept=".jpg,.jpeg,.png,.webp"
                            >
                            <small>Format JPG, JPEG, PNG, atau WEBP. Cover boleh dikosongkan.</small>
                        </div>
                    </div>

                    <!-- TOMBOL -->
                    <div class="aksi-form-lagu">
                        <a href="index.php" class="tombol-batal-lagu">Batal</a>

                        <button type="submit" class="tombol-simpan-lagu">
                            <i class="bi bi-plus-lg"></i>
                            Simpan Lagu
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