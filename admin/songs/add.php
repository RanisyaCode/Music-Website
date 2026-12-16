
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

// Konversi durasi MM:SS menjadi detik
function konversiDurasiKeDetik($durasi) {
    $durasi = trim((string) $durasi);

    // Menyamakan variasi tanda titik dua
    $durasi = str_replace(['：', '﹕'], ':', $durasi);

    // Menghilangkan spasi di sekitar titik dua
    $durasi = preg_replace('/\s*:\s*/u', ':', $durasi);

    if (!preg_match('/^([0-9]{1,3}):([0-5][0-9])$/', $durasi, $hasil)) {
        return false;
    }

    $menit = (int) $hasil[1];
    $detik = (int) $hasil[2];

    $totalDetik = ($menit * 60) + $detik;

    return $totalDetik > 0 ? $totalDetik : false;
}

// Kategori musik
$daftarGenre = ['Pop', 'Rock', 'R&B', 'Jazz'];

// ==========================================
// AMBIL DATA ARTIS
// ==========================================
$stmtArtis = $conn->prepare("
    SELECT id, artist_name
    FROM artists
    ORDER BY artist_name ASC
");
$stmtArtis->execute();
$dataArtis = $stmtArtis->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// AMBIL DATA ALBUM
// ==========================================
$stmtAlbum = $conn->prepare("
    SELECT id, album_name
    FROM albums
    ORDER BY album_name ASC
");
$stmtAlbum->execute();
$dataAlbum = $stmtAlbum->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// VARIABEL FORM
// ==========================================
$pesan = '';
$judul = '';
$lirik = '';
$artis = '';
$album = '';
$genre = '';
$durasiInput = '';

// Folder penyimpanan
$folderAudio = "../../assets/music/";
$folderCover = "../../assets/images/";

// ==========================================
// PROSES TAMBAH LAGU
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $judul = trim($_POST['title'] ?? '');
    $lirik = trim($_POST['lyrics'] ?? '');
    $artis = $_POST['artist_id'] ?? '';
    $album = !empty($_POST['album_id']) ? (int) $_POST['album_id'] : null;
    $genre = trim($_POST['genre'] ?? '');

    $durasiInput = trim($_POST['duration'] ?? '');
    $durasi = konversiDurasiKeDetik($durasiInput);

    $audio = $_FILES['audio_file'] ?? null;
    $cover = $_FILES['cover_image'] ?? null;

    $namaAudio = '';
    $namaCover = '';

    // ======================================
    // VALIDASI INFORMASI LAGU
    // ======================================
    if ($judul === '') {

        $pesan = "Judul lagu wajib diisi.";

    } elseif ($artis === '') {

        $pesan = "Silakan pilih artis.";

    } elseif (!in_array($genre, $daftarGenre, true)) {

        $pesan = "Silakan pilih kategori musik.";

    } elseif ($durasi === false) {

        $pesan = "Format durasi tidak valid. Gunakan MM:SS, contoh 03:30.";

    } elseif (!$audio || $audio['error'] !== UPLOAD_ERR_OK) {

        $pesan = "File audio wajib diunggah.";
    }

    // ======================================
    // VALIDASI AUDIO
    // ======================================
    if ($pesan === '') {

        $ekstensiAudio = strtolower(
            pathinfo($audio['name'], PATHINFO_EXTENSION)
        );

        $ekstensiDiizinkan = ['mp3', 'wav', 'ogg', 'm4a'];

        if (!in_array($ekstensiAudio, $ekstensiDiizinkan, true)) {

            $pesan = "Format audio harus MP3, WAV, OGG, atau M4A.";

        } elseif ($audio['size'] > 50 * 1024 * 1024) {

            $pesan = "Ukuran audio maksimal 50 MB.";

        } else {

            $namaAudio = bin2hex(random_bytes(16)) . '.' . $ekstensiAudio;
        }
    }

    // ======================================
    // VALIDASI COVER
    // ======================================
    if (
        $pesan === '' &&
        $cover &&
        $cover['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $ekstensiCover = strtolower(
            pathinfo($cover['name'], PATHINFO_EXTENSION)
        );

        $ekstensiCoverDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

        if ($cover['error'] !== UPLOAD_ERR_OK) {

            $pesan = "Gagal mengunggah cover.";

        } elseif (!in_array($ekstensiCover, $ekstensiCoverDiizinkan, true)) {

            $pesan = "Format cover harus JPG, JPEG, PNG, atau WEBP.";

        } elseif ($cover['size'] > 5 * 1024 * 1024) {

            $pesan = "Ukuran cover maksimal 5 MB.";

        } elseif (getimagesize($cover['tmp_name']) === false) {

            $pesan = "File cover bukan gambar yang valid.";

        } else {

            $namaCover = bin2hex(random_bytes(16)) . '.' . $ekstensiCover;
        }
    }

    // ======================================
    // UPLOAD DAN SIMPAN DATABASE
    // ======================================
    if ($pesan === '') {

        try {

            if (!is_dir($folderAudio)) {
                mkdir($folderAudio, 0755, true);
            }

            if (!is_dir($folderCover)) {
                mkdir($folderCover, 0755, true);
            }

            // Upload audio
            if (!move_uploaded_file(
                $audio['tmp_name'],
                $folderAudio . $namaAudio
            )) {
                throw new Exception("Gagal menyimpan file audio.");
            }

            // Upload cover jika ada
            if ($namaCover !== '') {

                if (!move_uploaded_file(
                    $cover['tmp_name'],
                    $folderCover . $namaCover
                )) {
                    throw new Exception("Gagal menyimpan cover lagu.");
                }
            }

            // Simpan ke database
            $query = "
                INSERT INTO songs
                (
                    artist_id,
                    album_id,
                    genre,
                    title,
                    lyrics,
                    duration,
                    audio_file,
                    cover_image
                )
                VALUES
                (
                    :artist_id,
                    :album_id,
                    :genre,
                    :title,
                    :lyrics,
                    :duration,
                    :audio_file,
                    :cover_image
                )
            ";

            $stmt = $conn->prepare($query);

            $stmt->execute([
                ':artist_id' => (int) $artis,
                ':album_id' => $album,
                ':genre' => $genre,
                ':title' => $judul,
                ':lyrics' => $lirik !== '' ? $lirik : null,
                ':duration' => $durasi,
                ':audio_file' => $namaAudio,
                ':cover_image' => $namaCover !== '' ? $namaCover : null
            ]);

            header("Location: index.php?status=berhasil_tambah");
            exit;

        } catch (Throwable $e) {

            $pesan = "Gagal menyimpan lagu: " . $e->getMessage();

            // Hapus file jika proses gagal
            if ($namaAudio !== '' && is_file($folderAudio . $namaAudio)) {
                unlink($folderAudio . $namaAudio);
            }

            if ($namaCover !== '' && is_file($folderCover . $namaCover)) {
                unlink($folderCover . $namaCover);
            }
        }
    }
}

$fileCssTambahan = 'assets/css/kelola-lagu.css';
include "../../includes/header.php";
?>

<div class="admin-wrapper">

    <?php include "../../includes/sidebar_admin.php"; ?>

    <main class="main-content">

        <?php include "../../includes/navbar.php"; ?>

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

                <?php if ($pesan !== ''): ?>
                    <div class="alert alert-danger">
                        <?= aman($pesan) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">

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
                                value="<?= aman($judul) ?>"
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
                            ><?= aman($lirik) ?></textarea>
                            <small>Bagian lirik boleh dikosongkan.</small>
                        </div>

                        <div class="kisi-input-lagu">

                            <div class="kelompok-input-lagu">
                                <label for="artist_id">Artis</label>

                                <select name="artist_id" id="artist_id" required>
                                    <option value="">Pilih Artis</option>

                                    <?php foreach ($dataArtis as $artisItem): ?>
                                        <option
                                            value="<?= (int) $artisItem['id'] ?>"
                                            <?= ((string) $artis === (string) $artisItem['id']) ? 'selected' : '' ?>
                                        >
                                            <?= aman($artisItem['artist_name']) ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>
                            </div>

                            <div class="kelompok-input-lagu">
                                <label for="album_id">Album</label>

                                <select name="album_id" id="album_id">
                                    <option value="">Tanpa Album</option>

                                    <?php foreach ($dataAlbum as $albumItem): ?>
                                        <option
                                            value="<?= (int) $albumItem['id'] ?>"
                                            <?= ((string) $album === (string) $albumItem['id']) ? 'selected' : '' ?>
                                        >
                                            <?= aman($albumItem['album_name']) ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>
                            </div>

                            <div class="kelompok-input-lagu">
                                <label for="genre">Kategori Musik</label>

                                <select name="genre" id="genre" required>
                                    <option value="">Pilih Kategori</option>

                                    <?php foreach ($daftarGenre as $genreItem): ?>
                                        <option
                                            value="<?= aman($genreItem) ?>"
                                            <?= $genre === $genreItem ? 'selected' : '' ?>
                                        >
                                            <?= aman($genreItem) ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>

                                <small>Pilih kategori sesuai suasana lagu.</small>
                            </div>

                            <div class="kelompok-input-lagu">
                                <label for="duration">Durasi Lagu (MM:SS)</label>

                                <input
                                    type="text"
                                    id="duration"
                                    name="duration"
                                    placeholder="Contoh: 03:30"
                                    value="<?= aman($durasiInput) ?>"
                                    maxlength="10"
                                    autocomplete="off"
                                    required
                                >

                                <small>
                                    Contoh: 03:30 berarti 3 menit 30 detik.
                                </small>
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
                                accept=".mp3,.wav,.ogg,.m4a"
                                required
                            >

                            <small>
                                Format MP3, WAV, OGG, atau M4A.
                                Maksimal 50 MB.
                            </small>
                        </div>

                        <div class="kelompok-input-lagu">
                            <label for="cover_image">Cover Lagu</label>

                            <input
                                type="file"
                                id="cover_image"
                                name="cover_image"
                                accept=".jpg,.jpeg,.png,.webp"
                            >

                            <small>
                                Format JPG, JPEG, PNG, atau WEBP.
                                Maksimal 5 MB. Cover boleh dikosongkan.
                            </small>
                        </div>

                    </div>

                    <!-- TOMBOL -->
                    <div class="aksi-form-lagu">

                        <a href="index.php" class="tombol-batal-lagu">
                            Batal
                        </a>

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
