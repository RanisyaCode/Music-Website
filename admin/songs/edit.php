
<?php
session_start();
require_once "../../config/database.php";

// ==========================================
// CEK HAK AKSES ADMIN
// ==========================================
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

// ==========================================
// FUNGSI
// ==========================================
function aman($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Konversi MM:SS menjadi detik
function konversiDurasiKeDetik($durasi) {
    $durasi = trim((string) $durasi);

    $durasi = str_replace(['：', '﹕'], ':', $durasi);
    $durasi = preg_replace('/\s*:\s*/u', ':', $durasi);

    if (!preg_match('/^([0-9]{1,3}):([0-5][0-9])$/', $durasi, $hasil)) {
        return false;
    }

    $menit = (int) $hasil[1];
    $detik = (int) $hasil[2];

    $totalDetik = ($menit * 60) + $detik;

    return $totalDetik > 0 ? $totalDetik : false;
}

// Konversi detik menjadi MM:SS
function formatDurasi($durasi) {
    $durasi = trim((string) $durasi);

    if (strpos($durasi, ':') !== false) {
        $bagian = explode(':', $durasi);

        if (count($bagian) === 2) {
            return sprintf(
                '%02d:%02d',
                (int) $bagian[0],
                (int) $bagian[1]
            );
        }

        return '00:00';
    }

    $totalDetik = max(0, (int) $durasi);

    return sprintf(
        '%02d:%02d',
        floor($totalDetik / 60),
        $totalDetik % 60
    );
}

$daftarGenre = ['Pop', 'Rock', 'R&B', 'Jazz'];

// ==========================================
// AMBIL ID LAGU
// ==========================================
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// ==========================================
// AMBIL DATA LAGU
// ==========================================
$stmt = $conn->prepare("SELECT * FROM songs WHERE id = ?");
$stmt->execute([$id]);

$lagu = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lagu) {
    header("Location: index.php");
    exit;
}

// File lama
$audioLama = $lagu['audio_file'] ?? '';
$coverLama = $lagu['cover_image'] ?? '';

// ==========================================
// CEK KOLOM LIRIK
// ==========================================
$cekKolomLirik = $conn->query(
    "SHOW COLUMNS FROM songs LIKE 'lyrics'"
)->fetch(PDO::FETCH_ASSOC);

$adaKolomLirik = !empty($cekKolomLirik);

// ==========================================
// AMBIL ARTIS DAN ALBUM
// ==========================================
$daftarArtis = $conn->query("
    SELECT id, artist_name
    FROM artists
    ORDER BY artist_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$daftarAlbum = $conn->query("
    SELECT id, album_name
    FROM albums
    ORDER BY album_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// NILAI AWAL FORM
// ==========================================
$judul = $lagu['title'] ?? '';
$artistId = $lagu['artist_id'] ?? '';
$albumId = $lagu['album_id'] ?? '';
$genre = $lagu['genre'] ?? '';
$durasiForm = formatDurasi($lagu['duration'] ?? 0);
$lirik = $lagu['lyrics'] ?? '';

$pesanError = '';

$folderAudio = "../../assets/music/";
$folderCover = "../../assets/images/";

// ==========================================
// PROSES UPDATE
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $judul = trim($_POST['title'] ?? '');

    $artistId = !empty($_POST['artist_id'])
        ? (int) $_POST['artist_id']
        : null;

    $albumId = !empty($_POST['album_id'])
        ? (int) $_POST['album_id']
        : null;

    $genre = trim($_POST['genre'] ?? '');

    $durasiForm = trim($_POST['duration'] ?? '');
    $durasi = konversiDurasiKeDetik($durasiForm);

    $lirik = trim($_POST['lyrics'] ?? '');

    $namaAudio = $audioLama;
    $namaCover = $coverLama;

    $audioBaru = null;
    $coverBaru = null;

    // ======================================
    // VALIDASI INFORMASI
    // ======================================
    if ($judul === '') {

        $pesanError = 'Judul lagu wajib diisi.';

    } elseif (!in_array($genre, $daftarGenre, true)) {

        $pesanError = 'Silakan pilih kategori musik yang valid.';

    } elseif ($durasi === false) {

        $pesanError = 'Format durasi tidak valid. Gunakan MM:SS, contoh 03:30.';
    }

    // ======================================
    // VALIDASI AUDIO BARU
    // ======================================
    if (
        $pesanError === '' &&
        isset($_FILES['audio_file']) &&
        $_FILES['audio_file']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $fileAudio = $_FILES['audio_file'];

        $ekstensiAudio = strtolower(
            pathinfo($fileAudio['name'], PATHINFO_EXTENSION)
        );

        $ekstensiDiizinkan = ['mp3', 'wav', 'ogg', 'm4a'];

        if ($fileAudio['error'] !== UPLOAD_ERR_OK) {

            $pesanError = 'Gagal mengunggah file audio.';

        } elseif (!in_array($ekstensiAudio, $ekstensiDiizinkan, true)) {

            $pesanError = 'Format audio harus MP3, WAV, OGG, atau M4A.';

        } elseif ($fileAudio['size'] > 50 * 1024 * 1024) {

            $pesanError = 'Ukuran audio maksimal 50 MB.';

        } else {

            $audioBaru = bin2hex(random_bytes(16)) . '.' . $ekstensiAudio;
        }
    }

    // ======================================
    // VALIDASI COVER BARU
    // ======================================
    if (
        $pesanError === '' &&
        isset($_FILES['cover_image']) &&
        $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $fileCover = $_FILES['cover_image'];

        $ekstensiCover = strtolower(
            pathinfo($fileCover['name'], PATHINFO_EXTENSION)
        );

        $ekstensiDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

        if ($fileCover['error'] !== UPLOAD_ERR_OK) {

            $pesanError = 'Gagal mengunggah cover.';

        } elseif (!in_array($ekstensiCover, $ekstensiDiizinkan, true)) {

            $pesanError = 'Format cover harus JPG, JPEG, PNG, atau WEBP.';

        } elseif ($fileCover['size'] > 5 * 1024 * 1024) {

            $pesanError = 'Ukuran cover maksimal 5 MB.';

        } elseif (getimagesize($fileCover['tmp_name']) === false) {

            $pesanError = 'File cover bukan gambar yang valid.';

        } else {

            $coverBaru = bin2hex(random_bytes(16)) . '.' . $ekstensiCover;
        }
    }

    // ======================================
    // PROSES UPLOAD DAN UPDATE
    // ======================================
    if ($pesanError === '') {

        try {

            if (!is_dir($folderAudio)) {
                mkdir($folderAudio, 0755, true);
            }

            if (!is_dir($folderCover)) {
                mkdir($folderCover, 0755, true);
            }

            // Upload audio baru
            if ($audioBaru !== null) {

                if (!move_uploaded_file(
                    $_FILES['audio_file']['tmp_name'],
                    $folderAudio . $audioBaru
                )) {
                    throw new Exception("File audio gagal disimpan.");
                }

                $namaAudio = $audioBaru;
            }

            // Upload cover baru
            if ($coverBaru !== null) {

                if (!move_uploaded_file(
                    $_FILES['cover_image']['tmp_name'],
                    $folderCover . $coverBaru
                )) {
                    throw new Exception("File cover gagal disimpan.");
                }

                $namaCover = $coverBaru;
            }

            // ==================================
            // UPDATE DATABASE
            // ==================================
            $query = "
                UPDATE songs SET
                    artist_id = :artist_id,
                    album_id = :album_id,
                    genre = :genre,
                    title = :title,
                    duration = :duration,
                    audio_file = :audio_file,
                    cover_image = :cover_image
            ";

            if ($adaKolomLirik) {
                $query .= ", lyrics = :lyrics";
            }

            $query .= " WHERE id = :id";

            $stmt = $conn->prepare($query);

            $data = [
                ':artist_id' => $artistId,
                ':album_id' => $albumId,
                ':genre' => $genre,
                ':title' => $judul,
                ':duration' => $durasi,
                ':audio_file' => $namaAudio,
                ':cover_image' => $namaCover,
                ':id' => $id
            ];

            if ($adaKolomLirik) {
                $data[':lyrics'] = $lirik !== '' ? $lirik : null;
            }

            $stmt->execute($data);

            // ==================================
            // HAPUS FILE LAMA SETELAH BERHASIL
            // ==================================
            if (
                $audioBaru !== null &&
                $audioLama !== '' &&
                basename($audioLama) !== $audioBaru
            ) {

                $fileAudioLama = $folderAudio . basename($audioLama);

                if (is_file($fileAudioLama)) {
                    unlink($fileAudioLama);
                }
            }

            if (
                $coverBaru !== null &&
                $coverLama !== '' &&
                basename($coverLama) !== $coverBaru
            ) {

                $fileCoverLama = $folderCover . basename($coverLama);

                if (is_file($fileCoverLama)) {
                    unlink($fileCoverLama);
                }
            }

            header("Location: index.php?status=berhasil_edit");
            exit;

        } catch (Throwable $e) {

            $pesanError = "Gagal memperbarui lagu: " . $e->getMessage();

            // Hapus file baru jika update gagal
            if (
                $audioBaru !== null &&
                is_file($folderAudio . $audioBaru)
            ) {
                unlink($folderAudio . $audioBaru);
            }

            if (
                $coverBaru !== null &&
                is_file($folderCover . $coverBaru)
            ) {
                unlink($folderCover . $coverBaru);
            }
        }
    }
}

// Nilai pilihan form
$pilihanArtis = $_POST['artist_id'] ?? $lagu['artist_id'];
$pilihanAlbum = $_POST['album_id'] ?? $lagu['album_id'];
$pilihanGenre = $_POST['genre'] ?? ($lagu['genre'] ?? '');

$fileCssTambahan = 'assets/css/kelola-lagu.css';
include "../../includes/header.php";
?>

<body>

<div class="admin-wrapper">

    <?php include "../../includes/sidebar_admin.php"; ?>

    <main class="main-content">

        <?php include "../../includes/navbar.php"; ?>

        <section class="dashboard-content">

            <div class="welcome-section">
                <div>
                    <p class="welcome-date">MANAJEMEN MUSIK</p>
                    <h1>Edit Lagu</h1>
                    <p>Perbarui informasi lagu yang tersimpan di SONORA.</p>
                </div>
            </div>

            <?php if ($pesanError !== ''): ?>
                <div class="pesan-error-lagu">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <?= aman($pesanError) ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="form-lagu-card">

                <!-- HEADING -->
                <div class="form-lagu-heading">
                    <div>
                        <h2>Edit Informasi Lagu</h2>
                        <p>Ubah informasi lagu sesuai kebutuhan.</p>
                    </div>

                    <a href="index.php" class="tombol-kembali-lagu">
                        <i class="bi bi-arrow-left"></i>
                        Kembali
                    </a>
                </div>

                <!-- INFORMASI LAGU -->
                <div class="bagian-form-lagu">

                    <div class="judul-bagian-lagu">
                        <div class="ikon-bagian-lagu">
                            <i class="bi bi-music-note-beamed"></i>
                        </div>

                        <div>
                            <h3>Informasi Lagu</h3>
                            <p>Atur judul, artis, album, kategori, dan durasi lagu.</p>
                        </div>
                    </div>

                    <div class="kelompok-input-lagu">
                        <label for="title">Judul Lagu <span>*</span></label>

                        <input
                            type="text"
                            id="title"
                            name="title"
                            maxlength="150"
                            value="<?= aman($judul) ?>"
                            placeholder="Masukkan judul lagu"
                            required
                        >
                    </div>

                    <div class="kisi-input-lagu">

                        <div class="kelompok-input-lagu">
                            <label for="artist_id">Artis</label>

                            <select id="artist_id" name="artist_id">
                                <option value="">Pilih Artis</option>

                                <?php foreach ($daftarArtis as $artis): ?>
                                    <option
                                        value="<?= (int) $artis['id'] ?>"
                                        <?= ((string) $pilihanArtis === (string) $artis['id']) ? 'selected' : '' ?>
                                    >
                                        <?= aman($artis['artist_name']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="kelompok-input-lagu">
                            <label for="album_id">Album</label>

                            <select id="album_id" name="album_id">
                                <option value="">Tanpa Album</option>

                                <?php foreach ($daftarAlbum as $album): ?>
                                    <option
                                        value="<?= (int) $album['id'] ?>"
                                        <?= ((string) $pilihanAlbum === (string) $album['id']) ? 'selected' : '' ?>
                                    >
                                        <?= aman($album['album_name']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="kelompok-input-lagu">
                            <label for="genre">Kategori Musik</label>

                            <select id="genre" name="genre" required>
                                <option value="">Pilih Kategori</option>

                                <?php foreach ($daftarGenre as $genreItem): ?>
                                    <option
                                        value="<?= aman($genreItem) ?>"
                                        <?= ((string) $pilihanGenre === $genreItem) ? 'selected' : '' ?>
                                    >
                                        <?= aman($genreItem) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>

                            <small>Pilih kategori sesuai suasana lagu.</small>
                        </div>

                    </div>

                    <div class="kelompok-input-lagu">
                        <label for="duration">Durasi Lagu (MM:SS)</label>

                        <input
                            type="text"
                            id="duration"
                            name="duration"
                            maxlength="10"
                            value="<?= aman($durasiForm) ?>"
                            placeholder="Contoh: 03:30"
                            autocomplete="off"
                            required
                        >

                        <small>
                            Contoh: 03:30 berarti 3 menit 30 detik.
                        </small>
                    </div>

                    <?php if ($adaKolomLirik): ?>
                        <div class="kelompok-input-lagu">
                            <label for="lyrics">Lirik Lagu</label>

                            <textarea
                                id="lyrics"
                                name="lyrics"
                                rows="8"
                                placeholder="Masukkan lirik lagu di sini..."
                            ><?= aman($lirik) ?></textarea>

                            <small>
                                Bagian lirik boleh dikosongkan.
                                Untuk lirik real-time, gunakan format timestamp LRC.
                            </small>
                        </div>
                    <?php endif; ?>

                </div>

                <!-- FILE LAGU DAN COVER -->
                <div class="bagian-form-lagu">

                    <div class="judul-bagian-lagu">
                        <div class="ikon-bagian-lagu">
                            <i class="bi bi-file-earmark-music"></i>
                        </div>

                        <div>
                            <h3>File Lagu dan Cover</h3>
                            <p>Ganti file jika ingin memperbarui audio atau cover.</p>
                        </div>
                    </div>

                    <!-- AUDIO -->
                    <div class="kelompok-input-lagu">
                        <label>Audio Saat Ini</label>

                        <div class="file-saat-ini">
                            <i class="bi bi-file-earmark-music"></i>

                            <?= $audioLama !== ''
                                ? aman(basename($audioLama))
                                : 'Belum ada file audio.' ?>
                        </div>

                        <label for="audio_file">Ganti File Audio</label>

                        <input
                            type="file"
                            id="audio_file"
                            name="audio_file"
                            accept=".mp3,.wav,.ogg,.m4a,audio/*"
                        >

                        <small>
                            Opsional. Format MP3, WAV, OGG, M4A.
                            Maksimal 50 MB.
                        </small>
                    </div>

                    <!-- COVER -->
                    <div class="kelompok-input-lagu">
                        <label>Cover Saat Ini</label>

                        <?php if ($coverLama !== ''): ?>
                            <img
                                src="../../assets/images/<?= aman(basename($coverLama)) ?>"
                                alt="Cover lagu saat ini"
                                class="pratinjau-cover-lagu"
                            >
                        <?php else: ?>
                            <div class="file-saat-ini">
                                <i class="bi bi-image"></i>
                                Belum ada cover.
                            </div>
                        <?php endif; ?>

                        <label for="cover_image">Ganti Cover Lagu</label>

                        <input
                            type="file"
                            id="cover_image"
                            name="cover_image"
                            accept=".jpg,.jpeg,.png,.webp,image/*"
                        >

                        <small>
                            Opsional. Format JPG, JPEG, PNG, WEBP.
                            Maksimal 5 MB.
                        </small>
                    </div>

                </div>

                <!-- TOMBOL -->
                <div class="aksi-form-lagu">

                    <a href="index.php" class="tombol-batal-lagu">
                        Batal
                    </a>

                    <button type="submit" class="tombol-simpan-lagu">
                        <i class="bi bi-check-lg"></i>
                        Simpan Perubahan
                    </button>

                </div>

            </form>

            <div class="dashboard-footer">
                <p>© <?= date('Y') ?> SONORA. All rights reserved.</p>
            </div>

        </section>

    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/admin.js"></script>
<script src="../../assets/js/kelola-lagu.js"></script>

</body>
</html>
