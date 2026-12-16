<?php
require_once __DIR__ . '/../auth-artis.php';

$menuAktif = 'lagu';
$judulHalaman = 'Edit Lagu';
$jenisHalaman = 'artist';

$pesanError = [];

$daftarGenre = ['Pop', 'Rock', 'R&B', 'Jazz'];

function amanEdit($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

/* TOKEN KEAMANAN */
if (empty($_SESSION['token_edit_lagu'])) {
    $_SESSION['token_edit_lagu'] = bin2hex(random_bytes(32));
}

/* ID LAGU */
$idLagu = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idLagu = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$idLagu || $idLagu < 1) {
    header("Location: index.php");
    exit;
}

/* AMBIL LAGU MILIK ARTIS */
$stmt = $conn->prepare("
    SELECT *
    FROM songs
    WHERE id = ?
      AND artist_id = ?
    LIMIT 1
");
$stmt->execute([$idLagu, $idArtis]);
$lagu = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lagu) {
    header("Location: index.php");
    exit;
}

/* ALBUM MILIK ARTIS */
$stmt = $conn->prepare("
    SELECT id, album_name
    FROM albums
    WHERE artist_id = ?
    ORDER BY album_name ASC
");
$stmt->execute([$idArtis]);
$daftarAlbum = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* NILAI AWAL FORM */
$judul = $lagu['title'];
$genre = $lagu['genre'] ?? '';
$lirik = $lagu['lyrics'] ?? '';
$durasi = (int) $lagu['duration'];
$albumId = (int) ($lagu['album_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $judul = trim($_POST['title'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $lirik = trim($_POST['lyrics'] ?? '');
    $durasiInput = trim($_POST['duration'] ?? '');
    $albumId = (int) ($_POST['album_id'] ?? 0);

    $namaAudio = $lagu['audio_file'];
    $namaCover = $lagu['cover_image'];

    $audioBaru = null;
    $coverBaru = null;

    /* TOKEN */
    $tokenForm = $_POST['token_edit_lagu'] ?? '';

    if (
        !is_string($tokenForm) ||
        !hash_equals($_SESSION['token_edit_lagu'], $tokenForm)
    ) {
        $pesanError[] = "Permintaan tidak valid. Silakan muat ulang halaman.";
    }

    /* JUDUL */
    if ($judul === '') {
        $pesanError[] = "Judul lagu wajib diisi.";
    } elseif (mb_strlen($judul) > 150) {
        $pesanError[] = "Judul lagu maksimal 150 karakter.";
    }

    /* GENRE */
    if (!in_array($genre, $daftarGenre, true)) {
        $pesanError[] = "Silakan pilih genre lagu yang tersedia.";
    }

    /* DURASI */
    if (
        $durasiInput === '' ||
        !ctype_digit($durasiInput) ||
        (int) $durasiInput < 1
    ) {
        $pesanError[] = "Durasi lagu harus lebih dari 0 detik.";
    } elseif ((int) $durasiInput > 86400) {
        $pesanError[] = "Durasi lagu tidak valid.";
    } else {
        $durasi = (int) $durasiInput;
    }

    /* ALBUM */
    if ($albumId > 0) {
        $cekAlbum = $conn->prepare("
            SELECT id
            FROM albums
            WHERE id = ?
              AND artist_id = ?
            LIMIT 1
        ");
        $cekAlbum->execute([$albumId, $idArtis]);

        if (!$cekAlbum->fetch(PDO::FETCH_ASSOC)) {
            $pesanError[] = "Album yang dipilih tidak valid.";
        }
    } else {
        $albumId = null;
    }

    /* AUDIO BARU */
    $adaAudioBaru = (
        isset($_FILES['audio_file']) &&
        $_FILES['audio_file']['error'] !== UPLOAD_ERR_NO_FILE
    );

    if ($adaAudioBaru) {

        if ($_FILES['audio_file']['error'] !== UPLOAD_ERR_OK) {
            $pesanError[] = "Audio gagal diunggah.";
        } elseif (!is_uploaded_file($_FILES['audio_file']['tmp_name'])) {
            $pesanError[] = "File audio tidak valid.";
        } elseif ($_FILES['audio_file']['size'] > 50 * 1024 * 1024) {
            $pesanError[] = "Ukuran audio maksimal 50 MB.";
        } else {
            $info = new finfo(FILEINFO_MIME_TYPE);
            $mime = $info->file($_FILES['audio_file']['tmp_name']);

            $format = [
                'audio/mpeg'      => 'mp3',
                'audio/mp3'       => 'mp3',
                'audio/x-mpeg'    => 'mp3',
                'audio/wav'       => 'wav',
                'audio/x-wav'     => 'wav',
                'audio/wave'      => 'wav',
                'audio/ogg'       => 'ogg',
                'application/ogg' => 'ogg',
                'audio/mp4'       => 'm4a',
                'audio/x-m4a'     => 'm4a'
            ];

            if (!isset($format[$mime])) {
                $pesanError[] = "Format audio harus MP3, WAV, OGG, atau M4A.";
            } else {
                $namaAudio = bin2hex(random_bytes(16)) . '.' . $format[$mime];
            }
        }
    }

    /* COVER BARU */
    $adaCoverBaru = (
        isset($_FILES['cover_image']) &&
        $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE
    );

    if ($adaCoverBaru) {

        if ($_FILES['cover_image']['error'] !== UPLOAD_ERR_OK) {
            $pesanError[] = "Cover gagal diunggah.";
        } elseif (!is_uploaded_file($_FILES['cover_image']['tmp_name'])) {
            $pesanError[] = "File cover tidak valid.";
        } elseif ($_FILES['cover_image']['size'] > 5 * 1024 * 1024) {
            $pesanError[] = "Ukuran cover maksimal 5 MB.";
        } else {
            $info = new finfo(FILEINFO_MIME_TYPE);
            $mime = $info->file($_FILES['cover_image']['tmp_name']);

            $format = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($format[$mime])) {
                $pesanError[] = "Cover harus berformat JPG, PNG, atau WEBP.";
            } else {
                $namaCover = bin2hex(random_bytes(16)) . '.' . $format[$mime];
            }
        }
    }

    /* SIMPAN PERUBAHAN */
    if (empty($pesanError)) {

        $folderAudio = __DIR__ . '/../../assets/music/';
        $folderCover = __DIR__ . '/../../assets/images/';

        try {

            if (!is_dir($folderAudio) || !is_dir($folderCover)) {
                throw new RuntimeException("Folder penyimpanan tidak ditemukan.");
            }

            /* SIMPAN AUDIO BARU */
            if ($adaAudioBaru) {
                $audioBaru = $folderAudio . $namaAudio;

                if (!move_uploaded_file(
                    $_FILES['audio_file']['tmp_name'],
                    $audioBaru
                )) {
                    throw new RuntimeException("Audio baru gagal disimpan.");
                }
            }

            /* SIMPAN COVER BARU */
            if ($adaCoverBaru) {
                $coverBaru = $folderCover . $namaCover;

                if (!move_uploaded_file(
                    $_FILES['cover_image']['tmp_name'],
                    $coverBaru
                )) {
                    throw new RuntimeException("Cover baru gagal disimpan.");
                }
            }

            /*
             * Setiap perubahan lagu akan mengembalikan
             * status menjadi menunggu pemeriksaan admin.
             */
            $stmt = $conn->prepare("
                UPDATE songs
                SET
                    album_id = ?,
                    title = ?,
                    genre = ?,
                    lyrics = ?,
                    duration = ?,
                    audio_file = ?,
                    cover_image = ?,
                    status = 'menunggu',
                    alasan_penolakan = NULL,
                    approved_at = NULL,
                    approved_by = NULL
                WHERE id = ?
                  AND artist_id = ?
            ");

            $stmt->execute([
                $albumId,
                $judul,
                $genre,
                $lirik !== '' ? $lirik : null,
                $durasi,
                $namaAudio,
                $namaCover,
                $idLagu,
                $idArtis
            ]);

            /* HAPUS AUDIO LAMA JIKA DIGANTI */
            if ($adaAudioBaru && !empty($lagu['audio_file'])) {
                $audioLama = $folderAudio . basename($lagu['audio_file']);

                if (is_file($audioLama)) {
                    unlink($audioLama);
                }
            }

            /* HAPUS COVER LAMA JIKA DIGANTI */
            if ($adaCoverBaru && !empty($lagu['cover_image'])) {
                $coverLama = $folderCover . basename($lagu['cover_image']);

                if (is_file($coverLama)) {
                    unlink($coverLama);
                }
            }

            $_SESSION['token_edit_lagu'] = bin2hex(random_bytes(32));

            header("Location: index.php?pesan=berhasil_edit");
            exit;

        } catch (Throwable $e) {

            /* HAPUS FILE BARU JIKA PROSES GAGAL */
            if ($audioBaru && is_file($audioBaru)) {
                unlink($audioBaru);
            }

            if ($coverBaru && is_file($coverBaru)) {
                unlink($coverBaru);
            }

            error_log("Gagal mengedit lagu: " . $e->getMessage());

            $pesanError[] = "Lagu gagal diperbarui. Silakan periksa kembali data dan file yang diunggah.";
        }
    }
}

/* HEADER */
include __DIR__ . '/../../includes/header.php';
?>

<div class="admin-wrapper">

    <?php include __DIR__ . '/../../includes/sidebar_artist.php'; ?>

    <main class="main-content">

        <?php include __DIR__ . '/../../includes/navbar.php'; ?>

        <section class="dashboard-content halaman-tambah-lagu">

            <div class="hero-tambah-lagu">
                <div class="hero-tambah-teks">
                    <div class="hero-tambah-label">
                        <i class="bi bi-pencil-square"></i>
                        PERBARUI KOLEKSI MUSIK
                    </div>

                    <h1>Edit Karya Musikmu.</h1>

                    <p>
                        Perbarui informasi lagu dan pastikan karya musikmu
                        sudah sesuai sebelum dikirim kembali untuk diperiksa admin.
                    </p>

                    <a href="index.php" class="hero-tambah-kembali">
                        <i class="bi bi-arrow-left"></i>
                        Kembali ke koleksi lagu
                    </a>
                </div>

                <div class="hero-tambah-ikon">
                    <div class="hero-ikon-lingkaran">
                        <i class="bi bi-music-note-beamed"></i>
                    </div>
                    <span class="hero-gelombang"></span>
                </div>
            </div>

            <div class="info-pemeriksaan-lagu">
                <i class="bi bi-info-circle-fill"></i>
                <div>
                    <strong>Status pemeriksaan akan diatur ulang</strong>
                    <p>
                        Setelah perubahan disimpan, lagu akan kembali berstatus
                        Menunggu. Admin perlu memeriksa ulang lagu tersebut.
                    </p>
                </div>
            </div>

            <?php if (!empty($pesanError)): ?>
                <div class="alert alert-danger alert-tambah-lagu">
                    <strong>Perubahan belum berhasil disimpan:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($pesanError as $error): ?>
                            <li><?= amanEdit($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="form-tambah-lagu">

                <input type="hidden" name="id" value="<?= (int) $idLagu ?>">

                <input
                    type="hidden"
                    name="token_edit_lagu"
                    value="<?= amanEdit($_SESSION['token_edit_lagu']) ?>"
                >

                <div class="form-tambah-layout">

                    <div class="form-tambah-kiri">

                        <div class="kartu-form-lagu">

                            <div class="judul-kartu-form">
                                <div class="ikon-judul-form">
                                    <i class="bi bi-music-note-list"></i>
                                </div>
                                <div>
                                    <h5>Informasi Lagu</h5>
                                    <p>Perbarui informasi dasar karya musikmu.</p>
                                </div>
                            </div>

                            <div class="form-group-artis">
                                <label for="judulLagu">
                                    Judul Lagu <span class="wajib-artis">*</span>
                                </label>

                                <input
                                    type="text"
                                    id="judulLagu"
                                    name="title"
                                    maxlength="150"
                                    value="<?= amanEdit($judul) ?>"
                                    placeholder="Masukkan judul lagu"
                                    required
                                >
                            </div>

                            <div class="form-group-artis">
                                <label for="genreLagu">
                                    Genre Lagu <span class="wajib-artis">*</span>
                                </label>

                                <select id="genreLagu" name="genre" required>
                                    <option value="">Pilih genre lagu</option>

                                    <?php foreach ($daftarGenre as $itemGenre): ?>
                                        <option
                                            value="<?= amanEdit($itemGenre) ?>"
                                            <?= $genre === $itemGenre ? 'selected' : '' ?>
                                        >
                                            <?= amanEdit($itemGenre) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <small>Pilih genre yang paling sesuai dengan lagumu.</small>
                            </div>

                            <div class="form-dua-kolom">

                                <div class="form-group-artis">
                                    <label for="albumLagu">Album</label>

                                    <select id="albumLagu" name="album_id">
                                        <option value="0">Single / Tanpa Album</option>

                                        <?php foreach ($daftarAlbum as $album): ?>
                                            <option
                                                value="<?= (int) $album['id'] ?>"
                                                <?= ((int) $albumId === (int) $album['id']) ? 'selected' : '' ?>
                                            >
                                                <?= amanEdit($album['album_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group-artis">
                                    <label for="durasiLagu">
                                        Durasi Lagu <span class="wajib-artis">*</span>
                                    </label>

                                    <div class="input-durasi-lagu">
                                        <input
                                            type="number"
                                            id="durasiLagu"
                                            name="duration"
                                            min="1"
                                            max="86400"
                                            value="<?= (int) $durasi ?>"
                                            required
                                        >
                                        <span>DETIK</span>
                                    </div>

                                    <small>Durasi dalam satuan detik.</small>
                                </div>

                            </div>

                            <div class="form-group-artis">
                                <label for="lirikLagu">Lirik Lagu</label>

                                <textarea
                                    id="lirikLagu"
                                    name="lyrics"
                                    rows="8"
                                    placeholder="Tuliskan lirik lagu di sini..."
                                ><?= amanEdit($lirik) ?></textarea>

                                <small>Bagian ini opsional.</small>
                            </div>

                        </div>

                        <div class="kartu-form-lagu">

                            <div class="judul-kartu-form">
                                <div class="ikon-judul-form ikon-audio-form">
                                    <i class="bi bi-file-earmark-music"></i>
                                </div>
                                <div>
                                    <h5>File Audio</h5>
                                    <p>Ganti audio jika kamu memiliki file terbaru.</p>
                                </div>
                            </div>

                            <div class="file-lama-lagu">
                                <i class="bi bi-file-earmark-music"></i>
                                <div>
                                    <strong>Audio saat ini</strong>
                                    <span><?= amanEdit($lagu['audio_file']) ?></span>
                                </div>
                            </div>

                            <div class="form-group-artis">
                                <label for="audioLagu">Ganti File Audio</label>

                                <input
                                    type="file"
                                    id="audioLagu"
                                    name="audio_file"
                                    accept=".mp3,.wav,.ogg,.m4a,audio/*"
                                >

                                <small>
                                    Kosongkan jika tidak ingin mengganti audio.
                                    MP3, WAV, OGG, atau M4A · Maksimal 50 MB.
                                </small>

                                <small id="infoAudioBaru"></small>
                            </div>

                        </div>

                    </div>

                    <div class="form-tambah-kanan">

                        <div class="kartu-form-lagu kartu-cover-lagu">

                            <div class="judul-kartu-form">
                                <div class="ikon-judul-form ikon-cover-form">
                                    <i class="bi bi-image"></i>
                                </div>
                                <div>
                                    <h5>Cover Lagu</h5>
                                    <p>Perbarui gambar cover jika diperlukan.</p>
                                </div>
                            </div>

                            <div class="preview-cover-lagu" id="previewCover">
                                <?php if (!empty($lagu['cover_image'])): ?>
                                    <img
                                        src="../../assets/images/<?= amanEdit(basename($lagu['cover_image'])) ?>"
                                        alt="Cover lagu saat ini"
                                    >
                                <?php else: ?>
                                    <i class="bi bi-image"></i>
                                <?php endif; ?>
                            </div>

                            <div class="form-group-artis">
                                <label for="coverLagu">Ganti Cover</label>

                                <input
                                    type="file"
                                    id="coverLagu"
                                    name="cover_image"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                >

                                <small>
                                    Kosongkan jika tidak ingin mengganti cover.
                                    JPG, PNG, WEBP · Maksimal 5 MB.
                                </small>

                                <small id="namaCoverBaru"></small>
                            </div>

                        </div>

                        <div class="kartu-tips-lagu">
                            <div class="ikon-tips-lagu">
                                <i class="bi bi-lightbulb"></i>
                            </div>

                            <h6>Perlu diperhatikan</h6>

                            <ul>
                                <li>Judul dan genre lagu wajib diisi.</li>
                                <li>Pilih salah satu genre yang tersedia.</li>
                                <li>Durasi harus lebih dari 0 detik.</li>
                                <li>Audio dan cover lama tetap digunakan jika tidak diganti.</li>
                                <li>Lagu yang diperbarui akan diperiksa ulang oleh admin.</li>
                            </ul>
                        </div>

                    </div>
                </div>

                <div class="aksi-tambah-lagu">
                    <a href="index.php" class="tombol-batal-lagu">Batal</a>

                    <button type="submit" class="tombol-simpan-lagu">
                        <i class="bi bi-save"></i>
                        Simpan Perubahan
                    </button>
                </div>

            </form>

            <footer class="dashboard-footer">
                <span>© <?= date('Y') ?> SONORA Music Website.</span>
                <span>Ruang kreasi musikmu.</span>
            </footer>

        </section>

    </main>
</div>

<script src="../../assets/js/admin.js"></script>
<script src="../../assets/js/artist.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const inputAudio = document.getElementById("audioLagu");
    const infoAudio = document.getElementById("infoAudioBaru");

    const inputCover = document.getElementById("coverLagu");
    const namaCover = document.getElementById("namaCoverBaru");
    const previewCover = document.getElementById("previewCover");

    inputAudio.addEventListener("change", function () {
        const file = this.files[0];

        if (!file) {
            infoAudio.textContent = "";
            return;
        }

        if (file.size > 50 * 1024 * 1024) {
            this.value = "";
            infoAudio.textContent = "Ukuran audio maksimal 50 MB.";
            return;
        }

        infoAudio.textContent =
            "File baru: " + file.name + " (" +
            (file.size / (1024 * 1024)).toFixed(2) + " MB)";
    });

    inputCover.addEventListener("change", function () {
        const file = this.files[0];

        if (!file) {
            namaCover.textContent = "";
            return;
        }

        if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
            this.value = "";
            namaCover.textContent = "Format cover harus JPG, PNG, atau WEBP.";
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            this.value = "";
            namaCover.textContent = "Ukuran cover maksimal 5 MB.";
            return;
        }

        namaCover.textContent = "Cover baru: " + file.name;

        const pembaca = new FileReader();

        pembaca.onload = function (event) {
            previewCover.innerHTML = "";

            const gambar = document.createElement("img");
            gambar.src = event.target.result;
            gambar.alt = "Preview cover baru";

            previewCover.appendChild(gambar);
        };

        pembaca.readAsDataURL(file);
    });

});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>